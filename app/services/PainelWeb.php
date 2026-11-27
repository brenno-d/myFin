<?php

class PainelWeb
{
    public static function preparar(array $painel): array
    {
        $fuso = new DateTimeZone('America/Sao_Paulo');
        $mes = new DateTimeImmutable($painel['mes'] . '-01', $fuso);
        $fixas = self::fixasDoMes($painel['fixas'], $mes);
        $painel['pendencias_fixas'] = self::pendenciasFixas($fixas, $painel['saidas']);
        $painel['resumo'] = self::resumo($painel, $fuso);
        $painel['metas'] = self::metasComGastos($painel, $fuso);
        $painel['estatisticas'] = [
            'fixas' => $fixas,
            'total_fixas' => array_sum(array_map(fn ($fixa) => self::centavos($fixa['vl_saida_fixa']), $fixas)),
            'categorias' => self::gastosPorCategoria($fixas),
            'historico' => self::historicoMensal($painel, $mes, $fuso),
        ];
        $painel['contas_web'] = self::prepararContas($painel);
        return $painel;
    }

    private static function fixasDoMes(array $fixas, DateTimeImmutable $referencia): array
    {
        $mes = $referencia->format('Y-m');
        $ultimoDia = (int) $referencia->format('t');
        $fixasDoMes = [];
        foreach ($fixas as $fixa) {
            $inicio = substr($fixa['dt_inicio'], 0, 7);
            $fim = substr($fixa['dt_fim'] ?? '', 0, 7);
            if ($inicio > $mes || ($fim !== '' && $fim < $mes)) {
                continue;
            }

            $dia = min($ultimoDia, (int) $fixa['dt_dia_saida_fixa']);
            $fixa['vencimento'] = $mes . '-' . sprintf('%02d', $dia);
            $fixasDoMes[] = $fixa;
        }
        return $fixasDoMes;
    }

    private static function pendenciasFixas(array $fixas, array $saidas): array
    {
        $jaLancadas = array_map('intval', array_column($saidas, 'id_saida_fixa'));
        $pendencias = [];
        foreach ($fixas as $fixa) {
            $id = $fixa['cd_saida_fixa'];
            if (in_array((int) $id, $jaLancadas, true)) {
                continue;
            }

            $pendencias[] = [
                'cd_saida' => 'fixa-' . $id,
                'fixa' => $id,
                'ds_motivo_saida' => $fixa['nm_saida_fixa'],
                'vl_saida' => $fixa['vl_saida_fixa'],
                'id_conta_usuario' => $fixa['id_conta_usuario'],
                'dt_vencimento' => $fixa['vencimento'],
                'dt_saida' => $fixa['vencimento'],
            ];
        }
        return $pendencias;
    }

    private static function resumo(array $painel, DateTimeZone $fuso): array
    {
        $realizado = ['entrada' => 0, 'saida' => 0];
        $projetado = ['entrada' => 0, 'saida' => 0];

        foreach ($painel['entradas'] as $entrada) {
            $valor = self::centavos($entrada['vl_entrada']);
            $projetado['entrada'] += $valor;
            if (empty($entrada['projetada']) && self::dia($entrada['dt_entrada'], $fuso) <= $painel['hoje']) {
                $realizado['entrada'] += $valor;
            }
        }
        foreach ($painel['saidas'] as $saida) {
            $valor = self::centavos($saida['vl_saida']);
            $projetado['saida'] += $valor;
            if (self::saidaPaga($saida, $painel['hoje'], $fuso)) {
                $realizado['saida'] += $valor;
            }
        }
        foreach (array_merge($painel['pendentes'], $painel['pendencias_fixas']) as $pendente) {
            if (!empty($pendente['fixa'])) {
                $projetado['saida'] += self::centavos($pendente['vl_saida']);
            }
        }

        return ['realizado' => $realizado, 'projetado' => $projetado];
    }

    private static function gastosPorCategoria(array $fixas): array
    {
        $totais = [];
        foreach ($fixas as $fixa) {
            $id = $fixa['id_categoria_saida'];
            $totais[$id] = ($totais[$id] ?? 0) + self::centavos($fixa['vl_saida_fixa']);
        }
        arsort($totais, SORT_NUMERIC);

        $categorias = [];
        foreach ($totais as $id => $total) {
            $categorias[] = [$id, $total];
        }
        return $categorias;
    }

    private static function metasComGastos(array $painel, DateTimeZone $fuso): array
    {
        $gastos = [];
        foreach ($painel['saidas'] as $saida) {
            $id = $saida['id_meta_gasto'] ?? null;
            if ($id !== null && self::saidaPaga($saida, $painel['hoje'], $fuso)) {
                $gastos[$id] = ($gastos[$id] ?? 0) + self::centavos($saida['vl_saida']);
            }
        }

        $metas = $painel['metas'];
        foreach ($metas as &$meta) {
            $meta['gasto_centavos'] = $gastos[$meta['cd_meta_gasto']] ?? 0;
        }
        return $metas;
    }

    private static function historicoMensal(array $painel, DateTimeImmutable $referencia, DateTimeZone $fuso): array
    {
        $totais = [];
        for ($mesesAtras = 5; $mesesAtras >= 0; $mesesAtras--) {
            $mes = $referencia->modify("-$mesesAtras months")->format('Y-m');
            $totais[$mes] = 0;
        }
        foreach ($painel['historico_saidas'] as $saida) {
            $mes = substr(self::dia($saida['dt_saida'] ?? null, $fuso), 0, 7);
            if (isset($totais[$mes]) && self::saidaPaga($saida, $painel['hoje'], $fuso)) {
                $totais[$mes] += self::centavos($saida['vl_saida']);
            }
        }

        $historico = [];
        foreach ($totais as $mes => $valor) {
            $historico[] = ['mes' => $mes, 'valor' => $valor];
        }
        return $historico;
    }

    private static function saidaPaga(array $saida, string $hoje, DateTimeZone $fuso): bool
    {
        $paga = self::sim($saida['ic_pago'] ?? false);
        $data = ($saida['dt_pagamento'] ?? '') ?: ($saida['dt_saida'] ?? null);
        return $paga && self::dia($data, $fuso) <= $hoje;
    }

    private static function dia(?string $data, DateTimeZone $fuso): string
    {
        if (!$data || strlen($data) === 10) {
            return $data ?? '';
        }
        return (new DateTimeImmutable($data, $fuso))->setTimezone($fuso)->format('Y-m-d');
    }

    private static function prepararContas(array $painel): array
    {
        $bancos = require __DIR__ . '/../../config/bancos.php';
        $logos = require __DIR__ . '/../../config/logos_bancos.php';
        $tipos = array_column($painel['tipos_conta'], 'nm_tipo_conta', 'cd_tipo_conta');
        $fichas = array_column($painel['detalhes_contas'], null, 'id_conta_usuario');
        $chavesPorConta = [];
        foreach ($painel['chaves_pix'] as $chave) {
            $chavesPorConta[$chave['id_conta_usuario']][] = $chave;
        }
        $cartoesPorConta = [];
        foreach ($painel['cartoes'] as $cartao) {
            $cartoesPorConta[$cartao['id_conta_usuario']][] = $cartao;
        }

        $ativas = [];
        $detalhes = [];
        $patrimonio = 0;
        foreach ($painel['contas'] as $conta) {
            $id = (int) $conta['cd_conta_usuario'];
            $ispb = $conta['cd_ispb_banco'] ?? '';
            $conta['banco'] = $bancos[$ispb] ?? null;
            $conta['logo'] = $logos[$ispb] ?? null;
            $conta['tipo'] = $tipos[$conta['id_tipo_conta']] ?? 'Não informado';
            $conta['saldo'] = self::centavos($conta['vl_saldo_conta_usuario']);
            $conta['ficha'] = $fichas[$id] ?? [];

            if (self::sim($conta['ic_ativa'])) {
                $ativas[] = $conta;
                $patrimonio += $conta['saldo'];
            }

            $extensao = $painel['extensao_disponivel'];
            $detalhes[$id] = [
                'ficha' => self::renderizar('ficha-conta', ['conta' => $conta]),
                'pix' => self::renderizar('chaves-pix', ['chaves' => $chavesPorConta[$id] ?? [], 'extensao' => $extensao]),
                'cartoes' => self::renderizar('cartoes-conta', ['cartoes' => $cartoesPorConta[$id] ?? [], 'extensao' => $extensao]),
            ];
        }
        return [
            'patrimonio' => $patrimonio,
            'quantidade' => count($ativas),
            'linhas' => self::renderizar('linhas-contas', ['contas' => $ativas]),
            'detalhes' => $detalhes,
        ];
    }

    private static function renderizar(string $pagina, array $dados): string
    {
        ob_start();
        try {
            require __DIR__ . '/../views/dashboard/' . $pagina . '.php';
            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    private static function centavos(mixed $valor): int
    {
        return (int) floor((float) $valor * 100 + 0.5);
    }

    private static function sim(mixed $valor): bool
    {
        return in_array($valor, [true, 1, 1.0, '1', 'true'], true);
    }

    private static function reais(int $centavos): string
    {
        $sinal = $centavos < 0 ? '-' : '';
        return $sinal . "R$\u{00A0}" . number_format(abs($centavos) / 100, 2, ',', '.');
    }

    private static function escapar(mixed $valor, string $padrao = ''): string
    {
        if ($valor === null || $valor === '') {
            $valor = $padrao;
        }
        return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
