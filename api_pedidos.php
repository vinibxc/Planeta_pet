<?php
header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

require_once __DIR__ . '/admin/conexao.php';
error_reporting(0);
ini_set('display_errors', 0);

$input = file_get_contents("php://input");
$dados = json_decode($input, true);

$acao = $_GET['acao'] ?? 'criar';

// 1. CANCELAMENTO DE PEDIDO (EX: PIX NÃO PAGO)
if ($acao === 'cancelar') {
    $pedido_id = $dados['pedido_id'] ?? null;
    $motivo = $dados['motivo'] ?? 'Cancelado por falta de pagamento';
    
    if ($pedido_id) {
        $stmt = $pdo->prepare("UPDATE pedidos SET status = 'Cancelado' WHERE id = ?");
        $stmt->execute([$pedido_id]);
        echo json_encode(['sucesso' => true, 'mensagem' => $motivo]);
    } else {
        echo json_encode(['sucesso' => false, 'erro' => 'ID do pedido não informado.']);
    }
    exit;
}

try {
    if (!$dados || empty($dados['carrinho'])) {
        echo json_encode(['sucesso' => false, 'erro' => 'Carrinho vazio.']);
        exit;
    }

    $cliente = $dados['cliente'] ?? [];
    $carrinho = $dados['carrinho'] ?? [];
    
    $cliente_id = $cliente['id'] ?? 1;
    $email_cliente = $cliente['email'] ?? 'cliente@planetapet.com.br';
    $nome_cliente = $cliente['nome'] ?? 'Cliente Planeta Pet';
    
    // Captura e limpa o CPF enviado no JSON
    $cpf_raw = $cliente['cpf'] ?? ($dados['cpf'] ?? '');
    $cpf_cliente = preg_replace('/[^0-9]/', '', $cpf_raw);

    $endereco_entrega = $cliente['endereco'] ?? 'Endereço não informado';
    $metodo_pagamento = $cliente['pagamento'] ?? 'Pagar na Entrega: Pix';
    $subtotal = $dados['subtotal'] ?? 0;
    $valor_frete = $dados['valor_frete'] ?? 0;
    $desconto = $dados['desconto'] ?? 0;
    $total = (float)($dados['total'] ?? 0);

    $pdo->beginTransaction();

    // Grava inicialmente com status 'Pendente'
    $stmtPedido = $pdo->prepare("INSERT INTO pedidos (cliente_id, endereco_entrega, metodo_pagamento, subtotal, valor_frete, desconto, total, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'Pendente')");
    $stmtPedido->execute([$cliente_id, $endereco_entrega, $metodo_pagamento, $subtotal, $valor_frete, $desconto, $total]);
    $pedido_id = $pdo->lastInsertId();

    $stmtBuscaProduto = $pdo->prepare("SELECT id FROM produtos WHERE name = ? LIMIT 1");
    $stmtItem = $pdo->prepare("INSERT INTO itens_pedido (pedido_id, produto_id, produto_nome, quantidade, preco_unitario) VALUES (?, ?, ?, ?, ?)");
    
    foreach ($carrinho as $item) {
        $produto_id = $item['produto_id'] ?? null;
        $nome_produto = $item['nome'] ?? $item['name'] ?? '';

        if (!$produto_id) {
            $stmtBuscaProduto->execute([$nome_produto]);
            $produto = $stmtBuscaProduto->fetch(PDO::FETCH_ASSOC);
            $produto_id = $produto ? $produto['id'] : 1; 
        }
        $stmtItem->execute([$pedido_id, $produto_id, $nome_produto, $item['quantidade'], $item['preco']]);
    }

    $dados_pagamento = null;
    $metodo_upper = strtoupper($metodo_pagamento);

    // PIX ONLINE (MERCADO PAGO)
    if (strpos($metodo_upper, 'PIX') !== false && strpos($metodo_upper, 'ENTREGA') === false) {
        $access_token = 'APP_USR-REMOVIDO';

        $dados_mp = [
            "transaction_amount" => $total,
            "description" => "Pedido #$pedido_id - Planeta Pet",
            "payment_method_id" => "pix",
            "notification_url" => "https://planetapet2.com.br/webhook_mercadopago.php",
            "payer" => [ 
                "email" => $email_cliente,
                "first_name" => $nome_cliente
            ]
        ];

        // Inclui CPF se estiver presente
        if (!empty($cpf_cliente)) {
            $dados_mp['payer']['identification'] = [
                'type' => 'CPF',
                'number' => $cpf_cliente
            ];
        }

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => "https://api.mercadopago.com/v1/payments",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($dados_mp),
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer $access_token",
                "Content-Type: application/json",
                "X-Idempotency-Key: " . uniqid('ped_', true)
            ]
        ]);

        $resposta = curl_exec($curl);
        $err = curl_error($curl);
        curl_close($curl);

        if ($err) {
            throw new Exception("Erro cURL: " . $err);
        }

        $mp_response = json_decode($resposta, true);

        if (isset($mp_response['id']) && isset($mp_response['point_of_interaction'])) {
            $dados_pagamento = [
                'sucesso' => true,
                'tipo' => 'PIX',
                'transacao_id' => $mp_response['id'],
                'pix_copia_cola' => $mp_response['point_of_interaction']['transaction_data']['qr_code']
            ];
        } else {
            // MONTA A MENSAGEM DETALHADA COM O RETORNO DA API DO MERCADO PAGO
            $msg_mp = $mp_response['message'] ?? 'Erro retornado pela API do Mercado Pago';
            $causas = [];
            
            if (!empty($mp_response['cause']) && is_array($mp_response['cause'])) {
                foreach ($mp_response['cause'] as $c) {
                    $causas[] = ($c['code'] ?? '') . ': ' . ($c['description'] ?? '');
                }
            }

            $detalhe_causas = !empty($causas) ? ' | Detalhes: ' . implode(' ; ', $causas) : '';
            
            throw new Exception("Mercado Pago ($msg_mp)$detalhe_causas");
        }
    } else {
        $dados_pagamento = ['sucesso' => true, 'tipo' => 'OUTRO'];
    }

    $pdo->commit();
    echo json_encode(['sucesso' => true, 'pedido_id' => $pedido_id, 'pagamento' => $dados_pagamento]);

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['sucesso' => false, 'erro' => $e->getMessage()]);
}
?>