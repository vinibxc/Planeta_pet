<?php
// admin/api_webhook.php
require_once 'conexao.php';
require_once 'api_bling.php'; 

$payload = file_get_contents('php://input');
$dados = json_decode($payload, true);

if (!isset($dados['type']) || $dados['type'] !== 'payment' || !isset($dados['data']['id'])) {
    http_response_code(200);
    exit;
}

$id_pagamento_mp = $dados['data']['id'];
$access_token_mp = 'APP_USR-REMOVIDO';

$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL => "https://api.mercadopago.com/v1/payments/" . $id_pagamento_mp,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ["Authorization: Bearer $access_token_mp"]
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
        $stmt = $pdo->prepare("UPDATE pedidos SET status = 'Pago' WHERE id = ?");
        $stmt->execute([$pedido_id]);

        $stmtPed = $pdo->prepare("SELECT p.*, c.nome, c.cpf, c.telefone FROM pedidos p JOIN clientes c ON p.cliente_id = c.id WHERE p.id = ?");
        $stmtPed->execute([$pedido_id]);
        $pedido = $stmtPed->fetch(PDO::FETCH_ASSOC);

        $stmtItens = $pdo->prepare("SELECT * FROM itens_pedido WHERE pedido_id = ?");
        $stmtItens->execute([$pedido_id]);
        $itens = $stmtItens->fetchAll(PDO::FETCH_ASSOC);

        $produtos_bling = [];
        foreach ($itens as $item) {
            $produtos_bling[] = [
                'codigo' => $item['produto_id'],
                'nome' => $item['produto_nome'],
                'quantidade' => $item['quantidade'],
                'subtotal' => $item['preco_unitario']
            ];
        }

        $dados_emissao = [
            'id' => $pedido['id'],
            'cpf' => $pedido['cpf'],
            'nome' => $pedido['nome'],
            'telefone' => $pedido['telefone'],
            'valor_total_pedido' => $pedido['total'],
            'produtos' => $produtos_bling
        ];

        // Envia para o Bling como venda online
        $retorno = enviarPedidoBling($dados_emissao, 'online');
    }
}

http_response_code(200);
echo json_encode(['sucesso' => true]);
?>