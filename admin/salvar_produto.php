<?php
session_start();

// Verifica se está logado
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once 'conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 1. Recebe e sanitiza os dados do formulário
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    
    if ($id <= 0) {
        header("Location: editor_estoque.php?erro=id_invalido");
        exit;
    }

    // Dados da tabela 'produtos'
    $name = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $aba = trim($_POST['aba'] ?? '');
    $price = str_replace(',', '.', $_POST['price'] ?? '0');
    $estoque = (int)($_POST['estoque'] ?? 0);
    $unidade_venda = trim($_POST['unidade_venda'] ?? '');
    $highlight = (int)($_POST['highlight'] ?? 0);
    
    // Dados Fiscais (NF-e)
    $codigo_barras = trim($_POST['codigo_barras'] ?? '');
    if (empty($codigo_barras)) $codigo_barras = 'SEM GTIN';
    $ncm = trim($_POST['ncm'] ?? '');
    $cest = trim($_POST['cest'] ?? '');
    $origem_mercadoria = (int)($_POST['origem_mercadoria'] ?? 0);

    // Dados da tabela 'detalhes_produtos'
    $peso_quantidade = trim($_POST['peso_quantidade'] ?? '');
    $sabor = trim($_POST['sabor'] ?? '');
    $indicacoes = trim($_POST['indicacoes'] ?? '');
    $caracteristicas = trim($_POST['caracteristicas'] ?? '');

    try {
        $pdo->beginTransaction();

        // 2. Atualiza a Imagem (apenas a principal do form editar, campo "img")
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

        // 3. Monta e executa o UPDATE na tabela `produtos`
        if ($nova_imagem) {
            $sql_prod = "UPDATE produtos 
                         SET name = ?, category = ?, aba = ?, price = ?, estoque = ?, unidade_venda = ?, 
                             highlight = ?, codigo_barras = ?, ncm = ?, cest = ?, origem_mercadoria = ?, img = ? 
                         WHERE id = ?";
            $stmt_prod = $pdo->prepare($sql_prod);
            $stmt_prod->execute([$name, $category, $aba, $price, $estoque, $unidade_venda, 
                                 $highlight, $codigo_barras, $ncm, $cest, $origem_mercadoria, $nova_imagem, $id]);
        } else {
            $sql_prod = "UPDATE produtos 
                         SET name = ?, category = ?, aba = ?, price = ?, estoque = ?, unidade_venda = ?, 
                             highlight = ?, codigo_barras = ?, ncm = ?, cest = ?, origem_mercadoria = ? 
                         WHERE id = ?";
            $stmt_prod = $pdo->prepare($sql_prod);
            $stmt_prod->execute([$name, $category, $aba, $price, $estoque, $unidade_venda, 
                                 $highlight, $codigo_barras, $ncm, $cest, $origem_mercadoria, $id]);
        }

        // 4. Verifica e Atualiza/Insere na tabela `detalhes_produtos`
        $stmt_check = $pdo->prepare("SELECT id FROM detalhes_produtos WHERE produto_id = ?");
        $stmt_check->execute([$id]);
        $existe_detalhe = $stmt_check->fetch();

        if ($existe_detalhe) {
            $sql_detalhe = "UPDATE detalhes_produtos 
                            SET peso_quantidade = ?, sabor = ?, indicacoes = ?, caracteristicas = ? 
                            WHERE produto_id = ?";
            $stmt_det = $pdo->prepare($sql_detalhe);
            $stmt_det->execute([$peso_quantidade, $sabor, $indicacoes, $caracteristicas, $id]);
        } else {
            $sql_detalhe = "INSERT INTO detalhes_produtos (produto_id, peso_quantidade, sabor, indicacoes, caracteristicas) 
                            VALUES (?, ?, ?, ?, ?)";
            $stmt_det = $pdo->prepare($sql_detalhe);
            $stmt_det->execute([$id, $peso_quantidade, $sabor, $indicacoes, $caracteristicas]);
        }

        $pdo->commit();
        header("Location: editor_estoque.php?sucesso=produto_atualizado");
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