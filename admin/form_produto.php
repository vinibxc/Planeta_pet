<?php
session_start();
require_once 'conexao.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$id = $_GET['id'] ?? null;

$produto = [
    'name' => '', 'category' => '', 'price' => '', 
    'highlight' => 0, 'aba' => '', 'unidade_venda' => '', 
    'estoque' => 0, 'img' => ''
];

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM produtos WHERE id = ?");
    $stmt->execute([$id]);
    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($resultado) $produto = $resultado;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $category = $_POST['category'];
    $price = $_POST['price'];
    $highlight = isset($_POST['highlight']) ? 1 : 0;
    $aba = $_POST['aba'];
    $unidade_venda = $_POST['unidade_venda'];
    $estoque = (int)$_POST['estoque'];
    $img = $produto['img']; 
    
    if (isset($_FILES['img']) && $_FILES['img']['error'] === UPLOAD_ERR_OK) {
        $extensao = strtolower(pathinfo($_FILES['img']['name'], PATHINFO_EXTENSION));
        $nomeSeguro = str_replace(' ', '_', $name); 
        $novoNome = $nomeSeguro . '.' . $extensao; 
        $destinoLocal = "../img/" . $novoNome; 
        
        if (move_uploaded_file($_FILES['img']['tmp_name'], $destinoLocal)) {
            $img = $novoNome; 
        }
    }

    if ($id) {
        $sql = "UPDATE produtos SET name=?, category=?, price=?, highlight=?, aba=?, unidade_venda=?, estoque=?, img=? WHERE id=?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$name, $category, $price, $highlight, $aba, $unidade_venda, $estoque, $img, $id]);
    } else {
        $sql = "INSERT INTO produtos (name, category, price, highlight, aba, unidade_venda, estoque, img) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$name, $category, $price, $highlight, $aba, $unidade_venda, $estoque, $img]);
    }
    
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <!-- Meta tag essencial para smartphones: ajusta o zoom e a largura -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="../img/Logo.png" type="image/png">    
    <title><?= $id ? 'Editar Produto' : 'Novo Produto' ?></title>
    <style>      
       /* Reset básico e tipografia moderna */
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; padding: 15px 10px; background: #eef2f5; margin: 0; }
        
        h2 { text-align: center; color: #2c3e50; font-size: 22px; margin-bottom: 20px; margin-top: 0; }
        
        /* Layout em cartão para o formulário */
        form { background: white; padding: 25px 20px; max-width: 600px; margin: 0 auto; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); box-sizing: border-box; }
        
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: #444; font-size: 14px; }
        
        /* Inputs maiores (min 44px altura) e com font-size 16px para evitar zoom no iOS */
        input[type="text"], input[type="number"], select { width: 100%; padding: 14px; box-sizing: border-box; border: 1px solid #ced4da; border-radius: 8px; font-size: 16px; background-color: #fcfcfc; transition: border-color 0.3s, box-shadow 0.3s; }
        input[type="text"]:focus, input[type="number"]:focus, select:focus { border-color: #2e8b57; outline: none; box-shadow: 0 0 0 3px rgba(46, 139, 87, 0.2); }
        
        /* Personalização do checkbox para toque facilitado */
        .checkbox-label { display: flex; align-items: center; gap: 12px; cursor: pointer; padding: 15px; background: #f8f9fa; border-radius: 8px; border: 1px solid #e9ecef; }
        input[type="checkbox"] { width: 22px; height: 22px; accent-color: #2e8b57; margin: 0; }
        
        /* Ajuste do campo de ficheiro */
        input[type="file"] { width: 100%; font-size: 15px; padding: 10px 0; color: #555; }
        
        .imagem-atual { margin-bottom: 15px; background: #f8f9fa; padding: 10px; border-radius: 8px; text-align: center; border: 1px dashed #ccc; }
        .imagem-atual img { max-width: 100%; height: auto; border-radius: 6px; }
        
        /* Botões grandes e empilhados para uso com uma mão */
        .botoes-acao { display: flex; flex-direction: column; gap: 12px; margin-top: 30px; }
        button { background: #2e8b57; color: white; border: none; padding: 16px; cursor: pointer; border-radius: 8px; font-weight: bold; font-size: 16px; width: 100%; transition: opacity 0.3s; }
        button:hover { opacity: 0.9; }
        
        .voltar { text-decoration: none; color: #495057; background: #e9ecef; padding: 16px; border-radius: 8px; font-weight: bold; font-size: 16px; text-align: center; display: block; width: 100%; box-sizing: border-box; transition: background 0.3s; }
        .voltar:hover { background: #dee2e6; }

        /* Se for visualizado num computador, os botões ficam lado a lado */
        @media (min-width: 600px) {
            body { padding: 40px 20px; }
            .botoes-acao { flex-direction: row; }
            button, .voltar { width: 50%; }
            .imagem-atual img { max-width: 120px; }
        }
    </style>
</head>
<body>

<form action="form_produto.php<?= $id ? '?id='.$id : '' ?>" method="POST" enctype="multipart/form-data">
    <h2><?= $id ? 'Editar Produto' : 'Cadastrar Novo Produto' ?></h2>
    
    <div class="form-group">
        <label>Nome do Produto:</label>
        <input type="text" name="name" value="<?= htmlspecialchars($produto['name']) ?>" placeholder="Ex: Ração Dog Premium 15kg" required>
    </div>

    <div class="form-group">
        <label>Aba (Secção principal):</label>
        <select id="aba" name="aba" required>
            <option value="">Selecione a Aba...</option>
            <option value="Rações">Rações</option>
            <option value="Petiscos">Petiscos</option>
            <option value="Produtos para Aves">Produtos para Aves</option>
            <option value="Medicamentos Pets">Medicamentos Pets</option>
            <option value="Acessórios para Pets">Acessórios para Pets</option>
            <option value="Higiene">Higiene</option>
            <option value="Produtos para Humanos">Produtos para Humanos</option>
        </select>
    </div>

    <div class="form-group">
        <label>Categoria (Marca ou Tipo):</label>
        <select id="category" name="category" required>
            <option value="">Primeiro selecione a Aba...</option>
        </select>
    </div>

    <div class="form-group">
        <label>Preço (R$):</label>
        <!-- type="number" no telemóvel abre o teclado numérico automaticamente -->
        <input type="number" step="0.01" name="price" value="<?= htmlspecialchars($produto['price']) ?>" placeholder="Ex: 19.90" required>
    </div>

    <div class="form-group" style="display: flex; gap: 15px;">
        <div style="flex: 1;">
            <label>Unid. Venda:</label>
            <input type="text" name="unidade_venda" value="<?= htmlspecialchars($produto['unidade_venda']) ?>" placeholder="ex: un, kg" required>
        </div>
        <div style="flex: 1;">
            <label>Estoque:</label>
            <input type="number" name="estoque" value="<?= htmlspecialchars($produto['estoque']) ?>" placeholder="Qtd" required>
        </div>
    </div>

    <div class="form-group">
        <label class="checkbox-label">
            <input type="checkbox" name="highlight" <?= $produto['highlight'] ? 'checked' : '' ?>>
            <span>Destacar na página inicial?</span>
        </label>
    </div>

    <div class="form-group">
        <label>Imagem do Produto:</label>
        <?php if ($produto['img']): ?>
            <div class="imagem-atual">
                <p style="margin: 0 0 10px 0; font-size: 13px; color: #666;">Imagem atual:</p>
                <img src="../img/<?= htmlspecialchars($produto['img']) ?>" alt="Imagem atual do produto">
            </div>
        <?php endif; ?>
        <input type="file" name="img" accept="image/*" <?= $id ? '' : 'required' ?>>
    </div>

    <div class="botoes-acao">
        <button type="submit">Guardar Produto</button>
        <a href="index.php" class="voltar">Cancelar</a>
    </div>
</form>

<script>
    const categoriasPorAba = {
        "Rações": ["Xerife", "Foster", "Destak", "Gran Plus", "Quatree", "Quali day", "Billy Dog & Cat", "Nature", "Alcanis", "Ammy dog", "Pitty", "Vittamax", "Quartz", "Faisca", "Snow", "Garf", "Whiskas", "Receita especial", "Evolute", "Bone"],
        "Petiscos":["Sachês", "Petiscos"],
        "Produtos para Aves": ["Sementes", "Ração para aves", "Acessórios para aves"],
        "Medicamentos Pets": ["Suplementos", "Medicamentos", "Inseticidas"],
        "Acessórios para Pets": ["Acessórios", "Casas e camas", "Comedor", "Brinquedos", "Coleiras e guias", "Enforcador de metal"],
        "Higiene": ["Shampoos", "Anti-xixi/coco", "Produtos de limpeza", "Perfumes"],
        "Produtos para Humanos": ["Para donos", "Doces", "Temperos"]
    };

    const selectAba = document.getElementById('aba');
    const selectCategoria = document.getElementById('category');

    function atualizarCategorias(abaSelecionada, categoriaPreSelecionada = '') {
        selectCategoria.innerHTML = '<option value="">Selecione uma categoria...</option>';
        if (categoriasPorAba[abaSelecionada]) {
            categoriasPorAba[abaSelecionada].forEach(cat => {
                const option = document.createElement('option');
                option.value = cat;
                option.textContent = cat;
                if (cat === categoriaPreSelecionada) option.selected = true;
                selectCategoria.appendChild(option);
            });
        }
    }

    selectAba.addEventListener('change', (e) => atualizarCategorias(e.target.value));

    const abaAtual = "<?= htmlspecialchars($produto['aba']) ?>";
    const categoriaAtual = "<?= htmlspecialchars($produto['category']) ?>";
    if (abaAtual) {
        selectAba.value = abaAtual;
        atualizarCategorias(abaAtual, categoriaAtual);
    }
</script>

</body>
</html>