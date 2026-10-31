<?php
session_start();

if (isset($_GET['sair'])) {
    session_unset();
    session_destroy();
    header("Location: ../index.html");
    exit;
}

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once 'conexao.php';

// Busca todos os produtos com LEFT JOIN em detalhes_produtos para carregar todas as colunas
$sqlProdutos = "SELECT p.*, 
                       dp.peso_quantidade, 
                       dp.sabor, 
                       dp.indicacoes, 
                       dp.caracteristicas 
                FROM produtos p 
                LEFT JOIN detalhes_produtos dp ON p.id = dp.produto_id 
                ORDER BY p.name ASC";
$stmt = $pdo->query($sqlProdutos);
$produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// BUSCA DINÂMICA: Lista de Abas únicas
$stmtAbas = $pdo->query("SELECT DISTINCT aba FROM produtos WHERE aba IS NOT NULL AND aba != '' ORDER BY aba ASC");
$abasCadastradas = $stmtAbas->fetchAll(PDO::FETCH_COLUMN);

// BUSCA DINÂMICA: Mapeamento de Categorias por Aba
$stmtMapa = $pdo->query("SELECT DISTINCT aba, category FROM produtos WHERE aba IS NOT NULL AND aba != '' AND category IS NOT NULL AND category != '' ORDER BY category ASC");
$mapaAbaCat = [];
while ($row = $stmtMapa->fetch(PDO::FETCH_ASSOC)) {
    $mapaAbaCat[$row['aba']][] = $row['category'];
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="../img/Logo.png" type="image/png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Painel Administrativo - Planeta Pet</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { margin: 0; display: flex; height: 100vh; background-color: #f4f6f9; color: #333; }
        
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
    
        .sidebar-bottom .menu-item { background-color: #007a2e; border-top: none; }
        .sidebar-bottom .menu-logout { background-color: #e74c3c; text-align: left; }
        .sidebar-bottom .menu-logout:hover { background-color: #c0392b; }

        .main-content { flex: 1; margin-left: 250px; padding: 30px; overflow-y: auto; box-sizing: border-box; }
        .header-top { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #eaeaea; padding-bottom: 15px; margin-bottom: 25px; flex-wrap: wrap; gap: 10px; }
        .header-top h2 { margin: 0; color: #444; font-size: 22px; }
        
        .conteudo { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        .barra-controlos { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px; }
        .btn-novo { display: inline-block; background: #009b3a; color: white; padding: 10px 18px; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 14px; cursor: pointer; border: none; }
        .btn-novo:hover { background: #007a2e; }
        .btn-categoria { background: #8e44ad; }
        .btn-categoria:hover { background: #71368a; }
        .caixa-pesquisa { flex: 1; min-width: 200px; padding: 10px 14px; border: 1px solid #ccc; border-radius: 6px; font-size: 15px; }

        .menu-abas {
            display: flex;
            overflow-x: auto;
            gap: 10px;
            margin: 15px 0;
            padding: 10px 5px;
            cursor: grab;
            user-select: none;
            -webkit-overflow-scrolling: touch;
        }
        .menu-abas::-webkit-scrollbar { height: 6px; }
        .menu-abas::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 10px; }
        .menu-abas::-webkit-scrollbar-thumb { background: #cccccc; border-radius: 10px; }
        .menu-abas::-webkit-scrollbar-thumb:hover { background: #009b3a; }
        .menu-abas:active { cursor: grabbing; }

        .btn-aba { background-color: #f1f1f1; border: none; padding: 8px 18px; border-radius: 20px; cursor: pointer; font-weight: 600; color: #555; white-space: nowrap; transition: all 0.3s ease; }
        .btn-aba:hover { background-color: #e0e0e0; }
        .btn-aba.ativo { background-color: #009b3a; color: white; box-shadow: 0 2px 4px rgba(0,0,0,0.2); }
        
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; vertical-align: middle; }
        th { background-color: #f8f9fa; font-weight: bold; color: #555; text-transform: uppercase; font-size: 12px; }
        td img { width: 55px; height: 55px; object-fit: contain; border-radius: 4px; display: block; }
        
        .acoes { display: flex; gap: 10px; flex-wrap: wrap; }
        .btn-editar { background: #f39c12; color: white; padding: 8px 14px; border-radius: 6px; font-size: 14px; border: none; cursor: pointer; font-weight: bold; }
        .btn-excluir { background: #e74c3c; color: white; padding: 8px 14px; text-decoration: none; border-radius: 6px; font-size: 14px; font-weight: bold; display: inline-block; }

        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.6); z-index: 9999; display: none; justify-content: center; align-items: center; padding: 15px; }
        .modal-content { background-color: #fff; border-radius: 10px; position: relative; box-shadow: 0 4px 15px rgba(0,0,0,0.2); width: 100%; max-width: 580px; max-height: 90vh; overflow-y: auto; }
        .admin-modal { padding: 25px; text-align: left; }
        .admin-modal label { display: block; margin-top: 12px; font-weight: 600; font-size: 13px; color: #444; }
        .admin-modal input, .admin-modal select, .admin-modal textarea { width: 100%; padding: 9px; margin-top: 4px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; font-size: 14px; }
        .admin-modal textarea { resize: vertical; height: 60px; }
        .img-preview-box { width: 60px; height: 60px; object-fit: contain; border: 1px solid #ddd; border-radius: 6px; background: #fafafa; }
        .btn-salvar { margin-top: 20px; width: 100%; background-color: #009b3a; color: white; border: none; padding: 12px; border-radius: 6px; cursor: pointer; font-weight: bold; font-size: 16px; }
        .fechar-modal { position: absolute; top: 10px; right: 15px; font-size: 24px; font-weight: bold; color: #aaa; cursor: pointer; }
        
        .secao-titulo-modal { margin-top: 18px; font-size: 14px; font-weight: bold; color: #009b3a; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px; }

        @media (max-width: 768px) {
            body { flex-direction: column; height: auto; display: flex; padding: 0; }
            .sidebar { position: relative; width: 100%; height: auto; flex-direction: row; flex-wrap: wrap; justify-content: center; padding-top: 15px; z-index: 100; display: flex; }
            .sidebar h2 { width: 100%; padding: 5px 0 15px 0; margin: 0; font-size: 20px; text-align: center; }
            .sidebar > a.menu-item { flex: 1; min-width: 25%; text-align: center; padding: 12px 2px; font-size: 11px; border-left: none !important; border-bottom: 3px solid transparent; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: block; box-sizing: border-box; }
            .sidebar > a.menu-item.active { border-bottom: 3px solid #f1c40f; background-color: #007a2e; }
            .sidebar-bottom { width: 100%; display: flex; flex-direction: row; margin-top: 0; }
            .sidebar-bottom .menu-item { flex: 1; font-size: 13px; padding: 12px; font-weight: bold; text-align: center; border-top: none; border-bottom: none; display: block; }
            .main-content { margin-left: 0; padding: 15px; width: 100%; box-sizing: border-box; }
            table thead { display: none; }
            table, tbody, tr, td { display: block; width: 100%; box-sizing: border-box; }
            tr { background-color: #ffffff; margin-bottom: 16px; border-radius: 12px; border: 1px solid #e2e8f0; padding: 16px; }
            td { display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: 1px solid #f1f5f9; }
            td::before { content: attr(data-label); font-weight: 700; color: #718096; text-transform: uppercase; font-size: 11px; }
        }
    </style>
</head>
<body>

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
                    <button type="button" class="btn-novo btn-categoria" onclick="abrirModalNovaCategoria()">📁 + Nova Aba / Categoria</button>
                    <a href="estoque.php" class="btn-novo" style="background-color: #3498db;">📦 Acesso Rápido Contagem</a>
                </div>
                <input type="text" id="busca" class="caixa-pesquisa" placeholder="🔍 Pesquisar pelo nome do produto...">
            </div>

            <div class="menu-abas" id="menu-abas">
                <button class="btn-aba ativo" onclick="filtrarTabelaAdmin('Todos os Produtos', this)">Todos os Produtos</button>
                <?php foreach ($abasCadastradas as $abaNome): ?>
                    <button class="btn-aba" onclick="filtrarTabelaAdmin('<?= htmlspecialchars($abaNome) ?>', this)"><?= htmlspecialchars($abaNome) ?></button>
                <?php endforeach; ?>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Imagem</th>
                        <th>Nome do Produto</th>
                        <th>Categoria / Detalhes</th>
                        <th>Preço</th>
                        <th>Estoque</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody id="corpo-tabela">
                    <?php foreach ($produtos as $p):
                        $isHighlight = (!empty($p['highlight']) && $p['highlight'] !== 'false' && $p['highlight'] !== 0 && $p['highlight'] !== '0') ? 1 : 0;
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
                            <?php if (!empty($p['sabor'])): ?>
                                <br><small style="color:#009b3a;">🍖 Sabor: <?= htmlspecialchars($p['sabor']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td data-label="PREÇO">
                            R$ <?= number_format($p['price'] ?? 0, 2, ',', '.') ?>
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
                                    <?= empty($p['price']) ? '0' : $p['price']; ?>, 
                                    <?= empty($p['estoque']) ? '0' : $p['estoque']; ?>, 
                                    '<?= addslashes($p['unidade_venda'] ?? 'unidade'); ?>', 
                                    '<?= addslashes($p['img'] ?? ''); ?>',
                                    <?= $isHighlight; ?>,
                                    '<?= addslashes($p['peso_quantidade'] ?? ''); ?>',
                                    '<?= addslashes($p['sabor'] ?? ''); ?>',
                                    '<?= addslashes($p['indicacoes'] ?? ''); ?>',
                                    '<?= addslashes($p['caracteristicas'] ?? ''); ?>'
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

<!-- MODAL PARA ADICIONAR NOVA ABA / CATEGORIA -->
<div id="modal-nova-categoria" class="modal-overlay" onclick="fecharModalNovaCategoria()">
    <div class="modal-content admin-modal" onclick="event.stopPropagation()">
        <span class="fechar-modal" onclick="fecharModalNovaCategoria()">&times;</span>
        <h3 style="margin-bottom: 15px; color: #8e44ad; margin-top: 0;">📁 Cadastrar Nova Aba e Categoria</h3>
        
        <form id="form-nova-categoria" onsubmit="salvarNovaAbaCategoria(event)">
            <label for="nova-aba">Aba (Existente ou Nova):</label>
            <input type="text" id="nova-aba" list="lista-abas-existentes" placeholder="Ex: Acessórios para Pets ou Cães" required>
            <datalist id="lista-abas-existentes">
                <?php foreach ($abasCadastradas as $abaItem): ?>
                    <option value="<?= htmlspecialchars($abaItem) ?>">
                <?php endforeach; ?>
            </datalist>

            <label for="nova-categoria">Nome da Categoria (dentro da Aba selecionada):</label>
            <input type="text" id="nova-categoria" placeholder="Ex: Arranhadores, Brinquedos, Premier..." required>

            <button type="submit" class="btn-salvar" style="background-color: #8e44ad;">💾 Salvar Nova Categoria</button>
        </form>
    </div>
</div>

<!-- Modal de Edição de Produtos (COM CAMPOS DA TABELA DETALHES_PRODUTOS) -->
<div id="modal-edicao" class="modal-overlay" onclick="fecharModalEdicao()">
    <div class="modal-content admin-modal" onclick="event.stopPropagation()">
        <span class="fechar-modal" onclick="fecharModalEdicao()">&times;</span>
        <h3 style="margin-bottom: 10px; color: #009b3a; margin-top: 0;">Editar Produto</h3>
        
        <form id="form-edicao-rapida" action="salvar_produto.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id" id="edit-id">

            <div class="secao-titulo-modal">📦 Dados Principais (Tabela Produtos)</div>

            <label for="edit-name">Nome do Produto:</label>
            <input type="text" name="name" id="edit-name" required>

            <div style="display: flex; gap: 10px;">
                <div style="flex: 1;">
                    <label for="edit-aba">Aba do Site:</label>
                    <select name="aba" id="edit-aba" onchange="atualizarCategoriasPorAba()" required>
                        <?php foreach ($abasCadastradas as $abaItem): ?>
                            <option value="<?= htmlspecialchars($abaItem) ?>"><?= htmlspecialchars($abaItem) ?></option>
                        <?php endforeach; ?>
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

            <label for="edit-highlight">Produto em Promoção (Carrossel de Destaques):</label>
            <select name="highlight" id="edit-highlight">
                <option value="0">⚪ Não (Produto Normal)</option>
                <option value="1">⭐ Sim (Exibir em Promoção)</option>
            </select>

            <div class="secao-titulo-modal">📋 Especificações Técnicas (Tabela Detalhes Produtos)</div>

            <div style="display: flex; gap: 10px;">
                <div style="flex: 1;">
                    <label for="edit-peso-quantidade">Peso / Quantidade:</label>
                    <input type="text" name="peso_quantidade" id="edit-peso-quantidade" placeholder="Ex: 25kg, 500ml, 1un">
                </div>
                <div style="flex: 1;">
                    <label for="edit-sabor">Sabor:</label>
                    <input type="text" name="sabor" id="edit-sabor" placeholder="Ex: Carne, Frango, Inodoro">
                </div>
            </div>

            <label for="edit-indicacoes">Indicações:</label>
            <input type="text" name="indicacoes" id="edit-indicacoes" placeholder="Ex: Filhotes, Raças pequenas, Gatos castrados">

            <label for="edit-caracteristicas">Características Adicionais / Descrição:</label>
            <textarea name="caracteristicas" id="edit-caracteristicas" placeholder="Especificações completas do produto..."></textarea>

            <div class="secao-titulo-modal">🖼️ Imagem</div>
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
const categoriasPorAba = <?= json_encode($mapaAbaCat, JSON_UNESCAPED_UNICODE); ?>;

function abrirModalNovaCategoria() {
    document.getElementById('modal-nova-categoria').style.display = 'flex';
}

function fecharModalNovaCategoria() {
    document.getElementById('modal-nova-categoria').style.display = 'none';
}

function salvarNovaAbaCategoria(event) {
    event.preventDefault();
    const aba = document.getElementById('nova-aba').value.trim();
    const categoria = document.getElementById('nova-categoria').value.trim();

    fetch('salvar_categoria.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ aba, categoria })
    })
    .then(res => res.json())
    .then(data => {
        if (data.sucesso) {
            alert('Aba e Categoria criadas com sucesso!');
            location.reload();
        } else {
            alert('Erro: ' + data.erro);
        }
    })
    .catch(() => alert('Erro de conexão com o servidor.'));
}

function atualizarCategoriasPorAba(categoriaSelecionada = null) {
    const abaSelecionada = document.getElementById('edit-aba').value;
    const selectCategoria = document.getElementById('edit-category');
    selectCategoria.innerHTML = '<option value="" disabled>Selecione uma categoria...</option>';

    if (categoriasPorAba[abaSelecionada] && categoriasPorAba[abaSelecionada].length > 0) {
        categoriasPorAba[abaSelecionada].forEach(catName => {
            const option = document.createElement('option');
            option.value = catName;
            option.textContent = catName;
            selectCategoria.appendChild(option);
        });
    }

    if (categoriaSelecionada) {
        if (categoriasPorAba[abaSelecionada] && categoriasPorAba[abaSelecionada].includes(categoriaSelecionada)) {
            selectCategoria.value = categoriaSelecionada;
        } else {
            const optCustom = document.createElement('option');
            optCustom.value = categoriaSelecionada;
            optCustom.textContent = categoriaSelecionada;
            optCustom.selected = true;
            selectCategoria.appendChild(optCustom);
        }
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

    const abasContainer = document.getElementById('menu-abas');
    if (abasContainer) {
        let isDown = false;
        let startX;
        let scrollLeft;

        abasContainer.addEventListener('wheel', (e) => {
            if (e.deltaY !== 0) {
                e.preventDefault();
                abasContainer.scrollLeft += e.deltaY;
            }
        });

        abasContainer.addEventListener('mousedown', (e) => {
            isDown = true;
            startX = e.pageX - abasContainer.offsetLeft;
            scrollLeft = abasContainer.scrollLeft;
        });

        abasContainer.addEventListener('mouseleave', () => { isDown = false; });
        abasContainer.addEventListener('mouseup', () => { isDown = false; });

        abasContainer.addEventListener('mousemove', (e) => {
            if (!isDown) return;
            e.preventDefault();
            const x = e.pageX - abasContainer.offsetLeft;
            const walk = (x - startX) * 2;
            abasContainer.scrollLeft = scrollLeft - walk;
        });
    }
});

function abrirModalEdicao(id, name, category, aba, price, estoque, unidade, img, highlight, peso_quantidade, sabor, indicacoes, caracteristicas) {
    document.getElementById('edit-id').value = id;
    document.getElementById('edit-name').value = name;
    
    const selectAba = document.getElementById('edit-aba');
    if (selectAba) {
        selectAba.value = aba;
    }
    atualizarCategoriasPorAba(category);

    document.getElementById('edit-price').value = price;
    document.getElementById('edit-estoque').value = estoque;
    document.getElementById('edit-unidade').value = unidade;
    document.getElementById('edit-highlight').value = highlight ? "1" : "0";

    // Preenchendo os atributos da tabela detalhes_produtos
    document.getElementById('edit-peso-quantidade').value = peso_quantidade || '';
    document.getElementById('edit-sabor').value = sabor || '';
    document.getElementById('edit-indicacoes').value = indicacoes || '';
    document.getElementById('edit-caracteristicas').value = caracteristicas || '';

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