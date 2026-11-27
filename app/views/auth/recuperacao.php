<?php
if (!defined('APP_STARTED')) {
    http_response_code(404);
    exit;
}
$titulo = $redefinir ? 'Redefinir senha' : 'Esqueci minha senha';
$rota = $redefinir ? 'redefinir-senha' : 'esqueci-senha';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $titulo ?> | myFin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/fonts.css">
    <link rel="stylesheet" href="assets/css/login.css">
</head>
<body>
    <main class="container-fluid p-0">
        <div class="row g-0 min-vh-100">
            <?php if (!$redefinir): ?>
                <aside class="col-lg-4 painel-esquerdo">
                    <div class="texto-apresentacao">
                        <p>myFin.</p>
                    </div>
                </aside>
            <?php endif; ?>
            <section class="<?= $redefinir ? 'painel-redefinicao' : 'col-lg-8 painel-direito' ?>">
                <div class="login-container">
                    <h1 class="h3 mb-3"><?= $titulo ?></h1>
                    <?php if ($erro !== ''): ?>
                        <p class="alert alert-danger" role="alert"><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <?php if ($enviado): ?>
                        <p class="alert alert-success" role="status">Se houver uma conta com esse e-mail, você receberá um link de recuperação.</p>
                        <p>Abra o link no mesmo navegador em que você fez o pedido.</p>
                    <?php elseif ($redefinir && (!$recuperacao || $status === 403)): ?>
                        <?php if ($erro === ''): ?>
                            <p>Abra o link que você recebeu por e-mail para redefinir sua senha.</p>
                        <?php endif; ?>
                        <p class="texto-cadastro"><a href="index.php?rota=esqueci-senha">Solicitar um novo link</a></p>
                    <?php else: ?>
                        <form action="index.php?rota=<?= $rota ?>" method="post">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                            <?php if ($redefinir): ?>
                                <input type="hidden" name="recuperacao" value="<?= htmlspecialchars($recuperacao['id'], ENT_QUOTES, 'UTF-8') ?>">
                                <div class="mb-3">
                                    <label class="form-label" for="senha">Nova senha</label>
                                    <input class="form-control" type="password" id="senha" name="senha" autocomplete="new-password" minlength="8" maxlength="72" required>
                                    <div class="form-text">Use pelo menos 8 caracteres.</div>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label" for="confirmarSenha">Confirmar nova senha</label>
                                    <input class="form-control" type="password" id="confirmarSenha" name="confirmar_senha" autocomplete="new-password" minlength="8" maxlength="72" required>
                                </div>
                            <?php else: ?>
                                <p>Informe o e-mail da sua conta para receber um link de recuperação.</p>
                                <div class="mb-4">
                                    <label class="form-label" for="email">E-mail</label>
                                    <input class="form-control" type="email" id="email" name="email" autocomplete="email" maxlength="180" required>
                                </div>
                            <?php endif; ?>
                            <button class="btn btn-entrar" type="submit"><?= $redefinir ? 'Salvar nova senha' : 'Enviar link' ?></button>
                        </form>
                    <?php endif; ?>
                    <p class="texto-cadastro"><a href="index.php?rota=login">Voltar ao login</a></p>
                </div>
            </section>
        </div>
    </main>
</body>
</html>
