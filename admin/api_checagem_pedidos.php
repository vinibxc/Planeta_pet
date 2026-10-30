<?php
require_once 'conexao.php';
header('Content-Type: application/json');

// O JavaScript enviará o ID do último pedido que ele já conhece
$ultimo_id = isset($_GET['ultimo_id']) ? intval($_GET['ultimo_id']) : 0;

try {
    // Busca pedidos aprovados ("Em Separação") que possuem um ID maior que o último verificado
    $stmt = $pdo->prepare("SELECT id, total, endereco_entrega FROM pedidos WHERE id > ? AND status = 'Em Separação'");
    $stmt->execute([$ultimo_id]);
    $novos_pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Identifica qual é o novo ID máximo para o JavaScript guardar
    $novo_max_id = $ultimo_id;
    if (count($novos_pedidos) > 0) {
        $novo_max_id = max(array_column($novos_pedidos, 'id'));
    }

    echo json_encode([
        'sucesso' => true,
        'novos_pedidos' => $novos_pedidos,
        'ultimo_id' => $novo_max_id
    ]);
} catch (PDOException $e) {
    echo json_encode(['sucesso' => false, 'erro' => $e->getMessage()]);
}
?>