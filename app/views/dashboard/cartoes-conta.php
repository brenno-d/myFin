<?php
if (!defined('APP_STARTED')) { http_response_code(404); exit; }
$tipos = ['debito' => 'Débito', 'credito' => 'Crédito', 'multiplo' => 'Múltiplo'];
?>
<?php if (!$dados['cartoes']): ?>
    <p class="aviso-inline"><?= $dados['extensao'] ? 'Nenhum cartão vinculado a esta conta.' : 'O cadastro de cartões ainda precisa ser habilitado.' ?></p>
<?php endif; ?>
<?php foreach ($dados['cartoes'] as $cartao): ?>
    <article class="cartao-bancario">
        <i class="bi bi-credit-card-2-front" aria-hidden="true"></i>
        <div>
            <h3><?= self::escapar($cartao['nm_cartao']) ?></h3>
            <p><?= $tipos[$cartao['tp_cartao']] ?? '' ?> · final <?= self::escapar($cartao['nr_final']) ?></p>
            <?php if (!empty($cartao['dt_validade'])): ?>
                <p>Validade: <?= self::escapar(substr($cartao['dt_validade'], 5, 2) . '/' . substr($cartao['dt_validade'], 0, 4)) ?></p>
            <?php endif; ?>
            <?php if (!empty($cartao['nr_dia_vencimento'])): ?>
                <p>Vencimento: dia <?= (int) $cartao['nr_dia_vencimento'] ?></p>
            <?php endif; ?>
            <button type="button" class="botao-texto" data-gastos-cartao="<?= (int) $cartao['cd_cartao'] ?>">Gastos neste cartão</button>
        </div>
    </article>
<?php endforeach; ?>
