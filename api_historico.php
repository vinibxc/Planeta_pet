<?php
// api_historico.php — pedidos do cliente logado
require_once __DIR__ . '/admin/conexao.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_out(['sucesso' => false, 'erro' => 'Método não permitido.'], 405);
}

try {
    $clienteId = exigir_cliente_json();

    $stmt = $pdo->prepare("SELECT * FROM pedidos WHERE cliente_id = ? ORDER BY data_pedido DESC");
    $stmt->execute([$clienteId]);
    $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmtItens = $pdo->prepare("SELECT * FROM itens_pedido WHERE pedido_id = ?");
    foreach ($pedidos as $i => $pedido) {
        $stmtItens->execute([$pedido['id']]);
        $pedidos[$i]['itens'] = $stmtItens->fetchAll(PDO::FETCH_ASSOC);
    }

    json_out(['sucesso' => true, 'pedidos' => $pedidos]);
} catch (Throwable $e) {
    registrar_erro('historico', $e);
    json_out(['sucesso' => false, 'erro' => 'Não foi possível carregar o histórico.'], 500);
}