<?php
session_start();
require_once 'conexao.php';

// Proteção da rota
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Recebe e limpa os dados do formulário
    $id = $_POST['id'] ?? '';
    $name = trim($_POST['name'] ?? '');
    $aba = $_POST['aba'] ?? '';
    $category = $_POST['category'] ?? '';
    $estoque = (int)($_POST['estoque'] ?? 0);
    $unidade_venda = trim($_POST['unidade_venda'] ?? '');
    
    // Converte vírgula para ponto no preço (caso o utilizador digite formato BR)
    $price = str_replace(',', '.', $_POST['price'] ?? '0');
    $price = (float)$price;

    // Resgata a imagem atual do banco de dados (se for uma edição)
    $img = '';
    if (!empty($id)) {
        $stmt = $pdo->prepare("SELECT img FROM produtos WHERE id = ?");
        $stmt->execute([$id]);
        $produto = $stmt->fetch(PDO::FETCH_ASSOC);
        $img = $produto['img'] ?? '';
    }

    // Processamento de Upload da Nova Imagem (se enviada)
    if (isset($_FILES['img']) && $_FILES['img']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['img']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        
        if (in_array($ext, $allowed)) {
            // Gera um nome único para evitar conflitos
            $newName = uniqid('prod_') . '.' . $ext;
            $dest = '../img/' . $newName;
            
            if (move_uploaded_file($_FILES['img']['tmp_name'], $dest)) {
                // Remove a imagem antiga do disco para não acumular lixo
                if (!empty($img) && file_exists('../img/' . $img)) {
                    unlink('../img/' . $img);
                }
                $img = $newName; // Atualiza a variável com o novo nome
            }
        }
    }

    // Executa a query no Banco de Dados
    if (!empty($id)) {
        // Atualiza produto existente
        $sql = "UPDATE produtos SET name = ?, aba = ?, category = ?, price = ?, estoque = ?, unidade_venda = ?, img = ? WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$name, $aba, $category, $price, $estoque, $unidade_venda, $img, $id]);
    } else {
        // Insere novo produto (caso o arquivo seja usado futuramente para cadastro direto)
        $sql = "INSERT INTO produtos (name, aba, category, price, estoque, unidade_venda, img) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$name, $aba, $category, $price, $estoque, $unidade_venda, $img]);
    }

    // Redireciona de volta para o painel
    header("Location: editor_estoque.php");
    exit;
}
?>