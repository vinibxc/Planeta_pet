<?php
// admin/api_checagem_pedidos.php — usado pelo painel para avisar sobre pedidos novos
session_start();
require_once __DIR__ . '/conexao.php';
header('Content-Type: application/json; charset=utf-8');

exigir_admin(true);

$ultimoId = (int)($_GET['ultimo_id'] ?? 0);

try {
    $stmt = $pdo->prepare(
        "SELECT id, total, endereco_entrega FROM pedidos WHERE id > ? AND status = 'Pago' ORDER BY id ASC"
    );
    $stmt->execute([$ultimoId]);
    $novos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $novoMax = $ultimoId;
    foreach ($novos as $p) {
        $novoMax = max($novoMax, (int)$p['id']);
    }

    json_out(['sucesso' => true, 'novos_pedidos' => $novos, 'ultimo_id' => $novoMax]);
} catch (Throwable $e) {
    registrar_erro('checagem_pedidos', $e);
    json_out(['sucesso' => false, 'erro' => 'Erro ao consultar pedidos.'], 500);
}