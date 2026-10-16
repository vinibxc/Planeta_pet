<?php
require_once __DIR__ . '/admin/conexao.php';
header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");

//conexão pro localhost
/*$host = 'localhost';
$db   = 'planeta_pet';
$user = 'root';
$pass = '';*/
// conexão que o servidor usa
/*$host = '100.84.33.18';
$db   = 'planeta_pet';
$user = 'planeta_user';
$pass = 'SENHA_REMOVIDA';*/
 
try {
    $cliente_id = $_GET['cliente_id'] ?? 0;

    if (!$cliente_id) {
        echo json_encode(['sucesso' => false, 'erro' => 'Cliente não identificado.']);
        exit;
    }

    // Busca os pedidos do cliente
    $stmt = $pdo->prepare("SELECT * FROM pedidos WHERE cliente_id = ? ORDER BY data_pedido DESC");
    $stmt->execute([$cliente_id]);
    $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Para cada pedido, busca os itens associados
    foreach ($pedidos as &$pedido) {
        $stmtItens = $pdo->prepare("SELECT * FROM itens_pedido WHERE pedido_id = ?");
        $stmtItens->execute([$pedido['id']]);
        $pedido['itens'] = $stmtItens->fetchAll(PDO::FETCH_ASSOC);
    }

    echo json_encode(['sucesso' => true, 'pedidos' => $pedidos]);

} catch (Exception $e) {
    echo json_encode(['sucesso' => false, 'erro' => $e->getMessage()]);
}
?>