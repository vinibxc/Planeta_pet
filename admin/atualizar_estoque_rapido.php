<?php
// admin/atualizar_estoque_rapido.php
session_start();
require_once __DIR__ . '/conexao.php';
header('Content-Type: text/plain; charset=utf-8');

if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    exit('erro');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('erro');
}
csrf_exigir();

$id      = (int)($_POST['id'] ?? 0);
$estoque = (int)($_POST['estoque'] ?? -1);
if ($id <= 0 || $estoque < 0 || $estoque > 999999) {
    exit('erro');
}

try {
    $stmt = $pdo->prepare("UPDATE produtos SET estoque = ? WHERE id = ?");
    $stmt->execute([$estoque, $id]);
    exit('sucesso');
} catch (Throwable $e) {
    registrar_erro('estoque_rapido', $e);
    exit('erro');
}