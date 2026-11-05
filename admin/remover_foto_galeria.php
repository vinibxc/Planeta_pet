<?php
session_start();
require_once 'conexao.php';
header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['sucesso' => false]);
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id > 0) {
    $stmt = $pdo->prepare("SELECT imagem FROM produto_imagens WHERE id = ?");
    $stmt->execute([$id]);
    $foto = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($foto) {
        @unlink("../img/" . $foto['imagem']);
        $stmtDel = $pdo->prepare("DELETE FROM produto_imagens WHERE id = ?");
        $stmtDel->execute([$id]);
        echo json_encode(['sucesso' => true]);
        exit;
    }
}
echo json_encode(['sucesso' => false]);