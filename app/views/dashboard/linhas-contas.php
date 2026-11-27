<?php if (!defined('APP_STARTED')) { http_response_code(404); exit; } ?>
<?php foreach ($dados['contas'] as $conta): ?>
    <?php $tamanhoMarca = ''; ?>
    <tr>
        <td>
            <div class="banco-nome">
                <?php require __DIR__ . '/marca-banco.php'; ?>
                <div>
                    <strong><?= self::escapar($conta['nm_conta_usuario']) ?></strong>
                    <?php if ($conta['banco']): ?>
                        <small class="d-block texto-suave"><?= self::escapar($conta['banco']) ?></small>
                    <?php endif; ?>
                </div>
            </div>
        </td>
        <td><?= self::escapar($conta['tipo'], 'Não informado') ?></td>
        <td><?= self::escapar($conta['ficha']['ds_agencia'] ?? null, '—') ?></td>
        <td><?= self::escapar($conta['ficha']['ds_numero_conta'] ?? null, '—') ?></td>
        <td class="text-end">
            <strong class="<?= $conta['saldo'] < 0 ? 'negativo' : '' ?>"><?= self::reais($conta['saldo']) ?></strong>
        </td>
        <td class="text-end">
            <a class="botao-texto" href="index.php?rota=conta&amp;id=<?= (int) $conta['cd_conta_usuario'] ?>" data-conta="<?= (int) $conta['cd_conta_usuario'] ?>">Ver detalhes</a>
        </td>
    </tr>
<?php endforeach; ?>
