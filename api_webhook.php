<?php
require_once __DIR__ . '/admin/conexao.php'; // Ajuste o caminho

$payload = file_get_contents('php://input');
$dados = json_decode($payload, true);

// O Mercado Pago envia notificações de várias coisas, queremos apenas atualizações de pagamento
if (!isset($dados['type']) || $dados['type'] !== 'payment' || !isset($dados['data']['id'])) {
    http_response_code(200); // Retorna 200 para o MP parar de avisar sobre coisas irrelevantes
    exit;
}

$id_pagamento_mp = $dados['data']['id'];

// SEU ACCESS TOKEN DO MERCADO PAGO
$access_token = 'APP_USR-REMOVIDO';

// VERIFICAÇÃO DE SEGURANÇA: Consultar o MP para saber se este pagamento existe mesmo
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
    $status_mp = $pagamento['status']; // Ex: 'approved', 'pending', 'cancelled'
    $descricao = $pagamento['description']; // Ex: "Pedido #47 - Planeta Pet"
    
    // Extrai o ID do pedido da descrição que enviamos no Passo 2
    preg_match('/Pedido #(\d+)/', $descricao, $matches);
    $pedido_id = $matches[1] ?? null;

    if ($pedido_id && $status_mp === 'approved') {
        
        // ATUALIZA O PEDIDO PARA PAGO NA SUA BASE DE DADOS
        $stmt = $pdo->prepare("UPDATE pedidos SET status = 'Pago / Em Separação' WHERE id = ?");
        $stmt->execute([$pedido_id]);
        
        // (Opcional) Aqui você pode manter o código do Twilio se quiser receber aviso no WhatsApp
    }
}

http_response_code(200); // Responder OK para o Mercado Pago
echo json_encode(['sucesso' => true]);
?>