<?php
// admin/excluir_produto.php
session_start();
require_once __DIR__ . '/conexao.php';

exigir_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: editor_estoque.php');
    exit;
}
csrf_exigir();

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: editor_estoque.php?erro=produto');
    exit;
}

try {
    $pdo->beginTransaction();

    $st = $pdo->prepare("SELECT img FROM produtos WHERE id = ?");
    $st->execute([$id]);
    $capa = $st->fetchColumn();

    $st = $pdo->prepare("SELECT imagem FROM produto_imagens WHERE produto_id = ?");
    $st->execute([$id]);
    $galeria = $st->fetchAll(PDO::FETCH_COLUMN);

    $pdo->prepare("DELETE FROM produto_imagens WHERE produto_id = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM detalhes_produtos WHERE produto_id = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM produtos WHERE id = ?")->execute([$id]);

    $pdo->commit();

    // Só apaga os arquivos depois que o banco confirmou a exclusão
    apagar_imagem($capa);
    foreach ($galeria as $foto) {
        apagar_imagem($foto);
    }

    header('Location: editor_estoque.php?sucesso=produto_excluido');
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    registrar_erro('excluir_produto', $e);
    header('Location: editor_estoque.php?erro=excluir');
    exit;
}