<?php
// admin/conexao.php — conexão com o banco. As credenciais ficam em planeta_pet_private/config.php
require_once __DIR__ . '/helpers.php';

try {
    $pdo = new PDO(
        'mysql:host=' . cfg('db.host') . ';dbname=' . cfg('db.nome') . ';charset=utf8mb4',
        cfg('db.usuario'),
        cfg('db.senha'),
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (Throwable $e) {
    registrar_erro('conexao', $e);
    http_response_code(500);
    exit('Serviço temporariamente indisponível.');
}