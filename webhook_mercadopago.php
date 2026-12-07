<?php
// webhook_mercadopago.php — notificações de pagamento do Mercado Pago
require_once __DIR__ . '/admin/conexao.php';

/** Confere a assinatura x-signature enviada pelo Mercado Pago. */
function assinatura_mp_valida(string $dataId): bool {
    $assinatura = $_SERVER['HTTP_X_SIGNATURE'] ?? '';
    $requestId  = $_SERVER['HTTP_X_REQUEST_ID'] ?? '';
    if ($assinatura === '' || $requestId === '' || $dataId === '') {
        return false;
    }

    $ts = null;
    $v1 = null;
    foreach (explode(',', $assinatura) as $parte) {
        $par = explode('=', trim($parte), 2);
        if (count($par) === 2) {
            if ($par[0] === 'ts') { $ts = $par[1]; }
            if ($par[0] === 'v1') { $v1 = $par[1]; }
        }
    }
    if ($ts === null || $v1 === null) {
        return false;
    }

    $manifesto = 'id:' . strtolower($dataId) . ';request-id:' . $requestId . ';ts:' . $ts . ';';
    $esperado  = hash_hmac('sha256', $manifesto, cfg('mercadopago.webhook_secret'));
    return hash_equals($esperado, $v1);
}

// ---------- FLUXO PRINCIPAL ----------
$corpo  = json_decode(file_get_contents('php://input'), true) ?: [];
$dataId = (string)($_GET['data_id'] ?? ($corpo['data']['id'] ?? ''));

if (!assinatura_mp_valida($dataId)) {
    http_response_code(401);
    exit;
}
if (($corpo['type'] ?? '') !== 'payment') {
    http_response_code(200);
    exit;
}

// Consulta o pagamento direto na API: não confia no conteúdo da notificação
$ch = curl_init('https://api.mercadopago.com/v1/payments/' . rawurlencode($dataId));
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 20,
    CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . cfg('mercadopago.access_token')],
]);
$raw  = curl_exec($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$pag = json_decode((string)$raw, true);
if ($http !== 200 || !is_array($pag)) {
    http_response_code(500); // o Mercado Pago tenta de novo
    exit;
}

$pedidoId = (int)($pag['external_reference'] ?? 0);
if ($pedidoId <= 0 || ($pag['status'] ?? '') !== 'approved') {
    http_response_code(200);
    exit;
}

try {
    $pdo->beginTransaction();

    $st = $pdo->prepare("SELECT id, total, status FROM pedidos WHERE id = ? FOR UPDATE");
    $st->execute([$pedidoId]);
    $pedido = $st->fetch(PDO::FETCH_ASSOC);

    if (!$pedido || $pedido['status'] === 'Pago') {
        // Não encontrado ou já processado (notificação repetida)
        $pdo->rollBack();
        http_response_code(200);
        exit;
    }

    if (abs((float)$pag['transaction_amount'] - (float)$pedido['total']) > 0.009) {
        $pdo->rollBack();
        error_log('[planeta_pet][webhook] valor pago diferente do total do pedido ' . $pedidoId);
        http_response_code(200);
        exit;
    }

    $pdo->prepare("UPDATE pedidos SET status = 'Pago' WHERE id = ?")->execute([$pedidoId]);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    registrar_erro('webhook', $e);
    http_response_code(500);
    exit;
}

http_response_code(200);