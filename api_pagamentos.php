<?php
header('Content-Type: application/json');
require_once __DIR__ . '/admin/conexao.php';

$input = file_get_contents('php://input');
$dados = json_decode($input, true);

$emailRaw = $dados['email'] ?? ($dados['cliente']['email'] ?? '');
$emailCliente = filter_var($emailRaw, FILTER_VALIDATE_EMAIL) ? $emailRaw : '';

$nomeRaw = $dados['nome'] ?? ($dados['cliente']['nome'] ?? 'Cliente Planeta Pet');
$nomeCliente = !empty($nomeRaw) ? $nomeRaw : 'Cliente Planeta Pet';

// 1. CAPTURA O CPF (Essencial para produção)
// Certifique-se de que o seu script.js (no front-end) também esteja enviando a variável 'cpf' no JSON
$cpfRaw = $dados['cpf'] ?? ($dados['cliente']['cpf'] ?? '');
$cpfCliente = preg_replace('/[^0-9]/', '', $cpfRaw); // Remove pontos e traços

// Captura o ID do pedido (necessário para o Webhook identificar qual pedido foi pago)
$pedidoId = $dados['pedido_id'] ?? ($dados['id_pedido'] ?? '0');

$valorTotal = (float)($dados['total'] ?? 0);

if ($valorTotal <= 0) {
    echo json_encode(['sucesso' => false, 'erro' => 'Valor do pedido inválido.']);
    exit;
}

if (empty($emailCliente)) {
    echo json_encode(['sucesso' => false, 'erro' => 'O e-mail do cliente é obrigatório para gerar o Pix.']);
    exit;
}

// Token de Produção (fica em planeta_pet_private/config.php)
$access_token = cfg('mercadopago.access_token');

$body = [
    'transaction_amount' => $valorTotal,
    // 2. DESCRIÇÃO DINÂMICA: Isso permite que o webhook_mercadopago.php encontre o número do pedido
    'description' => 'Pedido #' . $pedidoId, 
    'payment_method_id' => 'pix',
    
    // 3. URL DO WEBHOOK: Avisa o Mercado Pago para onde mandar a confirmação de pagamento
    'notification_url' => 'https://planetapet2.com.br/webhook_mercadopago.php',
    
    'payer' => [
        'email' => $emailCliente,
        'first_name' => $nomeCliente
    ]
];

// Se existir CPF, insere no Payer (O Mercado Pago geralmente exige isso em Produção)
if (!empty($cpfCliente)) {
    $body['payer']['identification'] = [
        'type' => 'CPF',
        'number' => $cpfCliente
    ];
}

$curl = curl_init();

curl_setopt_array($curl, [
    CURLOPT_URL => "https://api.mercadopago.com/v1/payments",
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CUSTOMREQUEST => "POST",
    CURLOPT_POSTFIELDS => json_encode($body),
    CURLOPT_HTTPHEADER => [
        "Authorization: Bearer " . $access_token,
        "Content-Type: application/json",
        "X-Idempotency-Key: " . uniqid('pix_prod_', true)
    ],
]);

$response = curl_exec($curl);
$err = curl_error($curl);
curl_close($curl);

if ($err) {
    echo json_encode(['sucesso' => false, 'erro' => 'Erro cURL: ' . $err]);
    exit;
}

$resultado = json_decode($response, true);

if (isset($resultado['point_of_interaction']['transaction_data'])) {
    $qrCode = $resultado['point_of_interaction']['transaction_data']['qr_code'];
    $qrCodeBase64 = $resultado['point_of_interaction']['transaction_data']['qr_code_base64'];

    echo json_encode([
        'sucesso' => true,
        'payment_id' => $resultado['id'],
        'qr_code_base64' => $qrCodeBase64,
        'qr_code' => $qrCode,
        'pix_copia_cola' => $qrCode
    ]);
} else {
    $msg = $resultado['message'] ?? 'Erro desconhecido ao gerar o Pix';
    if (isset($resultado['cause'][0]['description'])) {
        $msg = $resultado['cause'][0]['description'];
    }
    echo json_encode(['sucesso' => false, 'erro' => 'Erro Mercado Pago: ' . $msg, 'detalhes' => $resultado]);
}
?>