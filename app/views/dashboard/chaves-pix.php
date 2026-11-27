<?php
if (!defined('APP_STARTED')) { http_response_code(404); exit; }
$tipos = ['email' => 'Email', 'telefone' => 'Telefone', 'cpf' => 'CPF', 'cnpj' => 'CNPJ', 'aleatoria' => 'Aleatória'];
?>
<?php if (!$dados['chaves']): ?>
    <p class="aviso-inline"><?= $dados['extensao'] ? 'Nenhuma chave Pix cadastrada nesta conta.' : 'O cadastro de chaves Pix ainda precisa ser habilitado.' ?></p>
<?php endif; ?>
<?php foreach ($dados['chaves'] as $chave): ?>
    <div class="chave-pix">
        <i class="bi bi-qr-code" aria-hidden="true"></i>
        <div class="chave-texto"><small><?= self::escapar($tipos[$chave['tp_chave']] ?? '') ?></small><?= self::escapar($chave['ds_chave']) ?></div>
        <button type="button" class="btn-icone" data-copiar-pix="<?= (int) $chave['cd_chave_pix'] ?>" title="Copiar chave" aria-label="Copiar chave <?= self::escapar($chave['ds_chave']) ?>"><i class="bi bi-copy" aria-hidden="true"></i></button>
    </div>
<?php endforeach; ?>
