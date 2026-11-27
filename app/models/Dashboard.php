<?php

require_once __DIR__ . '/../services/SupabaseService.php';

class Dashboard
{
    private SupabaseService $supabase;
    private int $usuario;
    private ?array $operacaoMobile = null;
    private array $respostaMobile = [];

    public function __construct(string $token, int $usuario, ?SupabaseService $supabase = null)
    {
        $this->supabase = $supabase ?? new SupabaseService($token);
        $this->usuario = $usuario;
    }

    public function prepararOperacaoMobile(string $id, string $hash): ?array
    {
        $this->operacaoMobile = ['p_operacao' => $id, 'p_hash' => $hash];
        $resultado = $this->supabase->select('tb_operacoes_mobile', [
            'operacao' => 'eq.' . $id,
            'select' => 'hash,resultado'
        ]);
        $this->verificar($resultado);
        $anterior = $resultado['dados'][0] ?? null;
        if ($anterior !== null && $anterior['hash'] !== $hash) {
            throw new InvalidArgumentException('O identificador já pertence a uma operação diferente.');
        }
        return $anterior['resultado'] ?? null;
    }

    public function resultadoMobile(): array
    {
        return $this->respostaMobile;
    }

    private function gravarMobile(string $acao, array $dados): void
    {
        $resultado = $this->supabase->rpc('fn_sincronizar_financas', $this->operacaoMobile + [
            'p_acao' => $acao, 'p_dados' => $dados
        ]);
        $this->verificar($resultado);
        $this->respostaMobile = $resultado['dados'];
    }

    private function gravarRpc(string $acao, array $dados): void
    {
        if ($this->operacaoMobile !== null) {
            $this->gravarMobile($acao, $dados);
        } else {
            $this->verificar($this->supabase->rpc($acao, $dados));
        }
    }

    public function carregar(string $mes, bool $mobile = false): array
    {
        $inicio = $mes . '-01';
        $dataInicio = new DateTimeImmutable($inicio, new DateTimeZone('America/Sao_Paulo'));
        $fim = $dataInicio->modify('+1 month')->format('Y-m-d');
        $inicioHistorico = $dataInicio->modify('-5 months')->format('Y-m-d');
        $limites = static fn (string $campo): string => $campo . '.gte.' . $inicioHistorico . 'T00:00:00-03:00,' . $campo . '.lt.' . $fim . 'T00:00:00-03:00';
        $periodo = static fn (string $campo): array => ['and' => '(' . $limites($campo) . ')'];
        $historicoEntradas = $this->listar('tb_entradas', $periodo('dt_entrada'), 'cd_entrada', true);
        $recorrenciasDisponiveis = true;
        $fixasEntrada = $this->opcional('tb_entradas_fixas', 'cd_entrada_fixa', $recorrenciasDisponiveis, ['ic_ativa' => 'eq.true']);
        $historicoEntradas = array_merge($historicoEntradas, $this->projetarEntradas(
            $fixasEntrada,
            $historicoEntradas,
            $dataInicio->modify('-5 months'),
            $dataInicio
        ));
        $historicoSaidas = $this->listar('tb_saidas', [
            'or' => '(and(' . $limites('dt_saida') . '),and(ic_pago.eq.true,' . $limites('dt_pagamento') . '))'
        ], 'cd_saida', true);
        $fuso = $dataInicio->getTimezone();
        $doMes = static fn (array $item, string $campo): bool => (new DateTimeImmutable($item[$campo], $fuso))->setTimezone($fuso)->format('Y-m') === $mes;
        $entradas = array_values(array_filter($historicoEntradas, static fn (array $e): bool => $doMes($e, 'dt_entrada')));
        $saidas = array_values(array_filter($historicoSaidas, static fn (array $s): bool => $doMes($s, 'dt_saida')));
        $pendentes = $this->listar('tb_saidas', ['ic_pago' => 'eq.false'], 'cd_saida', true);
        usort($pendentes, static function (array $a, array $b): int {
            return strcmp($a['dt_vencimento'] ?? $a['dt_saida'], $b['dt_vencimento'] ?? $b['dt_saida']);
        });

        $metasDisponiveis = true;
        try {
            $filtroMetas = $mobile ? ['dt_mes_referencia' => 'eq.' . $inicio] : [];
            $metasLancamento = $this->listar('tb_metas_gastos', $filtroMetas, 'cd_meta_gasto', true);
        } catch (RuntimeException $erro) {
            if ($erro->getCode() !== 404) {
                throw $erro;
            }
            $metasLancamento = [];
            $metasDisponiveis = false;
        }
        $metas = $mobile ? $metasLancamento : array_values(array_filter(
            $metasLancamento,
            static fn (array $meta): bool => $meta['dt_mes_referencia'] === $inicio
        ));

        $extensao = true;
        $detalhes = $this->opcional('tb_detalhes_contas', 'id_conta_usuario', $extensao);
        $pix = $this->opcional('tb_chaves_pix', 'cd_chave_pix', $extensao);
        $cartoes = $this->opcional('tb_cartoes', 'cd_cartao', $extensao);
        $painel = [
            'mes' => $mes,
            'hoje' => (new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')))->format('Y-m-d'),
            'entradas' => $entradas,
            'saidas' => $saidas,
            'historico_entradas' => $historicoEntradas,
            'historico_saidas' => $historicoSaidas,
            // A mesma migração instala as frequências de entrada e a coluna de banco.
            'entradas_recorrentes_disponiveis' => $recorrenciasDisponiveis,
            'bancos_disponiveis' => $recorrenciasDisponiveis,
            'transferencias' => $this->listar('tb_transferencias', $periodo('dt_transferencia'), 'cd_transferencia', true),
            'fixas' => $this->listar('tb_saidas_fixas', ['ic_ativa' => 'eq.true'], 'cd_saida_fixa', true),
            'detalhes_contas' => $detalhes,
            'chaves_pix' => $pix,
            'cartoes' => $cartoes,
            'extensao_disponivel' => $extensao,
            'pendentes' => $pendentes,
            'metas' => $metas,
            'metas_disponiveis' => $metasDisponiveis,
            'contas' => $this->listar('tb_contas_usuarios', [], 'cd_conta_usuario', true),
            'categorias_entrada' => $this->listar('tb_categoria_entrada', [], 'cd_categoria_entrada'),
            'categorias_saida' => $this->listar('tb_categorias_saidas', [], 'cd_categoria_saida'),
            'formas_pagamento' => $this->listar('tb_formas_pagamentos', [], 'cd_forma_pagamento'),
            'tipos_conta' => $this->listar('tb_tipos_contas', [], 'cd_tipo_conta')
        ];
        if ($mobile) {
            $painel['fixas_entrada'] = $fixasEntrada;
        } else {
            $painel['metas_lancamento'] = $metasLancamento;
            $painel['vinculo_meta_disponivel'] = $metasLancamento && $this->vinculoMetaDisponivel();
        }
        return $painel;
    }

    public function conferirReferencia(string $tabela, string $chave, int $id, bool $doUsuario = false): void
    {
        $filtros = [$chave => 'eq.' . $id, 'select' => $chave];
        if ($doUsuario) {
            $filtros['id_usuario'] = 'eq.' . $this->usuario;
            $filtros['ic_ativa'] = 'eq.true';
        }
        $resultado = $this->supabase->select($tabela, $filtros);
        $this->verificar($resultado);
        if (empty($resultado['dados'])) {
            throw new InvalidArgumentException('A conta ou categoria selecionada não está disponível. Atualize a página.');
        }
    }

    public function conferirMeta(int $id, string $mes): void
    {
        $resultado = $this->supabase->select('tb_metas_gastos', [
            'select' => 'cd_meta_gasto',
            'cd_meta_gasto' => 'eq.' . $id,
            'id_usuario' => 'eq.' . $this->usuario,
            'dt_mes_referencia' => 'eq.' . $mes . '-01',
            'limit' => 1,
        ]);
        $this->verificar($resultado);
        if (!$resultado['dados']) {
            throw new InvalidArgumentException('Escolha uma meta disponível para o mês da despesa.');
        }
        if (!$this->vinculoMetaDisponivel()) {
            throw new InvalidArgumentException('Aplique a migração de vínculo com metas antes de selecionar uma meta.');
        }
    }

    private function vinculoMetaDisponivel(): bool
    {
        $resultado = $this->supabase->select('tb_saidas', [
            'select' => 'id_meta_gasto',
            'id_usuario' => 'eq.' . $this->usuario,
            'limit' => 1,
        ]);
        if (in_array($resultado['dados']['code'] ?? '', ['42703', 'PGRST204'], true)) {
            return false;
        }
        $this->verificar($resultado);
        return true;
    }

    public function criar(string $tabela, array $dados): void
    {
        if ($this->operacaoMobile !== null) {
            $this->gravarMobile($tabela, [$dados]);
            return;
        }
        $dados['id_usuario'] = $this->usuario;
        $this->verificar($this->supabase->insert($tabela, $dados));
    }

    public function criarLote(string $tabela, array $linhas): void
    {
        if ($this->operacaoMobile !== null) {
            $this->gravarMobile($tabela, $linhas);
            return;
        }
        foreach ($linhas as &$linha) {
            $linha['id_usuario'] = $this->usuario;
        }
        unset($linha);
        // O PostgREST insere o lote inteiro em uma única transação.
        $this->verificar($this->supabase->insert($tabela, $linhas));
    }

    public function salvarConta(array $conta, ?array $detalhes, ?int $id): void
    {
        if ($id !== null) {
            $this->conferirReferencia('tb_contas_usuarios', 'cd_conta_usuario', $id, true);
        }
        if ($this->operacaoMobile !== null) {
            $this->gravarMobile('fn_salvar_conta_financeira', [
                'p_id' => $id, 'p_conta' => $conta, 'p_detalhes' => $detalhes
            ]);
            return;
        }
        if ($detalhes !== null) {
            $this->verificar($this->supabase->rpc('fn_salvar_conta_financeira', [
                'p_id' => $id, 'p_conta' => $conta, 'p_detalhes' => $detalhes
            ]));
        } elseif ($id !== null) {
            $resultado = $this->supabase->update('tb_contas_usuarios', $conta, [
                'cd_conta_usuario' => 'eq.' . $id, 'id_usuario' => 'eq.' . $this->usuario
            ]);
            $this->verificar($resultado);
            if (empty($resultado['dados'])) {
                throw new InvalidArgumentException('A conta não está disponível para edição.');
            }
        } else {
            $this->criar('tb_contas_usuarios', $conta + ['ic_ativa' => true]);
        }
    }

    public function criarFixa(array $saida, string $inicio): void
    {
        $this->gravarRpc('fn_criar_despesa_fixa', ['p_saida' => $saida, 'p_inicio' => $inicio]);
    }

    public function pagarFixa(int $id, string $mes, ?DateTimeImmutable $momento = null): void
    {
        $dados = ['p_id' => $id, 'p_mes' => $mes . '-01'];
        if ($momento !== null) {
            $dados['p_pagamento'] = $momento->format(DateTimeInterface::ATOM);
        }
        $this->gravarRpc('fn_pagar_despesa_fixa', $dados);
    }

    public function criarEntradaFixa(array $entrada, string $inicio): void
    {
        $this->gravarRpc('fn_criar_entrada_fixa', ['p_entrada' => $entrada, 'p_inicio' => $inicio]);
    }

    public function receberEntradaFixa(int $id, string $mes): void
    {
        $this->gravarRpc('fn_receber_entrada_fixa', ['p_id' => $id, 'p_mes' => $mes . '-01']);
    }

    private function projetarEntradas(array $fixas, array $historico, DateTimeImmutable $inicio, DateTimeImmutable $fim): array
    {
        $recebidas = [];
        foreach ($historico as $entrada) {
            if (isset($entrada['id_entrada_fixa'])) {
                $mes = (new DateTimeImmutable($entrada['dt_entrada']))->setTimezone($inicio->getTimezone())->format('Y-m');
                $recebidas[$entrada['id_entrada_fixa']][$mes] = true;
            }
        }
        $projecoes = [];
        foreach ($fixas as $fixa) {
            $id = $fixa['cd_entrada_fixa'];
            $primeira = substr($fixa['dt_inicio'], 0, 7);
            $diaInicial = (int) substr($fixa['dt_inicio'], 8, 2);
            for ($data = $inicio; $data <= $fim; $data = $data->modify('+1 month')) {
                $mes = $data->format('Y-m');
                if ($mes < $primeira || isset($recebidas[$id][$mes])) {
                    continue;
                }
                $dia = min($diaInicial, (int) $data->format('t'));
                $projecoes[] = [
                    'id_entrada_fixa' => $id,
                    'projetada' => true,
                    'dt_entrada' => $data->setDate((int) $data->format('Y'), (int) $data->format('m'), $dia)->format('Y-m-d'),
                    'ds_motivo_entrada' => $fixa['ds_motivo_entrada'],
                    'vl_entrada' => $fixa['vl_entrada'],
                    'id_categoria_entrada' => $fixa['id_categoria_entrada'],
                    'id_conta_usuario' => $fixa['id_conta_usuario']
                ];
            }
        }
        return $projecoes;
    }

    public function conferirCartao(int $id, int $conta): void
    {
        $resultado = $this->supabase->select('tb_cartoes', [
            'cd_cartao' => 'eq.' . $id, 'id_usuario' => 'eq.' . $this->usuario,
            'id_conta_usuario' => 'eq.' . $conta, 'select' => 'cd_cartao'
        ]);
        $this->verificar($resultado);
        if (empty($resultado['dados'])) {
            throw new InvalidArgumentException('Selecione um cartão vinculado à conta escolhida.');
        }
    }

    private function opcional(string $tabela, string $chave, bool &$disponivel, array $filtros = []): array
    {
        try {
            return $this->listar($tabela, $filtros, $chave, true);
        } catch (RuntimeException $erro) {
            if ($erro->getCode() !== 404) {
                throw $erro;
            }
            $disponivel = false;
            return [];
        }
    }

    public function pagar(int $id, ?DateTimeImmutable $momento = null): void
    {
        $agora = $momento ?? new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo'));
        if ($this->operacaoMobile !== null) {
            $this->gravarMobile('pagar', ['id' => $id, 'dt_pagamento' => $agora->format(DateTimeInterface::ATOM)]);
            return;
        }
        $resultado = $this->supabase->update('tb_saidas', [
            'ic_pago' => true,
            'dt_pagamento' => $agora->format(DateTimeInterface::ATOM)
        ], [
            'cd_saida' => 'eq.' . $id,
            'id_usuario' => 'eq.' . $this->usuario,
            'ic_pago' => 'eq.false'
        ]);
        $this->verificar($resultado);
        if (empty($resultado['dados'])) {
            throw new InvalidArgumentException('Essa conta já foi paga ou não está disponível.');
        }
    }

    private function listar(string $tabela, array $filtros, string $ordem, bool $doUsuario = false): array
    {
        if ($doUsuario) {
            $filtros['id_usuario'] = 'eq.' . $this->usuario;
        }
        $filtros += ['select' => '*', 'order' => $ordem . '.asc', 'limit' => 500];
        $linhas = [];
        do {
            $filtros['offset'] = count($linhas);
            $resultado = $this->supabase->select($tabela, $filtros);
            $this->verificar($resultado);
            $pagina = $resultado['dados'];
            $linhas = array_merge($linhas, $pagina);
        } while (count($pagina) === 500);
        return $linhas;
    }

    private function verificar(array $resultado): void
    {
        if ($resultado['status'] >= 200 && $resultado['status'] < 300 && is_array($resultado['dados'])) {
            return;
        }
        if ($resultado['status'] === 409) {
            throw new InvalidArgumentException('Já existe um registro com esses dados. Confira antes de salvar novamente.');
        }
        $codigo = $resultado['dados']['code'] ?? '';
        $mensagem = $resultado['dados']['message'] ?? '';
        if (
            ($codigo === 'PGRST202' && (str_contains($mensagem, 'fn_criar_entrada_fixa') || str_contains($mensagem, 'fn_receber_entrada_fixa')))
            || ($codigo === 'PGRST204' && (str_contains($mensagem, 'cd_ispb_banco') || (str_contains($mensagem, 'tb_entradas') && str_contains($mensagem, 'nr_parcela'))))
        ) {
            throw new InvalidArgumentException('Aplique a migração de frequências e bancos no Supabase antes de salvar.');
        }
        if ($resultado['status'] === 400 && in_array($codigo, ['22023', 'P0002'], true)) {
            if ($codigo === 'P0002') {
                throw new InvalidArgumentException('O registro não está mais disponível. Atualize os dados.');
            }
            throw new InvalidArgumentException($mensagem ?: 'Confira os dados informados.');
        }
        error_log('Dashboard: falha no Supabase (HTTP ' . $resultado['status'] . ').');
        throw new RuntimeException('Não foi possível acessar os dados financeiros.', $resultado['status']);
    }
}
