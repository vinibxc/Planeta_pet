<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once 'conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    $name = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $aba = trim($_POST['aba'] ?? '');
    $price = str_replace(',', '.', $_POST['price'] ?? '0');
    $highlight = (int)($_POST['highlight'] ?? 0);
    
    // Captura o desconto em R$
    $desconto = $highlight ? str_replace(',', '.', $_POST['desconto'] ?? '0') : 0.00;
    
    $estoque = (int)($_POST['estoque'] ?? 0);
    $unidade_venda = trim($_POST['unidade_venda'] ?? '');
    
    $codigo_barras = trim($_POST['codigo_barras'] ?? '');
    if (empty($codigo_barras)) $codigo_barras = 'SEM GTIN';
    $ncm = trim($_POST['ncm'] ?? '');
    $cest = trim($_POST['cest'] ?? '');
    $origem_mercadoria = (int)($_POST['origem_mercadoria'] ?? 0);

    $peso_quantidade = trim($_POST['peso_quantidade'] ?? '');
    $sabor = trim($_POST['sabor'] ?? '');
    $indicacoes = trim($_POST['indicacoes'] ?? '');
    $caracteristicas = trim($_POST['caracteristicas'] ?? '');

    try {
        $pdo->beginTransaction();

        $nova_imagem = false;
        if (isset($_FILES['img']) && $_FILES['img']['error'] === UPLOAD_ERR_OK) {
            $extensoes_permitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            $ext = strtolower(pathinfo($_FILES['img']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $extensoes_permitidas)) {
                $nomeCapa = 'p_' . mt_rand(100000, 999999) . '.' . $ext;
                $destinoCapa = "../img/" . $nomeCapa;
                if (move_uploaded_file($_FILES['img']['tmp_name'], $destinoCapa)) {
                    chmod($destinoCapa, 0644);
                    $nova_imagem = $nomeCapa;
                }
            }
        }

        if ($id > 0) {
            if ($nova_imagem) {
                $sql_prod = "UPDATE produtos SET name=?, category=?, aba=?, price=?, desconto=?, estoque=?, unidade_venda=?, highlight=?, codigo_barras=?, ncm=?, cest=?, origem_mercadoria=?, img=? WHERE id=?";
                $stmt_prod = $pdo->prepare($sql_prod);
                $stmt_prod->execute([$name, $category, $aba, $price, $desconto, $estoque, $unidade_venda, $highlight, $codigo_barras, $ncm, $cest, $origem_mercadoria, $nova_imagem, $id]);
            } else {
                $sql_prod = "UPDATE produtos SET name=?, category=?, aba=?, price=?, desconto=?, estoque=?, unidade_venda=?, highlight=?, codigo_barras=?, ncm=?, cest=?, origem_mercadoria=? WHERE id=?";
                $stmt_prod = $pdo->prepare($sql_prod);
                $stmt_prod->execute([$name, $category, $aba, $price, $desconto, $estoque, $unidade_venda, $highlight, $codigo_barras, $ncm, $cest, $origem_mercadoria, $id]);
            }
            $produto_id = $id;
        } else {
            $sql_prod = "INSERT INTO produtos (name, category, aba, price, desconto, estoque, unidade_venda, highlight, codigo_barras, ncm, cest, origem_mercadoria, img) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt_prod = $pdo->prepare($sql_prod);
            $stmt_prod->execute([$name, $category, $aba, $price, $desconto, $estoque, $unidade_venda, $highlight, $codigo_barras, $ncm, $cest, $origem_mercadoria, $nova_imagem ?: '']);
            $produto_id = $pdo->lastInsertId();
        }

        $stmt_check = $pdo->prepare("SELECT id FROM detalhes_produtos WHERE produto_id = ?");
        $stmt_check->execute([$produto_id]);
        if ($stmt_check->fetch()) {
            $stmt_det = $pdo->prepare("UPDATE detalhes_produtos SET peso_quantidade=?, sabor=?, indicacoes=?, caracteristicas=? WHERE produto_id=?");
            $stmt_det->execute([$peso_quantidade, $sabor, $indicacoes, $caracteristicas, $produto_id]);
        } else {
            $stmt_det = $pdo->prepare("INSERT INTO detalhes_produtos (produto_id, peso_quantidade, sabor, indicacoes, caracteristicas) VALUES (?, ?, ?, ?, ?)");
            $stmt_det->execute([$produto_id, $peso_quantidade, $sabor, $indicacoes, $caracteristicas]);
        }

        // Fotos Galeria
        if (isset($_FILES['galeria_fotos'])) {
            foreach ($_FILES['galeria_fotos']['tmp_name'] as $key => $tmpName) {
                if ($_FILES['galeria_fotos']['error'][$key] === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($_FILES['galeria_fotos']['name'][$key], PATHINFO_EXTENSION));
                    $nomeFotoGaleria = 'gal_' . uniqid() . '.' . $ext;
                    if (move_uploaded_file($tmpName, "../img/" . $nomeFotoGaleria)) {
                        $stmtGal = $pdo->prepare("INSERT INTO produto_imagens (produto_id, imagem) VALUES (?, ?)");
                        $stmtGal->execute([$produto_id, $nomeFotoGaleria]);
                    }
                }
            }
        }

        $pdo->commit();
        header("Location: editor_estoque.php?sucesso=produto_salvo");
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "Erro ao salvar produto: " . $e->getMessage();
        exit;
    }
} else {
    header("Location: editor_estoque.php");
    exit;
}