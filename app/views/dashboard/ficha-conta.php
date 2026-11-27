<?php
if (!defined('APP_STARTED')) { http_response_code(404); exit; }
$conta = $dados['conta'];
$ficha = $conta['ficha'];
$tamanhoMarca = 'grande';
?>
<div class="conta-detalhe-topo">
    <?php require __DIR__ . '/marca-banco.php'; ?>
    <dl class="ficha-conta mb-0">
        <?php if ($conta['banco']): ?>
            <div><dt>Banco</dt><dd><?= self::escapar($conta['banco']) ?></dd></div>
        <?php endif; ?>
        <div><dt>Titular</dt><dd><?= self::escapar($ficha['nm_titular'] ?? null, 'Não informado') ?></dd></div>
        <div><dt>Agência</dt><dd><?= self::escapar($ficha['ds_agencia'] ?? null, 'Não informada') ?></dd></div>
        <div><dt>Conta</dt><dd><?= self::escapar($ficha['ds_numero_conta'] ?? null, 'Não informada') ?></dd></div>
        <div><dt>Saldo cadastrado</dt><dd><?= self::reais($conta['saldo']) ?></dd></div>
        <button type="button" class="btn-icone editar-conta" data-editar-conta="<?= (int) $conta['cd_conta_usuario'] ?>" aria-label="Editar conta" title="Editar conta"><i class="bi bi-pencil" aria-hidden="true"></i></button>
    </dl>
</div>
