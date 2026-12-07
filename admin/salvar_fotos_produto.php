<?php
// admin/salvar_fotos_produto.php — capa e galeria, com validação real do arquivo
session_start();
require_once __DIR__ . '/conexao.php';

exigir_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: editor_estoque.php');
    exit;
}
csrf_exigir();

$produtoId = (int)($_POST['id'] ?? 0);
if ($produtoId <= 0) {
    header('Location: editor_estoque.php?erro=produto');
    exit;
}

$extensoes = ['jpg', 'png', 'webp', 'gif'];

try {
    $pdo->beginTransaction();

    if (isset($_FILES['img_capa'])) {
        $ext = validar_imagem_upload($_FILES['img_capa'], $extensoes);
        if ($ext !== null) {
            $nome    = nome_arquivo_seguro('prod_', $ext);
            $destino = PASTA_IMG . '/' . $nome;
            if (move_uploaded_file($_FILES['img_capa']['tmp_name'], $destino)) {
                @chmod($destino, 0644);
                $pdo->prepare("UPDATE produtos SET img = ? WHERE id = ?")->execute([$nome, $produtoId]);
            }
        }
    }

    if (isset($_FILES['novas_galeria'])) {
        $g = $_FILES['novas_galeria'];
        foreach ($g['name'] as $i => $nomeOriginal) {
            $arquivo = [
                'name'     => $nomeOriginal,
                'tmp_name' => $g['tmp_name'][$i],
                'error'    => $g['error'][$i],
                'size'     => $g['size'][$i],
            ];
            $ext = validar_imagem_upload($arquivo, $extensoes);
            if ($ext === null) {
                continue;
            }
            $nome    = nome_arquivo_seguro('gal_', $ext);
            $destino = PASTA_IMG . '/' . $nome;
            if (move_uploaded_file($arquivo['tmp_name'], $destino)) {
                @chmod($destino, 0644);
                $pdo->prepare("INSERT INTO produto_imagens (produto_id, imagem) VALUES (?, ?)")->execute([$produtoId, $nome]);
            }
        }
    }

    $pdo->commit();
    header('Location: editor_estoque.php?sucesso=fotos_salvas');
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    registrar_erro('salvar_fotos', $e);
    header('Location: editor_estoque.php?erro=fotos');
    exit;
}