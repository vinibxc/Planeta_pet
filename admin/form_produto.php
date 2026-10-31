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

// BUSCA DINÂMICA
$stmtAbas = $pdo->query("SELECT DISTINCT aba FROM produtos WHERE aba IS NOT NULL AND aba != '' ORDER BY aba ASC");
$abasCadastradas = $stmtAbas->fetchAll(PDO::FETCH_COLUMN);

$stmtMapa = $pdo->query("SELECT DISTINCT aba, category FROM produtos WHERE aba IS NOT NULL AND aba != '' AND category IS NOT NULL AND category != '' ORDER BY category ASC");
$mapaAbaCat = [];
while ($row = $stmtMapa->fetch(PDO::FETCH_ASSOC)) {
    $mapaAbaCat[$row['aba']][] = $row['category'];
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
    
    header("Location: editor_estoque.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../img/Logo.png" type="image/png">    
    <title><?= $id ? 'Editar Produto' : 'Novo Produto' ?></title>
    <style>      
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; padding: 15px 10px; background: #eef2f5; margin: 0; }
        h2 { text-align: center; color: #2c3e50; font-size: 22px; margin-bottom: 20px; margin-top: 0; }
        form { background: white; padding: 25px 20px; max-width: 600px; margin: 0 auto; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); box-sizing: border-box; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: #444; font-size: 14px; }
        input[type="text"], input[type="number"], select { width: 100%; padding: 14px; box-sizing: border-box; border: 1px solid #ced4da; border-radius: 8px; font-size: 16px; background-color: #fcfcfc; }
        input[type="text"]:focus, input[type="number"]:focus, select:focus { border-color: #2e8b57; outline: none; box-shadow: 0 0 0 3px rgba(46, 139, 87, 0.2); }
        .checkbox-label { display: flex; align-items: center; gap: 12px; cursor: pointer; padding: 15px; background: #f8f9fa; border-radius: 8px; border: 1px solid #e9ecef; }
        input[type="checkbox"] { width: 22px; height: 22px; accent-color: #2e8b57; margin: 0; }
        input[type="file"] { width: 100%; font-size: 15px; padding: 10px 0; color: #555; }
        .imagem-atual { margin-bottom: 15px; background: #f8f9fa; padding: 10px; border-radius: 8px; text-align: center; border: 1px dashed #ccc; }
        .imagem-atual img { max-width: 100%; height: auto; border-radius: 6px; }
        .botoes-acao { display: flex; flex-direction: column; gap: 12px; margin-top: 30px; }
        button { background: #2e8b57; color: white; border: none; padding: 16px; cursor: pointer; border-radius: 8px; font-weight: bold; font-size: 16px; width: 100%; }
        button:hover { opacity: 0.9; }
        .voltar { text-decoration: none; color: #495057; background: #e9ecef; padding: 16px; border-radius: 8px; font-weight: bold; font-size: 16px; text-align: center; display: block; width: 100%; box-sizing: border-box; }
        
        /* Modal Style */
        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.6); z-index: 9999; display: none; justify-content: center; align-items: center; padding: 15px; }
        .modal-content { background-color: #fff; border-radius: 10px; position: relative; padding: 20px; width: 100%; max-width: 500px; box-shadow: 0 4px 15px rgba(0,0,0,0.2); }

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
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
            <label style="margin: 0;">Aba (Secção principal):</label>
            <button type="button" onclick="abrirModalNovaCat()" style="width: auto; padding: 4px 10px; font-size: 12px; background: #8e44ad;">+ Criar Aba/Cat</button>
        </div>
        <select id="aba" name="aba" required>
            <option value="">Selecione a Aba...</option>
            <?php foreach ($abasCadastradas as $abaItem): ?>
                <option value="<?= htmlspecialchars($abaItem) ?>" <?= $produto['aba'] === $abaItem ? 'selected' : '' ?>>
                    <?= htmlspecialchars($abaItem) ?>
                </option>
            <?php endforeach; ?>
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
        <a href="editor_estoque.php" class="voltar">Cancelar</a>
    </div>
</form>

<!-- MODAL PARA CADASTRAR NOVA ABA / CATEGORIA -->
<div id="modal-cat" class="modal-overlay" onclick="fecharModalNovaCat()">
    <div class="modal-content" onclick="event.stopPropagation()">
        <h3 style="margin-top: 0; color: #8e44ad;">📁 Cadastrar Nova Aba e Categoria</h3>
        <label>Aba (Selecione ou Escreva uma Nova):</label>
        <input type="text" id="pop-aba" list="lista-abas" placeholder="Ex: Rções ou Acessórios" style="margin-bottom: 12px;">
        <datalist id="lista-abas">
            <?php foreach ($abasCadastradas as $abaItem): ?>
                <option value="<?= htmlspecialchars($abaItem) ?>">
            <?php endforeach; ?>
        </datalist>

        <label>Nome da Categoria:</label>
        <input type="text" id="pop-categoria" placeholder="Ex: Arranhadores" style="margin-bottom: 15px;">

        <div style="display: flex; gap: 10px;">
            <button type="button" onclick="salvarPopCat()" style="background: #8e44ad;">Salvar</button>
            <button type="button" onclick="fecharModalNovaCat()" style="background: #7f8c8d;">Cancelar</button>
        </div>
    </div>
</div>

<script>
    const categoriasPorAba = <?= json_encode($mapaAbaCat, JSON_UNESCAPED_UNICODE); ?>;

    const selectAba = document.getElementById('aba');
    const selectCategoria = document.getElementById('category');

    function atualizarCategorias(abaSelecionada, categoriaPreSelecionada = '') {
        selectCategoria.innerHTML = '<option value="">Selecione uma categoria...</option>';
        
        if (categoriasPorAba[abaSelecionada] && categoriasPorAba[abaSelecionada].length > 0) {
            categoriasPorAba[abaSelecionada].forEach(cat => {
                const option = document.createElement('option');
                option.value = cat;
                option.textContent = cat;
                if (cat === categoriaPreSelecionada) option.selected = true;
                selectCategoria.appendChild(option);
            });
        }

        if (categoriaPreSelecionada && selectCategoria.value !== categoriaPreSelecionada) {
            const optionCustom = document.createElement('option');
            optionCustom.value = categoriaPreSelecionada;
            optionCustom.textContent = categoriaPreSelecionada;
            optionCustom.selected = true;
            selectCategoria.appendChild(optionCustom);
        }
    }

    selectAba.addEventListener('change', (e) => atualizarCategorias(e.target.value));

    const abaAtual = "<?= addslashes($produto['aba']) ?>";
    const categoriaAtual = "<?= addslashes($produto['category']) ?>";
    if (abaAtual) {
        selectAba.value = abaAtual;
        atualizarCategorias(abaAtual, categoriaAtual);
    }

    function abrirModalNovaCat() { document.getElementById('modal-cat').style.display = 'flex'; }
    function fecharModalNovaCat() { document.getElementById('modal-cat').style.display = 'none'; }

    function salvarPopCat() {
        const aba = document.getElementById('pop-aba').value.trim();
        const categoria = document.getElementById('pop-categoria').value.trim();

        fetch('salvar_categoria.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ aba, categoria })
        })
        .then(res => res.json())
        .then(data => {
            if (data.sucesso) {
                alert('Criado com sucesso!');
                location.reload();
            } else {
                alert('Erro: ' + data.erro);
            }
        });
    }
</script>

</body>
</html>