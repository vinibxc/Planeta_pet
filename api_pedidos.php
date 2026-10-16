<?php
// Garante que qualquer erro do PHP seja tratado em JSON e não imprima HTML na tela
require_once __DIR__ . '/admin/conexao.php';
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");
//conexão pro localhost
/*$host = 'localhost';
$db   = 'planeta_pet';
$user = 'root';
$pass = '';*/
// conexão que o servidor usa
/*$host = '100.84.33.18';
$db   = 'planeta_pet';
$user = 'planeta_user';
$pass = 'SENHA_REMOVIDA'; */
try {
    // Lê os dados JSON enviados pelo JavaScript
    $input = file_get_contents("php://input");
    $dados = json_decode($input, true);

    if (!$dados || empty($dados['carrinho'])) {
        echo json_encode(['sucesso' => false, 'erro' => 'Carrinho vazio ou dados inválidos.']);
        exit;
    }

    $cliente = $dados['cliente'] ?? [];
    $carrinho = $dados['carrinho'] ?? [];
    $total = $dados['total'] ?? 0;

    $cliente_id = $cliente['id'] ?? 1;
    $endereco_entrega = $cliente['endereco'] ?? 'Endereço não informado';
    $metodo_pagamento = $cliente['pagamento'] ?? 'PIX';

    // Inicia transação segura no banco de dados
    $pdo->beginTransaction();

    // 1. Grava o cabeçalho do pedido
    $stmtPedido = $pdo->prepare("INSERT INTO pedidos (cliente_id, endereco_entrega, metodo_pagamento, total, status) VALUES (?, ?, ?, ?, 'Pendente')");
    $stmtPedido->execute([$cliente_id, $endereco_entrega, $metodo_pagamento, $total]);
    $pedido_id = $pdo->lastInsertId();

    // 2. Grava cada item do carrinho na tabela relacional
    $stmtItem = $pdo->prepare("INSERT INTO itens_pedido (pedido_id, produto_nome, quantidade, preco_unitario) VALUES (?, ?, ?, ?)");
    
    foreach ($carrinho as $item) {
        $stmtItem->execute([
            $pedido_id,
            $item['nome'],
            $item['quantidade'],
            $item['preco']
        ]);
    }

    // Confirma a transação
    $pdo->commit();

    echo json_encode(['sucesso' => true, 'pedido_id' => $pedido_id]);

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['sucesso' => false, 'erro' => 'Erro no banco de dados: ' . $e->getMessage()]);
}
?>