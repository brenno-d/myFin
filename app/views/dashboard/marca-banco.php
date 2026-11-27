<?php
if (!defined('APP_STARTED')) { http_response_code(404); exit; }
$nomeMarca = $conta['banco'] ?? $conta['nm_conta_usuario'];
$iniciais = mb_strtoupper(mb_substr(trim($nomeMarca), 0, 2, 'UTF-8'), 'UTF-8');
?>
<span class="banco-marca <?= $tamanhoMarca ?>" aria-hidden="true"><span><?= self::escapar($iniciais) ?></span><?php if ($conta['logo']): ?><img src="assets/img/bancos/<?= self::escapar($conta['logo']) ?>" alt="" loading="lazy" decoding="async"><?php endif; ?></span>
