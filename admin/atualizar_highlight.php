<?php
// admin/atualizar_highlight.php
session_start();
require_once __DIR__ . '/conexao.php';
header('Content-Type: text/plain; charset=utf-8');

if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    exit('unauthorized');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('erro');
}
csrf_exigir();

$id        = (int)($_POST['id'] ?? 0);
$highlight = (int)($_POST['highlight'] ?? 0) === 1 ? 1 : 0;
if ($id <= 0) {
    exit('erro');
}

try {
    $stmt = $pdo->prepare("UPDATE produtos SET highlight = ? WHERE id = ?");
    $stmt->execute([$highlight, $id]);
    exit('sucesso');
} catch (Throwable $e) {
    registrar_erro('highlight', $e);
    exit('erro');
}