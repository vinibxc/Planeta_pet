<?php
session_start();
require_once 'conexao.php';

// Proteção da página
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$id = $_GET['id'] ?? null;

if ($id) {
    // Busca a imagem para apagá-la do servidor físico
    $stmt = $pdo->prepare("SELECT img FROM produtos WHERE id = ?");
    $stmt->execute([$id]);
    $produto = $stmt->fetch(PDO::FETCH_ASSOC);

    // Apaga o registro do banco de dados
    $stmtDel = $pdo->prepare("DELETE FROM produtos WHERE id = ?");
    if ($stmtDel->execute([$id])) {
        // Se a exclusão no banco deu certo, apaga o arquivo da imagem da pasta img/
        if ($produto && $produto['img'] && file_exists("../" . $produto['img'])) {
            unlink("../" . $produto['img']);
        }
    }
}

// Retorna ao painel
header("Location: editor_estoque.php");
exit;