<?php
require_once __DIR__ . '/admin/conexao.php';

$payload = file_get_contents('php://input');
$dados = json_decode($payload, true);

if (!isset($dados['type']) || $dados['type'] !== 'payment' || !isset($dados['data']['id'])) {
    http_response_code(200);
    exit;
}

$id_pagamento_mp = $dados['data']['id'];
$access_token = 'APP_USR-REMOVIDO';

$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL => "https://api.mercadopago.com/v1/payments/" . $id_pagamento_mp,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ["Authorization: Bearer $access_token"]
]);
$resposta = curl_exec($curl);
curl_close($curl);

$pagamento = json_decode($resposta, true);

if (isset($pagamento['status'])) {
    $status_mp = $pagamento['status'];
    $descricao = $pagamento['description'];
    
    preg_match('/Pedido #(\d+)/', $descricao, $matches);
    $pedido_id = $matches[1] ?? null;

    if ($pedido_id && $status_mp === 'approved') {
        // Atualiza para 'Pago'
        $stmt = $pdo->prepare("UPDATE pedidos SET status = 'Pago' WHERE id = ?");
        $stmt->execute([$pedido_id]);
    }
}

http_response_code(200);
echo json_encode(['sucesso' => true]);
?>