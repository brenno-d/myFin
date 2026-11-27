<?php

require_once __DIR__ . '/../services/AuthSession.php';

class RecuperacaoSenhaController
{
    public function exibirSolicitacao(): void
    {
        $this->mostrarFormulario(false);
    }

    public function solicitar(): void
    {
        if (!$this->tokenValido()) {
            $this->mostrarFormulario(false, 'Atualize a página e tente novamente.', false, 403);
            return;
        }

        $email = $_POST['email'] ?? '';
        if (!is_string($email) || strlen($email) > 180 || !filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
            $this->mostrarFormulario(false, 'Informe um e-mail válido.', false, 422);
            return;
        }

        try {
            require_once __DIR__ . '/../services/SupabaseService.php';
            $verificador = bin2hex(random_bytes(32));
            $resultado = (new SupabaseService())->solicitarRedefinicao(strtolower(trim($email)), $verificador);
            if ($resultado['status'] === 200) {
                $_SESSION['solicitacao_recuperacao'] = [
                    'verificador' => $verificador,
                    'expira_em' => time() + 3600,
                ];
                unset($_SESSION['recuperacao_senha']);
            } else {
                error_log('Recuperação de senha: solicitação ao Supabase retornou HTTP ' . $resultado['status'] . '.');
            }
        } catch (RuntimeException $erro) {
            error_log('Recuperação de senha: falha na solicitação ao Supabase.');
        }

        $this->mostrarFormulario(false, '', true);
    }

    public function exibirRedefinicao(): void
    {
        if (isset($_GET['error']) || isset($_GET['error_code'])) {
            $this->invalidarLink();
            return;
        }

        $usaPkce = array_key_exists('code', $_GET);
        $codigo = $usaPkce ? $_GET['code'] : ($_GET['token_hash'] ?? null);
        if ($codigo !== null) {
            if (!is_string($codigo) || !preg_match('/^[A-Za-z0-9_-]{16,256}$/D', $codigo)) {
                $this->invalidarLink();
                return;
            }
            $solicitacao = $_SESSION['solicitacao_recuperacao'] ?? [];
            if ($usaPkce && ($solicitacao['expira_em'] ?? 0) <= time()) {
                $this->mostrarFormulario(true, 'Abra o link no mesmo navegador em que você pediu a recuperação, ou solicite um novo.', false, 403);
                return;
            }

            $_SESSION['recuperacao_senha'] = [
                'id' => bin2hex(random_bytes(16)),
                'codigo' => $codigo,
                'verificador' => $usaPkce ? $solicitacao['verificador'] : null,
                'expira_em' => time() + 900,
            ];
            header('Cache-Control: no-store');
            header('Referrer-Policy: no-referrer');
            header('Location: index.php?rota=redefinir-senha', true, 303);
            exit;
        }

        $this->mostrarFormulario(true);
    }

    public function redefinir(): void
    {
        $recuperacao = $this->recuperacaoAtiva();
        $id = $_POST['recuperacao'] ?? '';
        if (!$this->tokenValido() || !is_string($id) || !$recuperacao || !hash_equals($recuperacao['id'], $id)) {
            $this->mostrarFormulario(true, 'Abra novamente o link de recuperação e tente outra vez.', false, 403);
            return;
        }

        $senha = $_POST['senha'] ?? '';
        $confirmar = $_POST['confirmar_senha'] ?? '';
        if (!is_string($senha) || mb_strlen($senha, 'UTF-8') < 8 || strlen($senha) > 72) {
            $this->mostrarFormulario(true, 'Informe uma senha com pelo menos 8 caracteres e até 72 bytes.', false, 422);
            return;
        }
        if ($senha !== $confirmar) {
            $this->mostrarFormulario(true, 'As senhas não coincidem.', false, 422);
            return;
        }

        try {
            require_once __DIR__ . '/../services/SupabaseService.php';
            if (!isset($recuperacao['token'])) {
                $supabase = new SupabaseService();
                $verificador = $recuperacao['verificador'] ?? null;
                $resultado = $verificador === null
                    ? $supabase->verificarRecuperacao($recuperacao['codigo'])
                    : $supabase->trocarCodigoRecuperacao($recuperacao['codigo'], $verificador);
                if ($resultado['status'] === 429 || $resultado['status'] >= 500) {
                    $this->mostrarFormulario(true, 'Aguarde um momento e tente novamente.', false, 503);
                    return;
                }
                if ($resultado['status'] !== 200) {
                    $this->invalidarLink();
                    return;
                }
                if (!AuthSession::respostaValida($resultado['dados'])) {
                    throw new RuntimeException('Resposta de recuperação inválida.');
                }

                session_regenerate_id(true);
                unset($recuperacao['codigo'], $recuperacao['verificador'], $_SESSION['solicitacao_recuperacao']);
                $recuperacao['token'] = $resultado['dados']['access_token'];
                $recuperacao['expira_em'] = min($recuperacao['expira_em'], time() + (int) $resultado['dados']['expires_in']);
                $_SESSION['recuperacao_senha'] = $recuperacao;
            }

            $resultado = (new SupabaseService($recuperacao['token']))->atualizarSenha($senha);
            if ($resultado['status'] === 200) {
                AuthSession::encerrar($recuperacao['token']);
                header('Location: index.php?rota=login&senha_redefinida=1', true, 303);
                exit;
            }
            if (in_array($resultado['status'], [401, 403], true)) {
                $this->invalidarLink();
                return;
            }
            $mensagem = match ($resultado['dados']['code'] ?? $resultado['dados']['error_code'] ?? '') {
                'same_password' => 'Escolha uma senha diferente da anterior.',
                'weak_password' => 'Escolha uma senha que atenda aos requisitos de segurança.',
                default => 'Não foi possível salvar a senha agora. Tente novamente.',
            };
            $this->mostrarFormulario(true, $mensagem, false, 422);
        } catch (RuntimeException $erro) {
            error_log('Recuperação de senha: falha na redefinição pelo Supabase.');
            $this->mostrarFormulario(true, 'Não foi possível salvar a senha agora. Tente novamente.', false, 503);
        }
    }

    private function invalidarLink(): void
    {
        unset($_SESSION['recuperacao_senha']);
        $this->mostrarFormulario(true, 'O link de recuperação é inválido ou expirou. Solicite um novo.', false, 422);
    }

    private function recuperacaoAtiva(): ?array
    {
        $recuperacao = $_SESSION['recuperacao_senha'] ?? null;
        if (($recuperacao['expira_em'] ?? 0) <= time()) {
            unset($_SESSION['recuperacao_senha']);
            return null;
        }
        return $recuperacao;
    }

    private function tokenValido(): bool
    {
        $token = $_POST['csrf_token'] ?? null;
        $tokenSessao = $_SESSION['csrf_token'] ?? '';
        return is_string($token) && $tokenSessao !== '' && hash_equals($tokenSessao, $token);
    }

    private function mostrarFormulario(bool $redefinir, string $erro = '', bool $enviado = false, int $status = 200): void
    {
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');
        http_response_code($status);
        $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
        $recuperacao = $redefinir ? $this->recuperacaoAtiva() : null;
        require __DIR__ . '/../views/auth/recuperacao.php';
    }
}
