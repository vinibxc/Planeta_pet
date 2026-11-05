<?php
// admin/pdv.php (Parte do Backend PHP)
require_once 'conexao.php';
require_once 'api_bling.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'finalizar_venda') {
    $carrinho = json_decode($_POST['carrinho'], true);
    $metodo_pagamento = $_POST['metodo_pagamento'];
    $cpf_cliente = $_POST['cpf_cliente'] ?? '';
    
    if(empty($carrinho)) {
        die(json_encode(['erro' => 'Carrinho vazio']));
    }

    $total = 0;
    foreach($carrinho as $item) { $total += $item['total']; }

    $stmt = $pdo->prepare("INSERT INTO pedidos (cliente_id, endereco_entrega, metodo_pagamento, subtotal, total, status, status_entrega) VALUES (NULL, 'Loja Física', ?, ?, ?, 'Pago', 'Entregue')");
    $stmt->execute([$metodo_pagamento, $total, $total]);
    $pedido_id = $pdo->lastInsertId();

    $produtos_bling = [];
    foreach ($carrinho as $item) {
        $stmtItem = $pdo->prepare("INSERT INTO itens_pedido (pedido_id, produto_id, produto_nome, quantidade, preco_unitario) VALUES (?, ?, ?, ?, ?)");
        $stmtItem->execute([$pedido_id, $item['id'], $item['nome'], $item['quantidade'], $item['preco']]);
        
        $produtos_bling[] = [
            'codigo' => $item['id'],
            'nome' => $item['nome'],
            'quantidade' => $item['quantidade'],
            'subtotal' => $item['preco']
        ];
    }

    $dados_emissao = [
        'id' => $pedido_id,
        'cpf' => $cpf_cliente,
        'nome' => $cpf_cliente ? 'Consumidor' : '',
        'valor_total_pedido' => $total,
        'produtos' => $produtos_bling
    ];

    // Envia para o Bling como venda de balcão
    $retorno = enviarPedidoBling($dados_emissao, 'balcao');

    // Retorna sucesso para o JavaScript do PDV limpar a tela
    echo json_encode(['sucesso' => true, 'mensagem' => 'Venda finalizada e enviada ao ERP.']);
    exit;
}

// ... [INSERIR AQUI O MESMO HTML E JS DA VERSÃO ANTERIOR DO PDV] ...
?>