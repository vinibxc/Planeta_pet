<?php
require_once __DIR__ . '/admin/conexao.php';
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

// 1. VERIFICA SE É UM PEDIDO DE CANCELAMENTO
$acao = $_GET['acao'] ?? 'criar';

if ($acao === 'cancelar') {
    $input = file_get_contents("php://input");
    $dados = json_decode($input, true);
    $pedido_id = $dados['pedido_id'] ?? null;
    
    if ($pedido_id) {
        // Atualiza o pedido para Cancelado no banco de dados
        $stmt = $pdo->prepare("UPDATE pedidos SET status = 'Cancelado' WHERE id = ?");
        $stmt->execute([$pedido_id]);
        echo json_encode(['sucesso' => true]);
    } else {
        echo json_encode(['sucesso' => false, 'erro' => 'ID do pedido não fornecido.']);
    }
    exit; // Encerra o script para não processar a criação
}

// 2. FUNÇÃO PARA GERAR PIX VÁLIDO (BR CODE COM CRC16)
function gerarPixCopiaECola($chave_pix, $nome_recebedor, $cidade_recebedor, $valor, $id_pedido) {
    $nome_recebedor = substr(str_replace(' ', '', preg_replace('/[^A-Za-z0-9 ]/', '', $nome_recebedor)), 0, 25);
    $cidade_recebedor = substr(preg_replace('/[^A-Za-z0-9 ]/', '', $cidade_recebedor), 0, 15);
    $id_pedido = substr($id_pedido, 0, 25);
    $valor_formatado = number_format($valor, 2, '.', '');
    
    $payloadFormat = "000201";
    $merchantAccount = "26" . str_pad(strlen("0014br.gov.bcb.pix01" . str_pad(strlen($chave_pix), 2, "0", STR_PAD_LEFT) . $chave_pix), 2, "0", STR_PAD_LEFT) . "0014br.gov.bcb.pix01" . str_pad(strlen($chave_pix), 2, "0", STR_PAD_LEFT) . $chave_pix;
    $merchantCategCode = "52040000";
    $currency = "5303986";
    $txAmount = "54" . str_pad(strlen($valor_formatado), 2, "0", STR_PAD_LEFT) . $valor_formatado;
    $countryCode = "5802BR";
    $mName = "59" . str_pad(strlen($nome_recebedor), 2, "0", STR_PAD_LEFT) . $nome_recebedor;
    $mCity = "60" . str_pad(strlen($cidade_recebedor), 2, "0", STR_PAD_LEFT) . $cidade_recebedor;
    $addReqData = "62" . str_pad(strlen("05" . str_pad(strlen($id_pedido), 2, "0", STR_PAD_LEFT) . $id_pedido), 2, "0", STR_PAD_LEFT) . "05" . str_pad(strlen($id_pedido), 2, "0", STR_PAD_LEFT) . $id_pedido;
    
    $payload = $payloadFormat . $merchantAccount . $merchantCategCode . $currency . $txAmount . $countryCode . $mName . $mCity . $addReqData . "6304";
    
    $crc = 0xFFFF;
    for ($i = 0; $i < strlen($payload); $i++) {
        $crc ^= (ord($payload[$i]) << 8);
        for ($j = 0; $j < 8; $j++) {
            if ($crc & 0x8000) $crc = ($crc << 1) ^ 0x1021;
            else $crc = $crc << 1;
        }
    }
    $crc = strtoupper(str_pad(dechex($crc & 0xFFFF), 4, '0', STR_PAD_LEFT));
    return $payload . $crc;
}

try {
    $input = file_get_contents("php://input");
    $dados = json_decode($input, true);

    if (!$dados || empty($dados['carrinho'])) {
        echo json_encode(['sucesso' => false, 'erro' => 'Carrinho vazio.']);
        exit;
    }

    $cliente = $dados['cliente'] ?? [];
    $carrinho = $dados['carrinho'] ?? [];
    
    $cliente_id = $cliente['id'] ?? 1;
    $endereco_entrega = $cliente['endereco'] ?? 'Endereço não informado';
    $metodo_pagamento = $cliente['pagamento'] ?? 'PIX';
    $subtotal = $dados['subtotal'] ?? 0;
    $valor_frete = $dados['valor_frete'] ?? 0;
    $desconto = $dados['desconto'] ?? 0;
    $total = $dados['total'] ?? 0;

    $pdo->beginTransaction();

    // Grava o pedido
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

    // Processa Pagamento
    $dados_pagamento = null;
    $metodo_upper = strtoupper($metodo_pagamento);

    if (strpos($metodo_upper, 'PIX') !== false && strpos($metodo_upper, 'ENTREGA') === false) {
        
        // ========================================================
        // COLOQUE AQUI A SUA CHAVE PIX REAL (Email, CPF, Telefone)
        // ========================================================
        $sua_chave_pix = "73982560240"; // <-- Altere para a sua chave real!
        $nome_titular = "Planeta Pet";
        $cidade = "Salvador";
        
        $codigo_pix_real = gerarPixCopiaECola($sua_chave_pix, $nome_titular, $cidade, $total, "PD$pedido_id");
        
        $dados_pagamento = [
            'sucesso' => true,
            'tipo' => 'PIX',
            'pix_copia_cola' => $codigo_pix_real
        ];
    } 
    elseif (strpos($metodo_upper, 'CARTÃO') !== false && strpos($metodo_upper, 'ENTREGA') === false) {
        $transacao_id = 'TXN' . rand(100000, 999999);
        $dados_pagamento = [
            'sucesso' => true,
            'tipo' => 'CARTAO',
            'transacao_id' => $transacao_id
        ];
        $pdo->prepare("UPDATE pedidos SET status = 'Em Separação' WHERE id = ?")->execute([$pedido_id]);
    }

    $pdo->commit();

    echo json_encode(['sucesso' => true, 'pedido_id' => $pedido_id, 'pagamento' => $dados_pagamento]);

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['sucesso' => false, 'erro' => 'Erro: ' . $e->getMessage()]);
}
?>