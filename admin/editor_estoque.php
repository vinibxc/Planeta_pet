<?php
session_start();

// 1. Processa o Logout primeiro (antes de qualquer validação)
if (isset($_GET['sair'])) {
    session_unset();
    session_destroy();
    header("Location: ../index.html");
    exit;
}

// 2. Proteção da página: se não estiver logado, manda para o login.php
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once 'conexao.php';

// Ordem alfabética pelo nome do produto
$stmt =$pdo->query("SELECT * FROM produtos ORDER BY name ASC");
$produtos =$stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Painel Administrativo - Planeta Pet</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { margin: 0; display: flex; height: 100vh; background-color: #f4f6f9; color: #333; }
        
        /* Menu Lateral (Sidebar) */
        .sidebar { width: 250px; background-color: #009b3a; color: white; display: flex; flex-direction: column; }
        .sidebar h2 { text-align: center; padding: 25px 0; margin: 0; font-size: 24px; letter-spacing: 1px; }
        .menu-item { padding: 15px 20px; color: white; text-decoration: none; display: block; font-weight: 600; transition: 0.3s; }
        .menu-item:hover { background-color: #007a2e; }
        .menu-item.active { background-color: #007a2e; border-left: 5px solid #f1c40f; }
    
        .sidebar-bottom .menu-item { background-color: #007a2e; border-top: 1px solid #009b3a; }
        .sidebar-bottom .menu-logout { background-color: #e74c3c; text-align: center; }
        .sidebar-bottom .menu-logout:hover { background-color: #c0392b; }

        /* Conteúdo Principal */
        .main-content { flex: 1; padding: 30px; overflow-y: auto; }
        .header-top { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #eaeaea; padding-bottom: 15px; margin-bottom: 25px; flex-wrap: wrap; gap: 10px; }
        .header-top h2 { margin: 0; color: #444; font-size: 22px; }
        
        .conteudo { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        .barra-controlos { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px; }
        .btn-novo { display: inline-block; background: #009b3a; color: white; padding: 10px 18px; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 14px; }
        .btn-novo:hover { background: #007a2e; }
        .caixa-pesquisa { flex: 1; min-width: 200px; padding: 10px 14px; border: 1px solid #ccc; border-radius: 6px; font-size: 15px; }

        /* Menu de Abas */
        .menu-abas { display: flex; overflow-x: auto; gap: 10px; margin: 15px 0; padding-bottom: 8px; scrollbar-width: none; }
        .menu-abas::-webkit-scrollbar { display: none; }
        .btn-aba { background-color: #f1f1f1; border: none; padding: 8px 18px; border-radius: 20px; cursor: pointer; font-weight: 600; color: #555; white-space: nowrap; transition: all 0.3s ease; }
        .btn-aba:hover { background-color: #e0e0e0; }
        .btn-aba.ativo { background-color: #009b3a; color: white; box-shadow: 0 2px 4px rgba(0,0,0,0.2); }
        
        /* Tabela no Desktop */
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; vertical-align: middle; }
        th { background-color: #f8f9fa; font-weight: bold; color: #555; text-transform: uppercase; font-size: 12px; }
        td img { width: 55px; height: 55px; object-fit: contain; border-radius: 4px; display: block; }
        
        /* Botões de Ação no Desktop */
        .acoes { display: flex; gap: 10px; flex-wrap: wrap; }
        .btn-editar { background: #f39c12; color: white; padding: 8px 14px; border-radius: 6px; font-size: 14px; border: none; cursor: pointer; font-weight: bold; }
        .btn-excluir { background: #e74c3c; color: white; padding: 8px 14px; text-decoration: none; border-radius: 6px; font-size: 14px; font-weight: bold; display: inline-block; }
        .btn-editar:hover { background: #e67e22; }
        .btn-excluir:hover { background: #c0392b; }

        /* Modal do Admin */
        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.6); z-index: 9999; display: none; justify-content: center; align-items: center; padding: 15px; }
        .modal-content { background-color: #fff; border-radius: 10px; position: relative; box-shadow: 0 4px 15px rgba(0,0,0,0.2); width: 100%; max-width: 520px; max-height: 90vh; overflow-y: auto; }
        .admin-modal { padding: 25px; text-align: left; }
        .admin-modal label { display: block; margin-top: 12px; font-weight: 600; font-size: 13px; color: #444; }
        .admin-modal input, .admin-modal select { width: 100%; padding: 9px; margin-top: 4px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; font-size: 14px; }
        .img-preview-box { width: 60px; height: 60px; object-fit: contain; border: 1px solid #ddd; border-radius: 6px; background: #fafafa; }
        .btn-salvar { margin-top: 20px; width: 100%; background-color: #009b3a; color: white; border: none; padding: 12px; border-radius: 6px; cursor: pointer; font-weight: bold; font-size: 16px; transition: background 0.3s; }
        .btn-salvar:hover { background-color: #007a2e; }
        .fechar-modal { position: absolute; top: 10px; right: 15px; font-size: 24px; font-weight: bold; color: #aaa; cursor: pointer; }
        .fechar-modal:hover { color: #000; }

        /* VISUAL MÓVEL */
        @media (max-width: 768px) {
/* VISUAL MÓVEL PADRONIZADO */
        @media (max-width: 768px) {
            body { flex-direction: column; height: auto; display: flex; padding: 0; }
            
         /* Menu Lateral (Sidebar) Padrão Unificado */
.sidebar { 
    width: 250px; 
    background-color: #009b3a; 
    color: white; 
    display: flex; 
    flex-direction: column; 
    position: fixed; 
    height: 100vh; 
    top: 0; 
    left: 0; 
    z-index: 100; 
}
            .sidebar h2 { text-align: center; padding: 25px 0; margin: 0; font-size: 24px; letter-spacing: 1px; }
            .menu-item { padding: 15px 20px; color: white; text-decoration: none; display: block; font-weight: 600; transition: 0.3s; }
            .menu-item:hover { background-color: #007a2e; }
            .menu-item.active { background-color: #007a2e; border-left: 5px solid #f1c40f; }

            /* Bloco Inferior na sequência */
            .sidebar-bottom .menu-item { background-color: #007a2e; border-top: none; }
            .sidebar-bottom .menu-logout { background-color: #e74c3c; text-align: left; }
            .sidebar-bottom .menu-logout:hover { background-color: #c0392b; }
            /* Botões do Menu no Topo (Lado a Lado) */
            .menu-item { flex: 1; text-align: center; padding: 10px 2px; font-size: 11px; border-left: none !important; border-bottom: 3px solid transparent; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
            .menu-item.active { border-bottom: 3px solid #f1c40f; background-color: #007a2e; }
            
            /* Botões Loja e Sair divididos 50/50 na base do menu verde */
            .sidebar-bottom .menu-item { flex: 1; border-top: none; font-size: 13px; padding: 12px; font-weight: bold; }
            .sidebar-bottom .menu-logout { background-color: #e74c3c; }
            
            /* Ajuste de margens do conteúdo (Garante que o painel Desktop do index.php não empurre o conteúdo no Mobile) */
            .main-content, .content { padding: 10px; margin-left: 0; width: 100%; box-sizing: border-box; }
            .conteudo { padding: 10px; background: transparent; box-shadow: none; margin-top: 10px; }

            /* --- Mantenha as regras das TABELAS MOBILE (table, tr, td) que já existiam aqui abaixo --- */
            .barra-controlos { flex-direction: column; align-items: stretch; gap: 10px; }
            .caixa-pesquisa { width: 100%; font-size: 14px; }

            table thead { display: none; }
            table, tbody, tr, td { display: block; width: 100%; box-sizing: border-box; }

            tr { background-color: #ffffff; margin-bottom: 16px; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06); padding: 16px; }
            td { display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: 1px solid #f1f5f9; }
            td:last-child { border-bottom: none; padding-bottom: 0; margin-top: 10px; }
            td::before { content: attr(data-label); font-weight: 700; color: #718096; text-transform: uppercase; font-size: 11px; letter-spacing: 0.5px; }
            td img { width: 65px; height: 65px; object-fit: contain; }
            .nome-produto { font-size: 15px; color: #1a202c; }
            .acoes { width: 100%; justify-content: stretch; }
            .btn-editar, .btn-excluir { flex: 1; text-align: center; padding: 12px; font-size: 14px; }
        }
    </style>
</head>
<body>

   <!-- Menu Lateral / Cabeçalho Mobile -->
    <!-- Menu Lateral / Cabeçalho Mobile -->
    <div class="sidebar">
    <h2>Painel Admin</h2>
    <a href="index.php" class="menu-item">🛒 Pedidos</a>
    <a href="clientes.php" class="menu-item">👥 Clientes</a>
    <a href="editor_estoque.php" class="menu-item active">📦 Gestão</a>
    <a href="estoque.php" class="menu-item">⚡ Contagem</a>
    
    <div class="sidebar-bottom">
        <a href="../index.html" target="_blank" class="menu-item">Ir para a Loja ↗</a>
        <a href="login.php?sair=true" class="menu-item menu-logout">Sair / Logout</a>
    </div>
</div>

    <!-- Área de Conteúdo Principal -->
    <div class="main-content">
        <div class="header-top">
            <h2>Planeta Pet - Estoque Base</h2>
            <div style="font-size: 14px; color: #666; text-align: right;">
                Olá, <strong><?= htmlspecialchars($_SESSION['admin_nome'] ?? 'Admin'); ?>!</strong>
            </div>
        </div>

        <div class="conteudo">
            <div class="barra-controlos">
                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <a href="form_produto.php" class="btn-novo">+ Novo Produto</a>
                    <a href="estoque.php" class="btn-novo" style="background-color: #3498db;">📦 Acesso Rápido Contagem</a>
                </div>
                <input type="text" id="busca" class="caixa-pesquisa" placeholder="🔍 Pesquisar pelo nome do produto...">
            </div>

            <!-- Menu de Abas para Filtragem -->
            <div class="menu-abas" id="menu-abas">
                <button class="btn-aba ativo" onclick="filtrarTabelaAdmin('Todos os Produtos', this)">Todos os Produtos</button>
                <button class="btn-aba" onclick="filtrarTabelaAdmin('Rações', this)">Rações</button>
                <button class="btn-aba" onclick="filtrarTabelaAdmin('Petiscos', this)">Petiscos</button>
                <button class="btn-aba" onclick="filtrarTabelaAdmin('Produtos para Aves', this)">Produtos para Aves</button>
                <button class="btn-aba" onclick="filtrarTabelaAdmin('Medicamentos Pets', this)">Medicamentos Pets</button>
                <button class="btn-aba" onclick="filtrarTabelaAdmin('Acessórios para Pets', this)">Acessórios para Pets</button>
                <button class="btn-aba" onclick="filtrarTabelaAdmin('Higiene', this)">Higiene</button>
                <button class="btn-aba" onclick="filtrarTabelaAdmin('Produtos para Humanos', this)">Produtos para Humanos</button>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Imagem</th>
                        <th>Nome do Produto</th>
                        <th>Categoria</th>
                        <th>Preço</th>
                        <th>Estoque</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody id="corpo-tabela">
                    <?php foreach ($produtos as $p):$isHighlight = (!empty($p['highlight']) &&$p['highlight'] !== 'false' && $p['highlight'] !== 0 &&$p['highlight'] !== '0') ? 1 : 0;
                    ?>
                    <tr>
                        <td data-label="IMAGEM">
                            <?php if (!empty($p['img'])): ?>
                                <img src="../img/<?= htmlspecialchars($p['img']) ?>" alt="<?= htmlspecialchars($p['name']) ?>">
                            <?php else: ?>
                                <span style="color: #999; font-size: 12px;">Sem imagem</span>
                            <?php endif; ?>
                        </td>
                        <td data-label="PRODUTO" class="nome-produto">
                            <strong><?= htmlspecialchars($p['name']) ?></strong>
                            <?php if ($isHighlight): ?>
                                <br><span style="color: #d35400; font-size: 12px; font-weight: bold;">⭐ Em Promoção</span>
                            <?php endif; ?>
                        </td>
                        <td data-label="CATEGORIA">
                            <?= htmlspecialchars($p['category']) ?> <br>
                            <small style="color:#777;"><?= htmlspecialchars($p['aba'] ?? '') ?></small>
                        </td>
                        <td data-label="PREÇO">
                            R$<?= number_format($p['price'] ?? 0, 2, ',', '.') ?>
                        </td>
                        <td data-label="ESTOQUE">
                            <?= htmlspecialchars($p['estoque'] ?? 0) ?> <?= htmlspecialchars($p['unidade_venda'] ?? '') ?>
                        </td>
                        <td data-label="AÇÕES" class="acoes">  
                            <button class="btn-editar" 
                                onclick="abrirModalEdicao(
                                    <?= (int)$p['id']; ?>, 
                                    '<?= addslashes($p['name']); ?>', 
                                    '<?= addslashes($p['category']); ?>', 
                                    '<?= addslashes($p['aba'] ?? ''); ?>', 
                                    <?= empty($p['price']) ? '0' :$p['price']; ?>, 
                                    <?= empty($p['estoque']) ? '0' :$p['estoque']; ?>, 
                                    '<?= addslashes($p['unidade_venda'] ?? 'unidade'); ?>', 
                                    '<?= addslashes($p['img'] ?? ''); ?>',
                                    <?= $isHighlight; ?>
                                )">
                                Editar
                            </button>
                            <a href="excluir_produto.php?id=<?= $p['id'] ?>" class="btn-excluir" onclick="return confirm('Tem certeza que deseja excluir este produto permanentemente?');">Excluir</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<!-- Modal de Edição Completa -->
<div id="modal-edicao" class="modal-overlay" onclick="fecharModalEdicao()">
    <div class="modal-content admin-modal" onclick="event.stopPropagation()">
        <span class="fechar-modal" onclick="fecharModalEdicao()">&times;</span>
        <h3 style="margin-bottom: 15px; color: #009b3a; margin-top: 0;">Editar Produto</h3>
        
        <form id="form-edicao-rapida" action="salvar_produto.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id" id="edit-id">

            <label for="edit-name">Nome do Produto:</label>
            <input type="text" name="name" id="edit-name" required>

            <div style="display: flex; gap: 10px;">
                <div style="flex: 1;">
                    <label for="edit-aba">Aba do Site:</label>
                    <select name="aba" id="edit-aba" onchange="atualizarCategoriasPorAba()" required>
                        <option value="Rações">Rações</option>
                        <option value="Petiscos">Petiscos</option>
                        <option value="Produtos para Aves">Produtos para Aves</option>
                        <option value="Medicamentos Pets">Medicamentos Pets</option>
                        <option value="Acessórios para Pets">Acessórios para Pets</option>
                        <option value="Higiene">Higiene</option>
                        <option value="Produtos para Humanos">Produtos para Humanos</option>
                    </select>
                </div>
                <div style="flex: 1;">
                    <label for="edit-category">Categoria:</label>
                    <select name="category" id="edit-category" required>
                        <option value="" disabled selected>Selecione uma categoria...</option>
                    </select>
                </div>
            </div>

            <div style="display: flex; gap: 10px;">
                <div style="flex: 1;">
                    <label for="edit-price">Preço (R$):</label>
                    <input type="number" step="0.01" name="price" id="edit-price" required>
                </div>
                <div style="flex: 1;">
                    <label for="edit-estoque">Estoque:</label>
                    <input type="number" name="estoque" id="edit-estoque" required>
                </div>
                <div style="flex: 1;">
                    <label for="edit-unidade">Unidade:</label>
                    <input type="text" name="unidade_venda" id="edit-unidade" placeholder="unidade, kg, etc.">
                </div>
            </div>

            <!-- Campo adicionado para controlar Promoções / Destaques -->
            <label for="edit-highlight">Produto em Promoção (Carrossel de Destaques):</label>
            <select name="highlight" id="edit-highlight">
                <option value="0">⚪ Não (Produto Normal)</option>
                <option value="1">⭐ Sim (Exibir em Promoção)</option>
            </select>

            <label for="edit-img">Alterar Imagem do Produto:</label>
            <div style="display: flex; align-items: center; gap: 12px; margin-top: 5px;">
                <img id="edit-img-preview" src="" class="img-preview-box" alt="Preview">
                <input type="file" name="img" id="edit-img" accept="image/*" style="font-size: 12px;">
            </div>

            <button type="submit" class="btn-salvar">Salvar Alterações</button>
        </form>
    </div>
</div>

<script>
// A nossa constante oficial (garante que apenas categorias corretas sejam exibidas)
const categoriasPorAba = {
    "Rações": ["Xerife", "Foster", "Destak", "Gran Plus", "Quatree", "Quali day", "Billy Dog & Cat", "Nature", "Alcanis", "Ammy dog", "Pitty", "Vittamax", "Quartz", "Faisca", "Snow", "Garf", "Whiskas", "Receita especial", "Evolute", "Bone"],
    "Petiscos": ["Sachês", "Petiscos"],
    "Produtos para Aves": ["Sementes", "Ração para aves", "Acessórios para aves"],
    "Medicamentos Pets": ["Suplementos", "Medicamentos", "Inseticidas"],
    "Acessórios para Pets": ["Acessórios", "Casas e camas", "Comedor", "Brinquedos", "Coleiras e guias", "Enforcador de metal"],
    "Higiene": ["Shampoos", "Anti-xixi/coco", "Produtos de limpeza", "Perfumes"],
    "Produtos para Humanos": ["Para donos", "Doces", "Temperos"]
};

function atualizarCategoriasPorAba(categoriaSelecionada = null) {
    const abaSelecionada = document.getElementById('edit-aba').value;
    const selectCategoria = document.getElementById('edit-category');
    selectCategoria.innerHTML = '<option value="" disabled>Selecione uma categoria...</option>';

    if (categoriasPorAba[abaSelecionada]) {
        categoriasPorAba[abaSelecionada].forEach(catName => {
            const option = document.createElement('option');
            option.value = catName;
            option.textContent = catName;
            selectCategoria.appendChild(option);
        });
    }

    if (categoriaSelecionada && categoriasPorAba[abaSelecionada] && categoriasPorAba[abaSelecionada].includes(categoriaSelecionada)) {
        selectCategoria.value = categoriaSelecionada;
    } else if (selectCategoria.options.length > 1) {
        selectCategoria.selectedIndex = 1;
    }
}

function filtrarTabelaAdmin(abaSelecionada, botaoClicado) {
    if (botaoClicado) {
        document.querySelectorAll('.btn-aba').forEach(btn => btn.classList.remove('ativo'));
        botaoClicado.classList.add('ativo');
    } else {
        const abaAtiva = document.querySelector('.btn-aba.ativo');
        abaSelecionada = abaAtiva ? abaAtiva.innerText : 'Todos os Produtos';
    }

    const barraPesquisa = document.getElementById('busca');
    const textoPesquisa = barraPesquisa ? barraPesquisa.value.toLowerCase() : '';

    const linhas = document.querySelectorAll('#corpo-tabela tr');
    
    linhas.forEach(linha => {
        const celulaCategoria = linha.querySelector('[data-label="CATEGORIA"]');
        const celulaNome = linha.querySelector('.nome-produto');

        const textoCategoriaCompleto = celulaCategoria ? celulaCategoria.innerText.toLowerCase() : '';
        const nomeProduto = celulaNome ? celulaNome.innerText.toLowerCase() : '';

        const bateComAba = (abaSelecionada === 'Todos os Produtos') || textoCategoriaCompleto.includes(abaSelecionada.toLowerCase());
        const bateComPesquisa = nomeProduto.includes(textoPesquisa);

        if (bateComAba && bateComPesquisa) {
            linha.style.display = '';
        } else {
            linha.style.display = 'none';
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const barraPesquisa = document.getElementById('busca');
    if (barraPesquisa) {
        barraPesquisa.addEventListener('input', () => {
            filtrarTabelaAdmin(null, null); 
        });
    }
});

function abrirModalEdicao(id, name, category, aba, price, estoque, unidade, img, highlight) {
    document.getElementById('edit-id').value = id;
    document.getElementById('edit-name').value = name;
    
    if (!categoriasPorAba[aba]) { aba = "Rações"; }
    
    document.getElementById('edit-aba').value = aba;
    atualizarCategoriasPorAba(category);

    document.getElementById('edit-price').value = price;
    document.getElementById('edit-estoque').value = estoque;
    document.getElementById('edit-unidade').value = unidade;
    document.getElementById('edit-highlight').value = highlight ? "1" : "0";

    const imgPreview = document.getElementById('edit-img-preview');
    if (img && img.trim() !== '') {
        imgPreview.src = '../img/' + img;
    } else {
        imgPreview.src = '../img/Logo.png';
    }

    document.getElementById('modal-edicao').style.display = 'flex';
}

function fecharModalEdicao() {
    document.getElementById('modal-edicao').style.display = 'none';
}
</script>

</body>
</html>