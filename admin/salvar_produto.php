<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once 'conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    
    // Tabela: produtos
    $name = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $aba = trim($_POST['aba'] ?? 'Rações');
    $price = (float)($_POST['price'] ?? 0);
    $estoque = (int)($_POST['estoque'] ?? 0);
    $unidade_venda = trim($_POST['unidade_venda'] ?? 'unidade');
    $highlight = (int)($_POST['highlight'] ?? 0);

    // Tabela: detalhes_produtos (Atributos exatos do SQL)
    $peso_quantidade = trim($_POST['peso_quantidade'] ?? '');
    $sabor = trim($_POST['sabor'] ?? '');
    $indicacoes = trim($_POST['indicacoes'] ?? '');
    $caracteristicas = trim($_POST['caracteristicas'] ?? '');

    if ($id > 0 && !empty($name)) {
        try {
            $pdo->beginTransaction();

            // 1. Tratamento da Imagem
            $sqlImg = "";
            $paramsImg = [];
            
            if (isset($_FILES['img']) && $_FILES['img']['error'] === UPLOAD_ERR_OK) {
                $ext = pathinfo($_FILES['img']['name'], PATHINFO_EXTENSION);
                $nomeImagem = 'prod_' . uniqid() . '.' . $ext;
                $destino = '../img/' . $nomeImagem;

                if (move_uploaded_file($_FILES['img']['tmp_name'], $destino)) {
                    $sqlImg = ", img = ?";
                    $paramsImg[] = $nomeImagem;
                }
            }

            // 2. Atualiza a tabela `produtos`
            $sqlProd = "UPDATE produtos SET 
                            name = ?, 
                            category = ?, 
                            aba = ?, 
                            price = ?, 
                            estoque = ?, 
                            unidade_venda = ?, 
                            highlight = ? 
                            $sqlImg 
                        WHERE id = ?";
            
            $paramsProd = array_merge([$name, $category, $aba, $price, $estoque, $unidade_venda, $highlight], $paramsImg, [$id]);
            $stmtProd = $pdo->prepare($sqlProd);
            $stmtProd->execute($paramsProd);

            // 3. Atualiza ou insere na tabela `detalhes_produtos`
            $stmtCheck = $pdo->prepare("SELECT id FROM detalhes_produtos WHERE produto_id = ?");
            $stmtCheck->execute([$id]);
            $detalheExistente = $stmtCheck->fetch(PDO::FETCH_ASSOC);

            if ($detalheExistente) {
                $sqlDet = "UPDATE detalhes_produtos SET 
                                peso_quantidade = ?, 
                                sabor = ?, 
                                indicacoes = ?, 
                                caracteristicas = ? 
                            WHERE produto_id = ?";
                $stmtDet = $pdo->prepare($sqlDet);
                $stmtDet->execute([$peso_quantidade, $sabor, $indicacoes, $caracteristicas, $id]);
            } else {
                $sqlDet = "INSERT INTO detalhes_produtos (produto_id, peso_quantidade, sabor, indicacoes, caracteristicas) 
                           VALUES (?, ?, ?, ?, ?)";
                $stmtDet = $pdo->prepare($sqlDet);
                $stmtDet->execute([$id, $peso_quantidade, $sabor, $indicacoes, $caracteristicas]);
            }

            $pdo->commit();
            header("Location: editor_estoque.php?sucesso=1");
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            echo "Erro ao guardar alterações: " . $e->getMessage();
            exit;
        }
    } else {
        header("Location: editor_estoque.php?erro=dados_invalidos");
        exit;
    }
} else {
    header("Location: editor_estoque.php");
    exit;
}