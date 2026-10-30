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

// 1. VERIFICA SE É UM PEDIDO DE CANCELAMENTO
$acao = $_GET['acao'] ?? 'criar';

if ($acao === 'cancelar') {
    $pedido_id = $dados['pedido_id'] ?? null;
    if ($pedido_id) {
        $stmt = $pdo->prepare("UPDATE pedidos SET status = 'Cancelado' WHERE id = ?");
        $stmt->execute([$pedido_id]);
        echo json_encode(['sucesso' => true]);
    } else {
        echo json_encode(['sucesso' => false, 'erro' => 'ID não fornecido.']);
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
    $endereco_entrega = $cliente['endereco'] ?? 'Endereço não informado';
    $metodo_pagamento = $cliente['pagamento'] ?? 'PIX';
    $subtotal = $dados['subtotal'] ?? 0;
    $valor_frete = $dados['valor_frete'] ?? 0;
    $desconto = $dados['desconto'] ?? 0;
    $total = (float)($dados['total'] ?? 0);

    $pdo->beginTransaction();

    // Grava o pedido com status inicial 'Pendente'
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

    // SE FOR PIX ONLINE, CHAMA A API DO MERCADO PAGO
    if (strpos($metodo_upper, 'PIX') !== false && strpos($metodo_upper, 'ENTREGA') === false) {
        
        $access_token = 'APP_USR-REMOVIDO'; // <-- Cole seu token aqui

        $dados_mp = [
            "transaction_amount" => $total,
            "description" => "Pedido #$pedido_id - Planeta Pet",
            "payment_method_id" => "pix",
            "payer" => [
                "email" => $email_cliente
            ]
        ];

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => "https://api.mercadopago.com/v1/payments",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($dados_mp),
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer $access_token",
                "Content-Type: application/json"
            ]
        ]);

        $resposta = curl_exec($curl);
        curl_close($curl);
        $mp_response = json_decode($resposta, true);

        if (isset($mp_response['id']) && isset($mp_response['point_of_interaction'])) {
            $dados_pagamento = [
                'sucesso' => true,
                'tipo' => 'PIX',
                'transacao_id' => $mp_response['id'],
                'pix_copia_cola' => $mp_response['point_of_interaction']['transaction_data']['qr_code']
            ];
        } else {
            throw new Error("Erro ao gerar Pix no Mercado Pago: " . json_encode($mp_response));
        }
    } 
    // SE FOR OUTRO MÉTODO (EX: CARTÃO NA ENTREGA)
    else {
        $dados_pagamento = ['sucesso' => true, 'tipo' => 'OUTRO'];
        $pdo->prepare("UPDATE pedidos SET status = 'Em Separação' WHERE id = ?")->execute([$pedido_id]);
    }

    $pdo->commit();
    echo json_encode(['sucesso' => true, 'pedido_id' => $pedido_id, 'pagamento' => $dados_pagamento]);

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['sucesso' => false, 'erro' => 'Erro: ' . $e->getMessage()]);
}
?>