<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once 'conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $produto_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($produto_id > 0) {
        try {
            $pdo->beginTransaction();

            // 1. Atualizar Foto de Capa (se enviada)
            if (isset($_FILES['img_capa']) && $_FILES['img_capa']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['img_capa']['name'], PATHINFO_EXTENSION));
                $nomeCapa = 'prod_' . uniqid() . '.' . $ext;
                $destinoCapa = "../img/" . $nomeCapa;
                
                if (move_uploaded_file($_FILES['img_capa']['tmp_name'], $destinoCapa)) {
                    chmod($destinoCapa, 0644); // Libera a leitura da imagem no servidor
                    $stmtCapa = $pdo->prepare("UPDATE produtos SET img = ? WHERE id = ?");
                    $stmtCapa->execute([$nomeCapa, $produto_id]);
                }
            }

            // 2. Adicionar Fotos na Galeria
            if (isset($_FILES['novas_galeria'])) {
                foreach ($_FILES['novas_galeria']['tmp_name'] as $key => $tmpName) {
                    if ($_FILES['novas_galeria']['error'][$key] === UPLOAD_ERR_OK) {
                        $ext = strtolower(pathinfo($_FILES['novas_galeria']['name'][$key], PATHINFO_EXTENSION));
                        $nomeFotoGaleria = 'gal_' . uniqid() . '.' . $ext;
                        $destinoGaleria = "../img/" . $nomeFotoGaleria;
                        
                        if (move_uploaded_file($tmpName, $destinoGaleria)) {
                            chmod($destinoGaleria, 0644); // Libera a leitura da imagem no servidor
                            $stmtGal = $pdo->prepare("INSERT INTO produto_imagens (produto_id, imagem) VALUES (?, ?)");
                            $stmtGal->execute([$produto_id, $nomeFotoGaleria]);
                        }
                    }
                }
            }

            $pdo->commit();
            header("Location: editor_estoque.php?sucesso=fotos_salvas");
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            echo "Erro ao salvar fotos: " . $e->getMessage();
            exit;
        }
    }
}

header("Location: editor_estoque.php");
exit;