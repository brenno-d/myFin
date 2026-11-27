<?php

return [
    'login' => [
        'GET' => [AuthController::class, 'exibirLogin'],
        'POST' => [AuthController::class, 'login']
    ],
    'esqueci-senha' => [
        'GET' => [RecuperacaoSenhaController::class, 'exibirSolicitacao'],
        'POST' => [RecuperacaoSenhaController::class, 'solicitar'],
    ],
    'redefinir-senha' => [
        'GET' => [RecuperacaoSenhaController::class, 'exibirRedefinicao'],
        'POST' => [RecuperacaoSenhaController::class, 'redefinir'],
    ],
    'desconectar' => [
        'POST' => [AuthController::class, 'desconectar']
    ],
    'cadastro' => [
        'GET' => [AuthController::class, 'exibirCadastro']
    ],
    'registrar' => [
        'POST' => [AuthController::class, 'registrar']
    ],
    'reenviar-confirmacao' => [
        'POST' => [AuthController::class, 'reenviarConfirmacao']
    ],
    'dashboard' => [
        'GET' => [DashboardController::class, 'index']
    ],
    'visao-geral' => ['GET' => [DashboardController::class, 'index']],
    'extrato' => ['GET' => [DashboardController::class, 'index']],
    'contas' => ['GET' => [DashboardController::class, 'index']],
    'conta' => ['GET' => [DashboardController::class, 'index']],
    'api/entradas' => [
        'GET' => [EntradaController::class, 'index']
    ],
    'api/mobile/login' => ['POST' => [AuthController::class, 'loginMobile']],
    'api/mobile/registrar' => ['POST' => [AuthController::class, 'registrarMobile']],
    'api/mobile/reenviar-confirmacao' => ['POST' => [AuthController::class, 'reenviarConfirmacaoMobile']],
    'api/mobile/renovar' => ['POST' => [AuthController::class, 'renovarMobile']],
    'api/mobile/dashboard' => [
        'GET' => [DashboardApiController::class, 'indexMobile'],
        'POST' => [DashboardApiController::class, 'salvarMobile']
    ],
    'api/dashboard' => [
        'GET' => [DashboardApiController::class, 'index'],
        'POST' => [DashboardApiController::class, 'salvar']
    ]
];
