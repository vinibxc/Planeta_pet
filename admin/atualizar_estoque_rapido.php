<?php
session_start();
require_once 'conexao.php';

// Verifica se o admin está logado e se recebeu os dados
if (!isset($_SESSION['admin_id']) || !isset($_POST['id']) || !isset($_POST['estoque'])) {
    echo 'erro';
    exit;
}

$id = (int)$_POST['id'];
$estoque = (int)$_POST['estoque'];

// Atualiza o banco de dados
$stmt = $pdo->prepare("UPDATE produtos SET estoque = ? WHERE id = ?");
if ($stmt->execute([$estoque, $id])) {
    echo 'sucesso';
} else {
    echo 'erro';
}
?>