<?php
header('Content-Type: application/json');
require_once __DIR__ . '/admin/conexao.php';

$input = file_get_contents('php://input');
$dados = json_decode($input, true);

// Busca o e-mail tanto na raiz quanto dentro do objeto 'cliente' enviado pelo script.js
$emailRaw = $dados['email'] ?? ($dados['cliente']['email'] ?? '');
$emailCliente = filter_var($emailRaw, FILTER_VALIDATE_EMAIL) ? $emailRaw : '';

$nomeRaw = $dados['nome'] ?? ($dados['cliente']['nome'] ?? 'Cliente Planeta Pet');
$nomeCliente = !empty($nomeRaw) ? $nomeRaw : 'Cliente Planeta Pet';

$valorTotal = (float)($dados['total'] ?? 0);

if ($valorTotal <= 0) {
    echo json_encode(['sucesso' => false, 'erro' => 'Valor do pedido inválido.']);
    exit;
}

if (empty($emailCliente)) {
    echo json_encode(['sucesso' => false, 'erro' => 'O e-mail do cliente é obrigatório para gerar o Pix.']);
    exit;
}

// Token de Produção
$access_token = 'APP_USR-REMOVIDO';

$body = [
    'transaction_amount' => $valorTotal,
    'description' => 'Pedido Planeta Pet',
    'payment_method_id' => 'pix',
    'payer' => [
        'email' => $emailCliente,
        'first_name' => $nomeCliente
    ]
];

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
        'pix_copia_cola' => $qrCode // Garante compatibilidade com o script.js
    ]);
} else {
    $msg = $resultado['message'] ?? 'Erro desconhecido ao gerar o Pix';
    if (isset($resultado['cause'][0]['description'])) {
        $msg = $resultado['cause'][0]['description'];
    }
    echo json_encode(['sucesso' => false, 'erro' => 'Erro Mercado Pago: ' . $msg, 'detalhes' => $resultado]);
}
?>