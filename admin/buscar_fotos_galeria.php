<?php
session_start();
require_once 'conexao.php';
header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['sucesso' => false, 'erro' => 'Não autorizado']);
    exit;
}

$produto_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($produto_id > 0) {
    $stmt =$pdo->prepare("SELECT id, imagem FROM produto_imagens WHERE produto_id = ? ORDER BY id ASC");
    $stmt->execute([$produto_id]);
    $fotos =$stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['sucesso' => true, 'fotos' => $fotos]);
    exit;
}

echo json_encode(['sucesso' => false, 'erro' => 'ID inválido']);