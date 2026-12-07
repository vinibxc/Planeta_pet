<?php
// admin/remover_foto_galeria.php — agora só por POST com token CSRF
session_start();
require_once __DIR__ . '/conexao.php';

exigir_admin(true);
csrf_exigir(true);

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    json_out(['sucesso' => false, 'erro' => 'ID inválido.'], 400);
}

try {
    $st = $pdo->prepare("SELECT imagem FROM produto_imagens WHERE id = ?");
    $st->execute([$id]);
    $imagem = $st->fetchColumn();
    if ($imagem === false) {
        json_out(['sucesso' => false, 'erro' => 'Foto não encontrada.'], 404);
    }

    $pdo->prepare("DELETE FROM produto_imagens WHERE id = ?")->execute([$id]);
    apagar_imagem($imagem);

    json_out(['sucesso' => true]);
} catch (Throwable $e) {
    registrar_erro('remover_foto', $e);
    json_out(['sucesso' => false, 'erro' => 'Erro ao remover a foto.'], 500);
}