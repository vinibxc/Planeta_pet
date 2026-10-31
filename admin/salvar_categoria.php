<?php
session_start();
require_once 'conexao.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['sucesso' => false, 'erro' => 'Não autorizado']);
    exit;
}

$input = file_get_contents('php://input');
$dados = json_decode($input, true);

$aba = trim($dados['aba'] ?? '');
$categoria = trim($dados['categoria'] ?? '');

if (empty($aba) || empty($categoria)) {
    echo json_encode(['sucesso' => false, 'erro' => 'Informe o nome da Aba e da Categoria.']);
    exit;
}

try {
    // Insere um registro base para fixar a nova Aba/Categoria na estrutura do banco
    $stmt = $pdo->prepare("INSERT INTO produtos (name, category, aba, price, estoque, unidade_venda, img) VALUES (?, ?, ?, 0.00, 0, 'unidade', '')");
    $stmt->execute(["[Nova Categoria] - $categoria", $categoria, $aba]);

    echo json_encode(['sucesso' => true, 'mensagem' => 'Aba/Categoria cadastrada com sucesso!']);
} catch (Exception $e) {
    echo json_encode(['sucesso' => false, 'erro' => 'Erro ao salvar: ' . $e->getMessage()]);
}
?>