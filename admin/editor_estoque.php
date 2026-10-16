<?php
session_start();
require_once 'conexao.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php"); // ← Altere apenas esta linha de login.php para index.php
    exit;
}

// Ordem alfabética pelo nome do produto
$stmt = $pdo->query("SELECT * FROM produtos ORDER BY name ASC");
$produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Painel Administrativo - Planeta Pet</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, sans-serif; margin: 0; padding: 15px; background: #f4f6f9; color: #333; }
        
        /* Cabeçalho */
        .header { display: flex; justify-content: space-between; align-items: center; background: #2e8b57; color: white; padding: 15px 20px; border-radius: 8px; flex-wrap: wrap; gap: 10px; }
        .header h1 { margin: 0; font-size: 20px; }
        .header-links a { color: white; text-decoration: none; font-weight: bold; background: #c0392b; padding: 8px 15px; border-radius: 6px; font-size: 14px; }
        
        .conteudo { margin-top: 15px; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        .barra-controlos { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px; }
        .btn-novo { display: inline-block; background: #2e8b57; color: white; padding: 10px 18px; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 14px; }
        .btn-novo:hover { background: #1e521e; }
        .caixa-pesquisa { flex: 1; min-width: 200px; padding: 10px 14px; border: 1px solid #ccc; border-radius: 6px; font-size: 15px; }

        /* Menu de Abas */
        .menu-abas { display: flex; overflow-x: auto; gap: 10px; margin: 15px 0; padding-bottom: 8px; scrollbar-width: none; }
        .menu-abas::-webkit-scrollbar { display: none; }
        .btn-aba { background-color: #f1f1f1; border: none; padding: 8px 18px; border-radius: 20px; cursor: pointer; font-weight: 600; color: #555; white-space: nowrap; transition: all 0.3s ease; }
        .btn-aba:hover { background-color: #e0e0e0; }
        .btn-aba.ativo { background-color: #2e8b57; color: white; box-shadow: 0 2px 4px rgba(0,0,0,0.2); }
        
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
        .btn-salvar { margin-top: 20px; width: 100%; background-color: #2e8b57; color: white; border: none; padding: 12px; border-radius: 6px; cursor: pointer; font-weight: bold; font-size: 16px; transition: background 0.3s; }
        .btn-salvar:hover { background-color: #246b43; }
        .fechar-modal { position: absolute; top: 10px; right: 15px; font-size: 24px; font-weight: bold; color: #aaa; cursor: pointer; }
        .fechar-modal:hover { color: #000; }

        /* VISUAL MÓVEL */
        @media (max-width: 768px) {
            body { padding: 8px; }
            .conteudo { padding: 10px; background: transparent; box-shadow: none; margin-top: 10px; }
            .header { padding: 12px 15px; }
            .header h1 { font-size: 16px; }
            .barra-controlos { flex-direction: column; align-items: stretch; gap: 10px; }
            .caixa-pesquisa { width: 100%; font-size: 14px; }

            table thead { display: none; }
            table, tbody, tr, td { display: block; width: 100%; box-sizing: border-box; }

            tr {
                background-color: #ffffff;
                margin-bottom: 16px;
                border-radius: 12px;
                border: 1px solid #e2e8f0;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
                padding: 16px;
            }

            td {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 10px 0;
                border-bottom: 1px solid #f1f5f9;
            }

            td:last-child {
                border-bottom: none;
                padding-bottom: 0;
                margin-top: 10px;
            }

            td::before {
                content: attr(data-label);
                font-weight: 700;
                color: #718096;
                text-transform: uppercase;
                font-size: 11px;
                letter-spacing: 0.5px;
            }

            td img {
                width: 65px;
                height: 65px;
                object-fit: contain;
            }

            .nome-produto {
                font-size: 15px;
                color: #1a202c;
            }

            .acoes {
                width: 100%;
                justify-content: stretch;
            }

            .btn-editar, .btn-excluir {
                flex: 1;
                text-align: center;
                padding: 12px;
                font-size: 14px;
            }
        }
    </style>
</head>
<body>

<div class="header">
    <h1>Planeta Pet - Painel Central</h1>
    <div class="header-links" style="display: flex; gap: 10px; align-items: center;">
        <a href="index.php" style="background: #3498db; padding: 8px 15px; border-radius: 6px; color: white; text-decoration: none; font-weight: bold; font-size: 14px;">← Voltar ao Painel</a>
        <span>Olá, <?= htmlspecialchars($_SESSION['admin_nome'] ?? 'Admin'); ?>! </span>
        <a href="sair.php">Terminar Sessão</a>
    </div>
</div>

<div class="conteudo">
    <div class="barra-controlos">
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="form_produto.php" class="btn-novo">+ Novo Produto</a>
            <a href="estoque.php" class="btn-novo" style="background-color: #3498db;">📦 Contagem de Estoque</a>
        </div>
        <input type="text" id="busca" class="caixa-pesquisa" placeholder="🔍 Pesquisar pelo nome do produto...">
    </div>

    <!-- Menu de Abas para Filtragem (Atualizado) -->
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
            <?php foreach ($produtos as $p): ?>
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
                </td>
                <td data-label="CATEGORIA">
                    <?= htmlspecialchars($p['category']) ?> <br>
                    <small style="color:#777;"><?= htmlspecialchars($p['aba'] ?? '') ?></small>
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
                            '<?= addslashes($p['img'] ?? ''); ?>'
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

<!-- Modal de Edição Completa -->
<div id="modal-edicao" class="modal-overlay" onclick="fecharModalEdicao()">
    <div class="modal-content admin-modal" onclick="event.stopPropagation()">
        <span class="fechar-modal" onclick="fecharModalEdicao()">&times;</span>
        <h3 style="margin-bottom: 15px; color: #2e8b57; margin-top: 0;">Editar Produto</h3>
        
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

// Filtra e preenche o select de Categoria dinamicamente usando a constante
function atualizarCategoriasPorAba(categoriaSelecionada = null) {
    const abaSelecionada = document.getElementById('edit-aba').value;
    const selectCategoria = document.getElementById('edit-category');

    // Limpa o select
    selectCategoria.innerHTML = '<option value="" disabled>Selecione uma categoria...</option>';

    // Se a aba existir na nossa constante, cria as opções
    if (categoriasPorAba[abaSelecionada]) {
        categoriasPorAba[abaSelecionada].forEach(catName => {
            const option = document.createElement('option');
            option.value = catName;
            option.textContent = catName;
            selectCategoria.appendChild(option);
        });
    }

    // Mantém a categoria original selecionada se pertencer a esta aba
    if (categoriaSelecionada && categoriasPorAba[abaSelecionada] && categoriasPorAba[abaSelecionada].includes(categoriaSelecionada)) {
        selectCategoria.value = categoriaSelecionada;
    } else if (selectCategoria.options.length > 1) {
        // Seleciona a primeira opção disponível por segurança
        selectCategoria.selectedIndex = 1;
    }
}

// Filtro da barra de pesquisa e abas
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

        // Note que estamos a cruzar a "aba" e "category" para encontrar a correspondência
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

// Abertura do Modal de Edição
function abrirModalEdicao(id, name, category, aba, price, estoque, unidade, img) {
    document.getElementById('edit-id').value = id;
    document.getElementById('edit-name').value = name;
    
    // Se a aba recebida não constar nas opções (ex: erro de cadastro antigo), força a primeira aba
    if (!categoriasPorAba[aba]) {
        aba = "Rações";
    }
    
    document.getElementById('edit-aba').value = aba;

    // Atualiza as opções do select de Categoria com base na constante
    atualizarCategoriasPorAba(category);

    document.getElementById('edit-price').value = price;
    document.getElementById('edit-estoque').value = estoque;
    document.getElementById('edit-unidade').value = unidade;

    // Atualiza a pré-visualização da imagem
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