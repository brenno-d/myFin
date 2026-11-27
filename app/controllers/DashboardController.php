<?php

require_once __DIR__ . '/../services/AuthSession.php';

class DashboardController
{
    public function index(): void
    {
        if (!AuthSession::autenticado()) {
            header('Location: index.php?rota=login');
            exit;
        }

        $nome = htmlspecialchars(
            $_SESSION['usuario_nome'],
            ENT_QUOTES,
            'UTF-8'
        );
        $email = htmlspecialchars(AuthSession::email(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $pagina = $_GET['rota'];
        $titulos = ['visao-geral' => 'Visão geral', 'extrato' => 'Extrato', 'contas' => 'Contas', 'conta' => 'Detalhes da conta', 'dashboard' => 'Dashboard'];
        $titulo = $titulos[$pagina];

        AuthSession::prepararCsrf();
        require __DIR__ . '/../views/dashboard/index.php';
    }
}
