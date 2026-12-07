<?php
// api_pedidos.php — criação e cancelamento de pedidos
require_once __DIR__ . '/admin/conexao.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['sucesso' => false, 'erro' => 'Método não permitido.'], 405);
}

$acao  = $_GET['acao'] ?? 'criar';
$dados = json_decode(file_get_contents('php://input'), true);
if (!is_array($dados)) {
    $dados = [];
}

/** Gera o Pix no Mercado Pago. Lança exceção em caso de falha. */
function criar_pix_mercadopago(int $pedidoId, float $valor, array $cli): array {
    $partes = explode(' ', trim($cli['nome']), 2);

    $body = [
        'transaction_amount' => $valor,
        'description'        => 'Pedido #' . $pedidoId . ' - Planeta Pet',
        'payment_method_id'  => 'pix',
        'external_reference' => (string)$pedidoId,
        'notification_url'   => cfg('mercadopago.notification_url'),
        'payer'              => [
            'email'      => $cli['email'],
            'first_name' => $partes[0],
            'last_name'  => $partes[1] ?? 'Cliente',
        ],
    ];

    $cpf = so_digitos($cli['cpf'] ?? '');
    if (strlen($cpf) === 11) {
        $body['payer']['identification'] = ['type' => 'CPF', 'number' => $cpf];
    }

    $ch = curl_init('https://api.mercadopago.com/v1/payments');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 25,
        CURLOPT_POSTFIELDS     => json_encode($body, JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . cfg('mercadopago.access_token'),
            'Content-Type: application/json',
            'X-Idempotency-Key: pedido-' . $pedidoId,
        ],
    ]);
    $raw  = curl_exec($ch);
    $err  = curl_error($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false || $err !== '') {
        throw new RuntimeException('cURL Mercado Pago: ' . $err);
    }
    $resp = json_decode($raw, true);
    $tx   = $resp['point_of_interaction']['transaction_data'] ?? null;
    if ($http >= 300 || empty($tx['qr_code'])) {
        throw new RuntimeException('Mercado Pago HTTP ' . $http . ': ' . ($resp['message'] ?? $raw));
    }

    return [
        'transacao_id'    => $resp['id'],
        'pix_copia_cola'  => $tx['qr_code'],
        'qr_code_base64'  => $tx['qr_code_base64'] ?? null,
    ];
}

try {
    $clienteId = exigir_cliente_json();

    // ---------- CANCELAR (só pedido do próprio cliente e ainda pendente) ----------
    if ($acao === 'cancelar') {
        $pedidoId = (int)($dados['pedido_id'] ?? 0);
        if ($pedidoId <= 0) {
            json_out(['sucesso' => false, 'erro' => 'Pedido inválido.']);
        }
        $stmt = $pdo->prepare("UPDATE pedidos SET status = 'Cancelado' WHERE id = ? AND cliente_id = ? AND status = 'Pendente'");
        $stmt->execute([$pedidoId, $clienteId]);
        if ($stmt->rowCount() === 0) {
            json_out(['sucesso' => false, 'erro' => 'Não foi possível cancelar este pedido.']);
        }
        json_out(['sucesso' => true, 'mensagem' => 'Pedido cancelado.']);
    }

    if ($acao !== 'criar') {
        json_out(['sucesso' => false, 'erro' => 'Ação inválida.'], 400);
    }

    // ---------- CRIAR PEDIDO ----------
    $stmt = $pdo->prepare("SELECT nome, email, cpf FROM clientes WHERE id = ?");
    $stmt->execute([$clienteId]);
    $cli = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$cli) {
        json_out(['sucesso' => false, 'erro' => 'Cadastro não encontrado. Faça login novamente.', 'redirecionar_login' => true], 401);
    }

    $carrinho = $dados['carrinho'] ?? [];
    if (!is_array($carrinho) || count($carrinho) === 0 || count($carrinho) > 50) {
        json_out(['sucesso' => false, 'erro' => 'Carrinho inválido.']);
    }

    $infoCliente = $dados['cliente'] ?? [];
    $endereco  = mb_substr(trim((string)($infoCliente['endereco'] ?? '')), 0, 255);
    $pagamento = trim((string)($infoCliente['pagamento'] ?? ''));

    $formasValidas = [
        'Pagar Agora: PIX',
        'Pagar na Entrega: Dinheiro',
        'Pagar na Entrega: Maquininha',
        'Pagar na Entrega: PIX (Na Entrega)',
    ];
    if ($endereco === '') {
        json_out(['sucesso' => false, 'erro' => 'Informe o endereço de entrega ou escolha a retirada.']);
    }
    if (!in_array($pagamento, $formasValidas, true)) {
        json_out(['sucesso' => false, 'erro' => 'Forma de pagamento inválida.']);
    }

    $retirada = in_array($endereco, ['Retirar no balcão', 'Balcão / Retirada'], true);
    $pixOnline = ($pagamento === 'Pagar Agora: PIX');

    // Preços e estoque vêm do banco, nunca do navegador
    $stmtProd = $pdo->prepare("SELECT id, name, price, desconto, highlight, estoque FROM produtos WHERE id = ?");
    $itens    = [];
    $subtotal = 0.0;

    foreach ($carrinho as $item) {
        $produtoId = (int)($item['produto_id'] ?? $item['id'] ?? 0);
        $qtd       = (int)($item['quantidade'] ?? 0);
        if ($produtoId <= 0 || $qtd < 1 || $qtd > 99) {
            json_out(['sucesso' => false, 'erro' => 'Há um item inválido no carrinho.']);
        }

        $stmtProd->execute([$produtoId]);
        $p = $stmtProd->fetch(PDO::FETCH_ASSOC);
        if (!$p) {
            json_out(['sucesso' => false, 'erro' => 'Um produto do carrinho não está mais disponível.']);
        }
        if ((int)$p['estoque'] < $qtd) {
            json_out(['sucesso' => false, 'erro' => 'Estoque insuficiente para ' . $p['name'] . '.']);
        }

        $preco = (float)$p['price'];
        // Ajuste esta regra se o desconto for aplicado de outra forma no script.js
        if ((int)$p['highlight'] === 1 && (float)$p['desconto'] > 0) {
            $preco = max(0.0, $preco - (float)$p['desconto']);
        }
        $preco = round($preco, 2);

        $subtotal += $preco * $qtd;
        $itens[] = ['id' => (int)$p['id'], 'nome' => $p['name'], 'qtd' => $qtd, 'preco' => $preco];
    }

    $frete = $retirada ? 0.0 : (float)cfg('loja.taxa_entrega');
    $total = round($subtotal + $frete, 2);

    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "INSERT INTO pedidos (cliente_id, endereco_entrega, metodo_pagamento, subtotal, valor_frete, desconto, total, status)
         VALUES (?, ?, ?, ?, ?, 0, ?, 'Pendente')"
    );
    $stmt->execute([$clienteId, $endereco, $pagamento, round($subtotal, 2), $frete, $total]);
    $pedidoId = (int)$pdo->lastInsertId();

    $stmtItem = $pdo->prepare(
        "INSERT INTO itens_pedido (pedido_id, produto_id, produto_nome, quantidade, preco_unitario) VALUES (?, ?, ?, ?, ?)"
    );
    foreach ($itens as $it) {
        $stmtItem->execute([$pedidoId, $it['id'], $it['nome'], $it['qtd'], $it['preco']]);
    }

    $pagamentoResposta = ['sucesso' => true, 'tipo' => 'OUTRO'];
    if ($pixOnline) {
        $pix = criar_pix_mercadopago($pedidoId, $total, $cli);
        $pagamentoResposta = [
            'sucesso'        => true,
            'tipo'           => 'PIX',
            'transacao_id'   => $pix['transacao_id'],
            'pix_copia_cola' => $pix['pix_copia_cola'],
            'qr_code_base64' => $pix['qr_code_base64'],
        ];
    }

    $pdo->commit();
    json_out(['sucesso' => true, 'pedido_id' => $pedidoId, 'total' => $total, 'pagamento' => $pagamentoResposta]);

} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    registrar_erro('api_pedidos', $e);
    json_out(['sucesso' => false, 'erro' => 'Não foi possível concluir o pedido. Tente novamente.'], 500);
}