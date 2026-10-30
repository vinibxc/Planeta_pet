<?php
session_start();
require_once 'conexao.php';

if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    echo 'unauthorized';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $highlight = isset($_POST['highlight']) ? intval($_POST['highlight']) : 0;

    if ($id > 0) {
        $stmt = $pdo->prepare("UPDATE produtos SET highlight = :highlight WHERE id = :id");
        if ($stmt->execute([':highlight' => $highlight, ':id' => $id])) {
            echo 'sucesso';
            exit;
        }
    }
}

echo 'erro';