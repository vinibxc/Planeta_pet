<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once 'conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $produto_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $erro_upload = false;

    if ($produto_id > 0) {
        try {
            $pdo->beginTransaction();
            // Permite apenas formatos que funcionam nativamente em sites
            $extensoes_permitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

            // 1. Atualizar Foto de Capa (se enviada)
            if (isset($_FILES['img_capa']) && $_FILES['img_capa']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['img_capa']['name'], PATHINFO_EXTENSION));
                
                if (in_array($ext, $extensoes_permitidas)) {
                    // Gera um nome bem mais curto (ex: p_123456.jpg) para evitar cortes no banco
                    $nomeCapa = 'p_' . mt_rand(100000, 999999) . '.' . $ext;
                    $destinoCapa = "../img/" . $nomeCapa;
                    
                    if (move_uploaded_file($_FILES['img_capa']['tmp_name'], $destinoCapa)) {
                        chmod($destinoCapa, 0644); // Garante permissão de leitura
                        $stmtCapa = $pdo->prepare("UPDATE produtos SET img = ? WHERE id = ?");
                        $stmtCapa->execute([$nomeCapa, $produto_id]);
                    }
                } else {
                    $erro_upload = true;
                }
            }

            // 2. Adicionar Fotos na Galeria
            if (isset($_FILES['novas_galeria'])) {
                foreach ($_FILES['novas_galeria']['tmp_name'] as $key => $tmpName) {
                    if ($_FILES['novas_galeria']['error'][$key] === UPLOAD_ERR_OK) {
                        $ext = strtolower(pathinfo($_FILES['novas_galeria']['name'][$key], PATHINFO_EXTENSION));
                        
                        if (in_array($ext, $extensoes_permitidas)) {
                            // Gera um nome bem mais curto (ex: g_123456.jpg)
                            $nomeFotoGaleria = 'g_' . mt_rand(100000, 999999) . '.' . $ext;
                            $destinoGaleria = "../img/" . $nomeFotoGaleria;
                            
                            if (move_uploaded_file($tmpName, $destinoGaleria)) {
                                chmod($destinoGaleria, 0644); // Garante permissão de leitura
                                $stmtGal = $pdo->prepare("INSERT INTO produto_imagens (produto_id, imagem) VALUES (?, ?)");
                                $stmtGal->execute([$produto_id, $nomeFotoGaleria]);
                            }
                        } else {
                            $erro_upload = true;
                        }
                    }
                }
            }

            $pdo->commit();
            
            // Retorna feedback para a interface caso tenham subido fotos HEIC ou PDFs
            if ($erro_upload) {
                header("Location: editor_estoque.php?erro=formato_invalido");
            } else {
                header("Location: editor_estoque.php?sucesso=fotos_salvas");
            }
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