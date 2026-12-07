<?php
session_start();
require_once 'conexao.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$id = $_GET['id'] ?? null;

$produto = [
    'name' => '', 'category' => '', 'price' => '', 'desconto' => 0.00,
    'ncm' => '', 'cest' => '', 'origem_mercadoria' => 0,
    'highlight' => 0, 'aba' => '', 'unidade_venda' => 'unidade', 
    'estoque' => 0, 'img' => '',
    'peso_quantidade' => '', 'sabor' => '', 'indicacoes' => '', 'caracteristicas' => ''
];

$fotos_galeria = [];

if ($id) {
    $stmt = $pdo->prepare("SELECT p.*, dp.peso_quantidade, dp.sabor, dp.indicacoes, dp.caracteristicas 
                           FROM produtos p 
                           LEFT JOIN detalhes_produtos dp ON p.id = dp.produto_id 
                           WHERE p.id = ?");
    $stmt->execute([$id]);
    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($resultado) $produto = $resultado;

    $stmtFotos = $pdo->prepare("SELECT * FROM produto_imagens WHERE produto_id = ? ORDER BY id ASC");
    $stmtFotos->execute([$id]);
    $fotos_galeria = $stmtFotos->fetchAll(PDO::FETCH_ASSOC);
}

$stmtAbas = $pdo->query("SELECT DISTINCT aba FROM produtos WHERE aba IS NOT NULL AND aba != '' ORDER BY aba ASC");
$abasCadastradas = $stmtAbas->fetchAll(PDO::FETCH_COLUMN);

$stmtMapa = $pdo->query("SELECT DISTINCT aba, category FROM produtos WHERE aba IS NOT NULL AND aba != '' AND category IS NOT NULL AND category != '' ORDER BY category ASC");
$mapaAbaCat = [];
while ($row = $stmtMapa->fetch(PDO::FETCH_ASSOC)) {
    $mapaAbaCat[$row['aba']][] = $row['category'];
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="<?= escapar(csrf_token()) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../img/Logo.png" type="image/png">    
    <title><?= $id ? 'Editar Produto' : 'Novo Produto' ?></title>
    <style>      
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; padding: 15px 10px; background: #eef2f5; margin: 0; }
        h2 { text-align: center; color: #2c3e50; font-size: 22px; margin-bottom: 20px; margin-top: 0; }
        form { background: white; padding: 25px 20px; max-width: 650px; margin: 0 auto; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); box-sizing: border-box; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: #444; font-size: 14px; }
        input[type="text"], input[type="number"], select, textarea { width: 100%; padding: 14px; box-sizing: border-box; border: 1px solid #ced4da; border-radius: 8px; font-size: 16px; background-color: #fcfcfc; }
        textarea { resize: vertical; min-height: 80px; }
        .checkbox-label { display: flex; align-items: center; gap: 12px; cursor: pointer; padding: 15px; background: #f8f9fa; border-radius: 8px; border: 1px solid #e9ecef; }
        input[type="checkbox"] { width: 22px; height: 22px; accent-color: #2e8b57; margin: 0; }
        .section-title { font-size: 16px; color: #2e8b57; border-bottom: 2px solid #e9ecef; padding-bottom: 5px; margin-top: 35px; margin-bottom: 20px; font-weight: bold; }
        .galeria-preview { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 10px; }
        .thumb-box { position: relative; width: 75px; height: 75px; border: 1px solid #ddd; border-radius: 6px; overflow: hidden; background: #fafafa; }
        .thumb-box img { width: 100%; height: 100%; object-fit: contain; }
        .btn-remover-foto { position: absolute; top: 2px; right: 2px; background: #e74c3c; color: white; border: none; border-radius: 50%; width: 20px; height: 20px; font-size: 12px; cursor: pointer; display: flex; align-items: center; justify-content: center; font-weight: bold; }
        .botoes-acao { display: flex; gap: 12px; margin-top: 30px; }
        button, .voltar { background: #2e8b57; color: white; border: none; padding: 16px; cursor: pointer; border-radius: 8px; font-weight: bold; font-size: 16px; text-align: center; text-decoration: none; display: block; width: 100%; }
        .voltar { background: #e9ecef; color: #495057; }
    </style>
</head>
<body>

<form action="salvar_produto.php" method="POST" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= escapar(csrf_token()) ?>">
    <?php if($id): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>
    <h2><?= $id ? 'Editar Produto' : 'Cadastrar Novo Produto' ?></h2>
    
    <div class="section-title" style="margin-top: 0;">📦 Dados Principais</div>
    <div class="form-group">
        <label>Nome do Produto:</label>
        <input type="text" name="name" value="<?= htmlspecialchars($produto['name']) ?>" required>
    </div>

    <div style="display: flex; gap: 15px;">
        <div class="form-group" style="flex: 1;">
            <label>Aba:</label>
            <select id="aba" name="aba" required>
                <option value="">Selecione...</option>
                <?php foreach ($abasCadastradas as $abaItem): ?>
                    <option value="<?= htmlspecialchars($abaItem) ?>" <?= $produto['aba'] === $abaItem ? 'selected' : '' ?>><?= htmlspecialchars($abaItem) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="flex: 1;">
            <label>Categoria:</label>
            <select id="category" name="category" required>
                <option value="">Selecione a Aba primeiro...</option>
            </select>
        </div>
    </div>

    <div style="display: flex; gap: 15px;">
        <div class="form-group" style="flex: 1;">
            <label>Preço Base / Original (R$):</label>
            <input type="number" step="0.01" name="price" value="<?= htmlspecialchars($produto['price']) ?>" required>
        </div>
        <div class="form-group" style="flex: 1;">
            <label>Estoque:</label>
            <input type="number" name="estoque" value="<?= htmlspecialchars($produto['estoque']) ?>" required>
        </div>
        <div class="form-group" style="flex: 1;">
            <label>Unidade:</label>
            <input type="text" name="unidade_venda" value="<?= htmlspecialchars($produto['unidade_venda']) ?>" required>
        </div>
    </div>

    <div class="form-group">
        <label class="checkbox-label">
            <input type="checkbox" name="highlight" id="check-highlight" <?= $produto['highlight'] ? 'checked' : '' ?> onchange="toggleDescontoForm()">
            <span>Destacar na página inicial? (Promoção)</span>
        </label>
    </div>

    <div class="form-group" id="bloco-desconto" style="display: <?= $produto['highlight'] ? 'block' : 'none' ?>; background: #fff3e5; padding: 15px; border-radius: 8px; border: 1px solid #ffa903;">
        <label style="color: #d35400;">Valor a ser Descontado (R$):</label>
        <p style="font-size: 12px; color: #666; margin: 0 0 10px 0;">Este valor será subtraído do preço original na loja.</p>
        <input type="number" step="0.01" name="desconto" value="<?= htmlspecialchars($produto['desconto'] ?? '0.00') ?>" placeholder="Ex: 10.00">
    </div>

    <!-- 🧾 INFORMAÇÕES FISCAIS -->
    <div class="section-title">🧾 Informações Fiscais (Para Emissão de Notas)</div>
    <div style="display: flex; gap: 15px;">
        <div class="form-group" style="flex: 1;">
            <label>Código de Barras (GTIN/EAN):</label>
            <input type="text" name="codigo_barras" placeholder="Ex: 7891234567890" maxlength="14">
        </div>
        <div class="form-group" style="flex: 1;">
            <label>NCM (8 dígitos):</label>
            <input type="text" name="ncm" value="<?= htmlspecialchars($produto['ncm']) ?>" placeholder="Ex: 23091000" maxlength="10">
        </div>
        <div class="form-group" style="flex: 1;">
            <label>CEST (Opcional):</label>
            <input type="text" name="cest" value="<?= htmlspecialchars($produto['cest']) ?>" placeholder="Ex: 28.061.00" maxlength="10">
        </div>
    </div>
    <div class="form-group">
        <label>Origem da Mercadoria:</label>
        <select name="origem_mercadoria">
            <option value="0" <?= $produto['origem_mercadoria'] == 0 ? 'selected' : '' ?>>0 - Nacional</option>
            <option value="1" <?= $produto['origem_mercadoria'] == 1 ? 'selected' : '' ?>>1 - Estrangeira - Importação direta</option>
            <option value="2" <?= $produto['origem_mercadoria'] == 2 ? 'selected' : '' ?>>2 - Estrangeira - Adquirida no mercado interno</option>
        </select>
    </div>

    <div class="section-title">📋 Especificações Técnicas (Opcional)</div>
    <div style="display: flex; gap: 15px;">
        <div class="form-group" style="flex: 1;">
            <label>Peso / Quantidade:</label>
            <input type="text" name="peso_quantidade" value="<?= htmlspecialchars($produto['peso_quantidade']) ?>" placeholder="Ex: 15kg, 500ml">
        </div>
        <div class="form-group" style="flex: 1;">
            <label>Sabor:</label>
            <input type="text" name="sabor" value="<?= htmlspecialchars($produto['sabor']) ?>" placeholder="Ex: Frango, Carne">
        </div>
    </div>
    <div class="form-group">
        <label>Indicações:</label>
        <input type="text" name="indicacoes" value="<?= htmlspecialchars($produto['indicacoes']) ?>" placeholder="Ex: Cães adultos">
    </div>
    <div class="form-group">
        <label>Características / Descrição:</label>
        <textarea name="caracteristicas" placeholder="Especificações completas..."><?= htmlspecialchars($produto['caracteristicas']) ?></textarea>
    </div>

    <div class="section-title">🖼️ Imagens do Produto (Capa + Galeria)</div>
    <div class="form-group">
        <label>Imagem Principal (Capa):</label>
        <?php if ($produto['img']): ?>
            <div style="margin-bottom: 8px;"><img src="../img/<?= htmlspecialchars($produto['img']) ?>" style="max-height: 80px; border-radius: 4px;"></div>
        <?php endif; ?>
        <input type="file" name="img" accept="image/*">
    </div>

    <div class="form-group">
        <label>Fotos Adicionais da Galeria (Múltiplas):</label>
        <input type="file" name="galeria_fotos[]" accept="image/*" multiple>
        
        <?php if (!empty($fotos_galeria)): ?>
            <div class="galeria-preview">
                <?php foreach ($fotos_galeria as $foto): ?>
                    <div class="thumb-box" id="foto-gal-<?= $foto['id'] ?>">
                        <img src="../img/<?= htmlspecialchars($foto['imagem']) ?>">
                        <button type="button" class="btn-remover-foto" onclick="removerFotoGaleria(<?= $foto['id'] ?>)">×</button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="botoes-acao">
        <button type="submit">Salvar Produto</button>
        <a href="editor_estoque.php" class="voltar">Cancelar</a>
    </div>
</form>

<script>
    function toggleDescontoForm() {
        const check = document.getElementById('check-highlight');
        const bloco = document.getElementById('bloco-desconto');
        if (check.checked) {
            bloco.style.display = 'block';
        } else {
            bloco.style.display = 'none';
        }
    }

    const categoriasPorAba = <?= json_encode($mapaAbaCat, JSON_UNESCAPED_UNICODE); ?>;
    const selectAba = document.getElementById('aba');
    const selectCategoria = document.getElementById('category');

    function atualizarCategorias(abaSelecionada, categoriaPreSelecionada = '') {
        selectCategoria.innerHTML = '<option value="">Selecione...</option>';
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
    if ("<?= addslashes($produto['aba']) ?>") {
        selectAba.value = "<?= addslashes($produto['aba']) ?>";
        atualizarCategorias("<?= addslashes($produto['aba']) ?>", "<?= addslashes($produto['category']) ?>");
    }

    function tokenCsrf() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.content : '';
}

function postAdmin(url, campos) {
    return fetch(url, {
        method: 'POST',
        headers: { 'X-CSRF-Token': tokenCsrf() },
        body: new URLSearchParams(campos || {})
    });
}

function excluirProduto(id) {
    if (!confirm('Excluir este produto? Esta ação não pode ser desfeita.')) return;
    postAdmin('excluir_produto.php', { id: id })
        .then(() => { window.location.href = 'editor_estoque.php?sucesso=produto_excluido'; })
        .catch(() => alert('Erro ao excluir produto.'));
}

function removerFotoGaleria(idFoto) {
    if (!confirm('Deseja apagar esta foto da galeria?')) return;
    postAdmin('remover_foto_galeria.php', { id: idFoto })
        .then(r => r.json())
        .then(data => {
            if (data.sucesso) {
                const el = document.getElementById('foto-gal-' + idFoto);
                if (el) el.remove();
            } else {
                alert('Erro ao remover foto.');
            }
        })
        .catch(() => alert('Erro de conexão.'));
}
    
</script>
</body>
</html>