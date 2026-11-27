<?php

class AuthSession
{
    public static function iniciar(array $dados, array $perfil): void
    {
        session_regenerate_id(true);
        $_SESSION['usuario_id'] = (int) $perfil['cd_usuario'];
        $_SESSION['usuario_nome'] = $perfil['nm_usuario'];
        $_SESSION['usuario_email'] = $dados['user']['email'] ?? '';
        $_SESSION['supabase_user_id'] = $dados['user']['id'];
        $_SESSION['supabase_access_token'] = $dados['access_token'];
        $_SESSION['supabase_refresh_token'] = $dados['refresh_token'];
        $_SESSION['supabase_expires_at'] = time() + (int) $dados['expires_in'];
    }

    public static function prepararCsrf(): void
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    public static function csrfValido(mixed $token): bool
    {
        $tokenSessao = $_SESSION['csrf_token'] ?? '';
        return is_string($token) && $tokenSessao !== '' && hash_equals($tokenSessao, $token);
    }

    public static function autenticado(): bool
    {
        if (
            empty($_SESSION['usuario_id']) ||
            empty($_SESSION['supabase_user_id']) ||
            empty($_SESSION['supabase_access_token']) ||
            empty($_SESSION['supabase_refresh_token'])
        ) {
            self::limpar();
            return false;
        }

        if (($_SESSION['supabase_expires_at'] ?? 0) > time() + 30) {
            return true;
        }

        require_once __DIR__ . '/SupabaseService.php';

        $resultado = (new SupabaseService())->auth('token', [
            'refresh_token' => $_SESSION['supabase_refresh_token']
        ], ['grant_type' => 'refresh_token']);

        if (in_array($resultado['status'], [400, 401, 403], true)) {
            self::limpar();
            return false;
        }

        $dados = $resultado['dados'];

        if (
            $resultado['status'] !== 200 ||
            !self::respostaValida($dados) ||
            $dados['user']['id'] !== $_SESSION['supabase_user_id']
        ) {
            throw new RuntimeException('Não foi possível renovar a sessão do Supabase.');
        }

        $_SESSION['supabase_access_token'] = $dados['access_token'];
        $_SESSION['supabase_refresh_token'] = $dados['refresh_token'];
        $_SESSION['supabase_expires_at'] = time() + (int) $dados['expires_in'];
        if (is_string($dados['user']['email'] ?? null)) {
            $_SESSION['usuario_email'] = $dados['user']['email'];
        }

        return true;
    }

    public static function email(): string
    {
        $email = $_SESSION['usuario_email'] ?? '';
        if (is_string($email) && $email !== '') {
            return $email;
        }

        // Sessões iniciadas antes de salvar o e-mail precisam consultá-lo uma vez.
        try {
            require_once __DIR__ . '/SupabaseService.php';
            $resultado = (new SupabaseService($_SESSION['supabase_access_token']))->usuarioAutenticado();
            $usuario = $resultado['dados'];
            if (
                $resultado['status'] === 200 &&
                ($usuario['id'] ?? null) === $_SESSION['supabase_user_id'] &&
                is_string($usuario['email'] ?? null)
            ) {
                $_SESSION['usuario_email'] = $usuario['email'];
                return $usuario['email'];
            }
        } catch (RuntimeException $erro) {
            error_log('Perfil: ' . $erro->getMessage());
        }

        return '';
    }

    public static function encerrar(?string $token = null): void
    {
        $token ??= $_SESSION['supabase_access_token'] ?? '';
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $cookie = session_get_cookie_params();
            unset($cookie['lifetime']);
            $cookie['expires'] = time() - 3600;
            setcookie(session_name(), '', $cookie);
        }
        session_destroy();

        if ($token !== '') {
            try {
                require_once __DIR__ . '/SupabaseService.php';
                $resultado = (new SupabaseService($token))->encerrarSessao();
                if ($resultado['status'] >= 500) {
                    error_log('Não foi possível encerrar a sessão no Supabase (HTTP ' . $resultado['status'] . ').');
                }
            } catch (RuntimeException $erro) {
                error_log('Desconectar: ' . $erro->getMessage());
            }
        }
    }

    public static function respostaValida($dados): bool
    {
        return is_array($dados)
            && is_string($dados['access_token'] ?? null)
            && $dados['access_token'] !== ''
            && is_string($dados['refresh_token'] ?? null)
            && $dados['refresh_token'] !== ''
            && is_string($dados['user']['id'] ?? null)
            && $dados['user']['id'] !== ''
            && is_numeric($dados['expires_in'] ?? null)
            && (int) $dados['expires_in'] > 0;
    }

    private static function limpar(): void
    {
        unset(
            $_SESSION['usuario_id'],
            $_SESSION['usuario_nome'],
            $_SESSION['usuario_email'],
            $_SESSION['supabase_user_id'],
            $_SESSION['supabase_access_token'],
            $_SESSION['supabase_refresh_token'],
            $_SESSION['supabase_expires_at']
        );
    }
}
