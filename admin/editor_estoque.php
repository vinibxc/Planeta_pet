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

// Função para tratar o caminho da imagem e fazer fallback para a nova galeria
function obterCaminhoImagem($imgBanco, $pdo, $produtoId) {
    if (empty($imgBanco)) {
        $stmtFoto = $pdo->prepare("SELECT imagem FROM produto_imagens WHERE produto_id = ? ORDER BY id ASC LIMIT 1");
        $stmtFoto->execute([$produtoId]);
        $fotoGaleria = $stmtFoto->fetch(PDO::FETCH_ASSOC);
        if ($fotoGaleria && !empty($fotoGaleria['imagem'])) {
            $imgBanco = $fotoGaleria['imagem'];
        }
    }

    if (empty($imgBanco)) {
        return '../img/Logo.png';
    }

    $imgBanco = trim($imgBanco);
    if (strpos($imgBanco, '../img/') === 0) {
        return $imgBanco;
    }
    if (strpos($imgBanco, 'img/') === 0) {
        return '../' . $imgBanco;
    }

    return '../img/' . ltrim($imgBanco, '/');
}

// Busca todos os produtos com LEFT JOIN em detalhes_produtos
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

        /* ESTILO DO BOTÃO DE FILTRO DE PROMOÇÃO PEQUENO */
        .btn-filtro-promocao { 
            background-color: #fff3cd; 
            color: #856404; 
            border: 1px solid #ffe8a1; 
            padding: 10px 14px; 
            border-radius: 6px; 
            font-weight: bold; 
            font-size: 16px; 
            cursor: pointer; 
            transition: all 0.3s ease; 
            white-space: nowrap; 
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .btn-filtro-promocao:hover { background-color: #ffe8a1; }
        .btn-filtro-promocao.ativo { 
            background-color: #ffa903; 
            color: #ffffff; 
            border-color: #e09400; 
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15); 
        }

        .menu-abas {
            display: flex;
            overflow-x: auto;
            gap: 10px;
            margin: 10px 0 0 0;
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
        
        /* BOTÕES DAS CATEGORIAS (AZUL) */
        .btn-aba-cat { background-color: #e8f4fd; border: none; padding: 8px 18px; border-radius: 20px; cursor: pointer; font-weight: 600; color: #2980b9; white-space: nowrap; transition: all 0.3s ease; }
        .btn-aba-cat:hover { background-color: #d6eaf8; }
        .btn-aba-cat.ativo { background-color: #2980b9; color: white; box-shadow: 0 2px 4px rgba(0,0,0,0.2); }

        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; vertical-align: middle; }
        th { background-color: #f8f9fa; font-weight: bold; color: #555; text-transform: uppercase; font-size: 12px; }
        td img { width: 55px; height: 55px; object-fit: contain; border-radius: 4px; display: block; }
        
        .acoes { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn-editar { background: #f39c12; color: white; padding: 8px 14px; border-radius: 6px; font-size: 14px; border: none; cursor: pointer; font-weight: bold; }
        .btn-fotos-modal { background: #3498db; color: white; padding: 8px 14px; border-radius: 6px; font-size: 14px; border: none; cursor: pointer; font-weight: bold; }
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

        /* GALERIA DE FOTOS NO MODAL */
        .galeria-modal-grid { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 10px; }
        .thumb-modal-box { position: relative; width: 80px; height: 80px; border: 1px solid #ddd; border-radius: 6px; overflow: hidden; background: #fafafa; }
        .thumb-modal-box img { width: 100%; height: 100%; object-fit: contain; }
        .btn-del-foto-modal { position: absolute; top: 3px; right: 3px; background: #e74c3c; color: white; border: none; border-radius: 50%; width: 22px; height: 22px; font-size: 12px; font-weight: bold; cursor: pointer; display: flex; align-items: center; justify-content: center; }

        /* NOTIFICAÇÃO TOAST */
        #toast-container { position: fixed; top: 25px; right: 25px; z-index: 10000; display: flex; flex-direction: column; gap: 10px; pointer-events: none; }
        .toast-msg { background-color: #009b3a; color: white; padding: 12px 20px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.2); font-size: 14px; font-weight: bold; display: flex; align-items: center; gap: 10px; transform: translateX(150%); transition: transform 0.4s cubic-bezier(0.68, -0.55, 0.27, 1.55); pointer-events: auto; }
        .toast-msg.show { transform: translateX(0); }
        .toast-msg.erro { background-color: #e74c3c; }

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
               <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                    <a href="form_produto.php" class="btn-novo">+ Novo Produto</a>
                    <button type="button" class="btn-novo btn-categoria" onclick="abrirModalNovaCategoria()">📁 + Nova Categoria</button>
                    <button type="button" class="btn-novo" style="background-color: #2980b9;" onclick="abrirModalBannerMarcas()">🖼️ Gerenciar Banner & Marcas</button>
                    <a href="estoque.php" class="btn-novo" style="background-color: #3498db;">📦 Acesso Rápido Contagem</a>
                    <!-- BOTÃO PEQUENO COM ÍCONE DE ESTRELA PARA PROMOÇÕES -->
                    <button type="button" id="btn-filtro-promocao" class="btn-filtro-promocao" onclick="alternarFiltroPromocao()" title="Filtrar Apenas Promoções">⭐</button>
                </div>
                
                <!-- BARRA DE PESQUISA EXPANDIDA -->
                <div style="display: flex; gap: 10px; flex: 1; min-width: 250px; flex-wrap: wrap;">
                    <input autocomplete="off" type="text" id="busca" class="caixa-pesquisa" style="flex: 1; min-width: 200px;" placeholder="🔍 Pesquisar pelo nome do produto...">
                </div>
            </div>

            <!-- MENU DE ABAS (VERDE) -->
            <div class="menu-abas" id="menu-abas">
                <button class="btn-aba ativo" onclick="cliqueAba(this, 'Todos os Produtos')">Todos os Produtos</button>
                <?php foreach ($abasCadastradas as $abaNome): ?>
                    <button class="btn-aba" onclick="cliqueAba(this, '<?= htmlspecialchars($abaNome) ?>')"><?= htmlspecialchars($abaNome) ?></button>
                <?php endforeach; ?>
            </div>

            <!-- MENU DE CATEGORIAS DINÂMICO (AZUL) -->
            <div class="menu-abas" id="menu-categorias" style="margin-bottom: 15px; display: none;">
                <!-- Preenchido via JS -->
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
                        $caminhoImg = obterCaminhoImagem($p['img'] ?? '', $pdo, $p['id']);
                        
                        $precoOriginal = (float)($p['price'] ?? 0);
                        $desconto = (float)($p['desconto'] ?? 0);
                        $precoAtual = ($isHighlight && $desconto > 0) ? ($precoOriginal - $desconto) : $precoOriginal;
                    ?>
                    <tr data-aba="<?= htmlspecialchars($p['aba'] ?? '') ?>" data-categoria="<?= htmlspecialchars($p['category'] ?? '') ?>" data-highlight="<?= $isHighlight; ?>">
                        <td data-label="IMAGEM">
                            <img src="<?= htmlspecialchars($caminhoImg) ?>" alt="<?= htmlspecialchars($p['name']) ?>" onerror="this.src='../img/Logo.png'">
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
                            <?php if ($isHighlight && $desconto > 0): ?>
                                <span style="text-decoration: line-through; color: #888; font-size: 12px;">R$ <?= number_format($precoOriginal, 2, ',', '.') ?></span><br>
                                <span style="color: #e74c3c; font-weight: bold;">R$ <?= number_format($precoAtual, 2, ',', '.') ?></span>
                            <?php else: ?>
                                R$ <?= number_format($precoOriginal, 2, ',', '.') ?>
                            <?php endif; ?>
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
                                    <?= $precoOriginal; ?>, 
                                    <?= $desconto; ?>, 
                                    <?= empty($p['estoque']) ? '0' : $p['estoque']; ?>, 
                                    '<?= addslashes($p['unidade_venda'] ?? 'unidade'); ?>', 
                                    '<?= addslashes($caminhoImg); ?>',
                                    <?= $isHighlight; ?>,
                                    '<?= addslashes($p['peso_quantidade'] ?? ''); ?>',
                                    '<?= addslashes($p['sabor'] ?? ''); ?>',
                                    '<?= addslashes($p['indicacoes'] ?? ''); ?>',
                                    '<?= addslashes($p['caracteristicas'] ?? ''); ?>',
                                    '<?= addslashes($p['ncm'] ?? ''); ?>',
                                    '<?= addslashes($p['cest'] ?? ''); ?>',
                                    <?= (int)($p['origem_mercadoria'] ?? 0); ?>
                                )">
                                Edição Rápida
                            </button>

                            <button class="btn-fotos-modal" onclick="abrirModalFotos(<?= (int)$p['id']; ?>, '<?= addslashes($p['name']); ?>', '<?= addslashes($caminhoImg); ?>')">
                                🖼️ Fotos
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
        <h3 style="margin-bottom: 15px; color: #8e44ad; margin-top: 0;">📁 Cadastrar Nova Categoria</h3>
        
        <form id="form-nova-categoria" onsubmit="salvarNovaAbaCategoria(event)">
            
            <div style="margin-bottom: 15px; padding: 12px; background: #f8f9fa; border-radius: 6px; border: 1px solid #ddd;">
                <label style="display: inline-flex; align-items: center; gap: 5px; margin-top: 0; cursor: pointer;">
                    <input type="radio" name="modo_aba" value="existente" checked onchange="alternarModoAba()" style="width: auto; margin: 0; accent-color: #8e44ad;"> 
                    Adicionar em Aba Existente
                </label>
                <label style="display: inline-flex; align-items: center; gap: 5px; margin-top: 10px; cursor: pointer;">
                    <input type="radio" name="modo_aba" value="nova" onchange="alternarModoAba()" style="width: auto; margin: 0; accent-color: #8e44ad;"> 
                    Criar Nova Aba
                </label>
            </div>

            <div id="bloco-aba-existente">
                <label for="aba-existente-select">Selecione a Aba:</label>
                <select id="aba-existente-select" required>
                    <option value="" disabled selected>Selecione onde a categoria ficará...</option>
                    <?php foreach ($abasCadastradas as $abaItem): ?>
                        <option value="<?= htmlspecialchars($abaItem) ?>"><?= htmlspecialchars($abaItem) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div id="bloco-aba-nova" style="display: none;">
                <label for="nova-aba-input">Nome da Nova Aba:</label>
                <input type="text" id="nova-aba-input" placeholder="Ex: Répteis, Promoções, etc.">
            </div>

            <label for="nova-categoria">Nome da Nova Categoria:</label>
            <input type="text" id="nova-categoria" placeholder="Ex: Arranhadores, Brinquedos..." required>

            <button type="submit" class="btn-salvar" style="background-color: #8e44ad;">💾 Salvar Categoria</button>
        </form>
    </div>
</div>

<!-- MODAL EXCLUSIVO DE GESTÃO DE FOTOS -->
<div id="modal-fotos" class="modal-overlay" onclick="fecharModalFotos()">
    <div class="modal-content admin-modal" onclick="event.stopPropagation()">
        <span class="fechar-modal" onclick="fecharModalFotos()">&times;</span>
        <h3 style="margin-bottom: 5px; color: #3498db; margin-top: 0;">🖼️ Gestão de Imagens</h3>
        <p id="modal-fotos-produto-nome" style="margin-top: 0; font-size: 14px; font-weight: bold; color: #555;"></p>
        
        <form action="salvar_fotos_produto.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id" id="modal-fotos-id">

            <div class="secao-titulo-modal" style="color: #3498db;">⭐ Foto de Capa (Principal)</div>
            <div style="display: flex; align-items: center; gap: 15px; margin-top: 10px;">
                <img id="modal-fotos-capa-preview" src="" style="width: 80px; height: 80px; object-fit: contain; border: 1px solid #ddd; border-radius: 6px; background: #fafafa;" onerror="this.src='../img/Logo.png'">
                <div style="flex: 1;">
                    <label style="margin-top: 0;">Alterar Foto de Capa:</label>
                    <input type="file" name="img_capa" accept="image/*" style="font-size: 13px;">
                </div>
            </div>

            <div class="secao-titulo-modal" style="color: #3498db; margin-top: 25px;">🖼️ Fotos Adicionais da Galeria</div>
            
            <div id="container-fotos-galeria" class="galeria-modal-grid">
                <!-- Fotos carregadas dinamicamente via JS -->
            </div>

            <label style="margin-top: 15px;">Adicionar Novas Fotos à Galeria:</label>
            <input type="file" name="novas_galeria[]" accept="image/*" multiple style="font-size: 13px;">

            <button type="submit" class="btn-salvar" style="background-color: #3498db;">💾 Salvar Alterações nas Fotos</button>
        </form>
    </div>
</div>

<!-- Modal de Edição de Produtos (COM CAMPOS FISCAIS NFE E ESPECIFICAÇÕES) -->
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
                    <select name="aba" id="edit-aba" onchange="atualizarCategoriasPorAbaEdicao()" required>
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
                    <label for="edit-price">Preço Original (R$):</label>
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
            <select name="highlight" id="edit-highlight" onchange="toggleDescontoModal()">
                <option value="0">⚪ Não (Produto Normal)</option>
                <option value="1">⭐ Sim (Exibir em Promoção)</option>
            </select>

            <div id="modal-bloco-desconto" style="display: none; background: #fff3e5; padding: 12px; border-radius: 6px; margin-top: 10px; border: 1px solid #ffa903;">
                <label style="color: #d35400; margin-top: 0;">Valor a Descontar (R$):</label>
                <p style="font-size: 11px; margin: 0 0 5px 0;">Este valor será subtraído do preço original na loja.</p>
                <input type="number" step="0.01" name="desconto" id="edit-desconto" placeholder="Ex: 10.00">
            </div>

            <!-- 🧾 INFORMAÇÕES FISCAIS (NF-e) -->
            <div class="secao-titulo-modal">🧾 Informações Fiscais (Emissão de Nota Fiscal)</div>
            <div style="display: flex; gap: 10px;">
                <div class="form-group">
                    <label>Código de Barras (GTIN):</label>
                    <input type="text" name="codigo_barras" placeholder="Ex: 7891234567890 ou deixe em branco" maxlength="14">
                </div>
                <div style="flex: 1;">
                    <label for="edit-ncm">NCM (8 dígitos):</label>
                    <input type="text" name="ncm" id="edit-ncm" placeholder="Ex: 23091000" maxlength="10">
                </div>
                <div style="flex: 1;">
                    <label for="edit-cest">CEST (Opcional):</label>
                    <input type="text" name="cest" id="edit-cest" placeholder="Ex: 28.061.00" maxlength="10">
                </div>
            </div>
            <label for="edit-origem">Origem da Mercadoria:</label>
            <select name="origem_mercadoria" id="edit-origem">
                <option value="0">0 - Nacional (Exceto as indicadas nas pats. 3, 4, 5 e 8)</option>
                <option value="1">1 - Estrangeira - Importação direta</option>
                <option value="2">2 - Estrangeira - Adquirida no mercado interno</option>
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

            <div class="secao-titulo-modal">🖼️ Imagem Principal (Capa)</div>
            <label for="edit-img">Alterar Imagem do Produto:</label>
            <div style="display: flex; align-items: center; gap: 12px; margin-top: 5px;">
                <img id="edit-img-preview" src="" class="img-preview-box" alt="Preview" onerror="this.src='../img/Logo.png'">
                <input type="file" name="img" id="edit-img" accept="image/*" style="font-size: 12px;">
            </div>

            <button type="submit" class="btn-salvar">Salvar Alterações</button>
        </form>
    </div>
</div>

<script>
// FUNÇÃO GLOBAL DE TOAST NOTIFICATION
function mostrarToastAdmin(mensagem, tipo = 'sucesso') {
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        document.body.appendChild(container);
    }
    const toast = document.createElement('div');
    toast.className = `toast-msg ${tipo === 'erro' ? 'erro' : ''}`;
    toast.innerText = mensagem;
    container.appendChild(toast);
    
    requestAnimationFrame(() => {
        toast.classList.add('show');
    });
    
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 400);
    }, 3000);
}

const categoriasPorAba = <?= json_encode($mapaAbaCat, JSON_UNESCAPED_UNICODE); ?>;

function alternarModoAba() {
    const modo = document.querySelector('input[name="modo_aba"]:checked').value;
    const selectExistente = document.getElementById('aba-existente-select');
    const inputNova = document.getElementById('nova-aba-input');
    
    if (modo === 'existente') {
        document.getElementById('bloco-aba-existente').style.display = 'block';
        document.getElementById('bloco-aba-nova').style.display = 'none';
        selectExistente.required = true;
        inputNova.required = false;
    } else {
        document.getElementById('bloco-aba-existente').style.display = 'none';
        document.getElementById('bloco-aba-nova').style.display = 'block';
        selectExistente.required = false;
        inputNova.required = true;
    }
}

function abrirModalNovaCategoria() {
    document.getElementById('modal-nova-categoria').style.display = 'flex';
}

function fecharModalNovaCategoria() {
    document.getElementById('modal-nova-categoria').style.display = 'none';
}

function salvarNovaAbaCategoria(event) {
    event.preventDefault();
    const modo = document.querySelector('input[name="modo_aba"]:checked').value;
    let aba = modo === 'existente' ? document.getElementById('aba-existente-select').value.trim() : document.getElementById('nova-aba-input').value.trim();
    const categoria = document.getElementById('nova-categoria').value.trim();

    if(!aba || !categoria) {
        mostrarToastAdmin('Por favor, informe a Aba e a Categoria.', 'erro');
        return;
    }

    fetch('salvar_categoria.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ aba, categoria })
    })
    .then(res => res.json())
    .then(data => {
        if (data.sucesso) {
            fecharModalNovaCategoria(); 
            mostrarToastAdmin('Aba/Categoria criada com sucesso!', 'sucesso');
            setTimeout(() => location.reload(), 1500); 
        } else {
            mostrarToastAdmin('Erro: ' + data.erro, 'erro');
        }
    })
    .catch(() => mostrarToastAdmin('Erro de conexão com o servidor.', 'erro'));
}

/* LÓGICA DO MODAL EXCLUSIVO DE FOTOS */
function abrirModalFotos(id, nomeProduto, capaUrl) {
    document.getElementById('modal-fotos-id').value = id;
    document.getElementById('modal-fotos-produto-nome').innerText = nomeProduto;
    document.getElementById('modal-fotos-capa-preview').src = capaUrl;
    
    const containerGaleria = document.getElementById('container-fotos-galeria');
    containerGaleria.innerHTML = '<span style="font-size:12px; color:#888;">Carregando galeria...</span>';
    
    fetch('buscar_fotos_galeria.php?id=' + id)
        .then(res => res.json())
        .then(data => {
            containerGaleria.innerHTML = '';
            if (data.sucesso && data.fotos.length > 0) {
                data.fotos.forEach(foto => {
                    const box = document.createElement('div');
                    box.className = 'thumb-modal-box';
                    box.id = 'foto-gal-modal-' + foto.id;
                    box.innerHTML = `
                        <img src="../img/${foto.imagem}" onerror="this.src='../img/Logo.png'">
                        <button type="button" class="btn-del-foto-modal" onclick="apagarFotoModal(${foto.id})">×</button>
                    `;
                    containerGaleria.appendChild(box);
                });
            } else {
                containerGaleria.innerHTML = '<span style="font-size:12px; color:#999; font-style:italic;">Nenhuma foto adicional cadastrada nesta galeria.</span>';
            }
        })
        .catch(() => {
            containerGaleria.innerHTML = '<span style="font-size:12px; color:#e74c3c;">Erro ao carregar fotos.</span>';
        });

    document.getElementById('modal-fotos').style.display = 'flex';
}

function fecharModalFotos() {
    document.getElementById('modal-fotos').style.display = 'none';
}

function apagarFotoModal(idFoto) {
    fetch('remover_foto_galeria.php?id=' + idFoto)
        .then(res => res.json())
        .then(data => {
            if (data.sucesso) {
                const el = document.getElementById('foto-gal-modal-' + idFoto);
                if (el) el.remove();
                mostrarToastAdmin('Foto removida com sucesso!');
            } else {
                mostrarToastAdmin('Erro ao remover foto.', 'erro');
            }
        })
        .catch(() => mostrarToastAdmin('Erro de conexão.', 'erro'));
}

/* --- LÓGICA DE FILTROS COM ABAS, CATEGORIAS E PROMOÇÕES (BOTÕES) --- */
let abaAtual = 'Todos os Produtos';
let categoriaAtual = 'Todas as Categorias';
let somentePromocao = false;

function alternarFiltroPromocao() {
    somentePromocao = !somentePromocao;
    const btn = document.getElementById('btn-filtro-promocao');
    if (btn) {
        if (somentePromocao) {
            btn.classList.add('ativo');
        } else {
            btn.classList.remove('ativo');
        }
    }
    aplicarFiltros();
}

function cliqueAba(botao, nomeAba) {
    document.querySelectorAll('#menu-abas .btn-aba').forEach(btn => btn.classList.remove('ativo'));
    botao.classList.add('ativo');
    
    abaAtual = nomeAba;
    categoriaAtual = 'Todas as Categorias'; 
    
    renderizarMenuCategorias(nomeAba);
    aplicarFiltros();
}

function cliqueCategoria(botao, nomeCategoria) {
    document.querySelectorAll('#menu-categorias .btn-aba-cat').forEach(btn => btn.classList.remove('ativo'));
    botao.classList.add('ativo');
    
    categoriaAtual = nomeCategoria;
    aplicarFiltros();
}

function renderizarMenuCategorias(abaSelecionada) {
    const menuCategorias = document.getElementById('menu-categorias');
    menuCategorias.innerHTML = '';
    
    let categoriasSet = new Set();
    
    if (abaSelecionada === 'Todos os Produtos' || abaSelecionada === null) {
        Object.values(categoriasPorAba).forEach(cats => {
            cats.forEach(c => categoriasSet.add(c));
        });
    } else if (categoriasPorAba[abaSelecionada]) {
        categoriasPorAba[abaSelecionada].forEach(c => categoriasSet.add(c));
    }
    
    if (categoriasSet.size === 0) {
        menuCategorias.style.display = 'none';
        return;
    }
    
    menuCategorias.style.display = 'flex';
    
    const btnTodas = document.createElement('button');
    btnTodas.className = 'btn-aba-cat ativo';
    btnTodas.textContent = 'Todas as Categorias';
    btnTodas.onclick = function() { cliqueCategoria(this, 'Todas as Categorias'); };
    menuCategorias.appendChild(btnTodas);
    
    Array.from(categoriasSet).sort().forEach(cat => {
        const btn = document.createElement('button');
        btn.className = 'btn-aba-cat';
        btn.textContent = cat;
        btn.onclick = function() { cliqueCategoria(this, cat); };
        menuCategorias.appendChild(btn);
    });
}

function aplicarFiltros() {
    const barraPesquisa = document.getElementById('busca');
    const textoPesquisa = barraPesquisa ? barraPesquisa.value.toLowerCase() : '';
    
    const linhas = document.querySelectorAll('#corpo-tabela tr');
    
    linhas.forEach(linha => {
        const trAba = linha.getAttribute('data-aba') ? linha.getAttribute('data-aba').toLowerCase() : '';
        const trCat = linha.getAttribute('data-categoria') ? linha.getAttribute('data-categoria').toLowerCase() : '';
        const isPromo = linha.getAttribute('data-highlight') === '1';
        
        const celulaNome = linha.querySelector('.nome-produto');
        const nomeProduto = celulaNome ? celulaNome.innerText.toLowerCase() : '';

        const bateComAba = (abaAtual === 'Todos os Produtos') || (trAba === abaAtual.toLowerCase());
        const bateComCategoria = (categoriaAtual === 'Todas as Categorias') || (trCat === categoriaAtual.toLowerCase());
        const bateComPesquisa = nomeProduto.includes(textoPesquisa);
        const bateComPromocao = !somentePromocao || isPromo;

        if (bateComAba && bateComCategoria && bateComPesquisa && bateComPromocao) {
            linha.style.display = '';
        } else {
            linha.style.display = 'none';
        }
    });
}

function atualizarCategoriasPorAbaEdicao(categoriaSelecionada = null) {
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

document.addEventListener('DOMContentLoaded', () => {
    renderizarMenuCategorias('Todos os Produtos');

    const barraPesquisa = document.getElementById('busca');
    if (barraPesquisa) {
        barraPesquisa.addEventListener('input', () => {
            aplicarFiltros(); 
        });
    }

    configurarScrollHorizontal('menu-abas');
    configurarScrollHorizontal('menu-categorias');
});

function configurarScrollHorizontal(idElemento) {
    const container = document.getElementById(idElemento);
    if (!container) return;
    
    let isDown = false;
    let startX;
    let scrollLeft;

    container.addEventListener('wheel', (e) => {
        if (e.deltaY !== 0) {
            e.preventDefault();
            container.scrollLeft += e.deltaY;
        }
    });

    container.addEventListener('mousedown', (e) => {
        isDown = true;
        startX = e.pageX - container.offsetLeft;
        scrollLeft = container.scrollLeft;
    });

    container.addEventListener('mouseleave', () => { isDown = false; });
    container.addEventListener('mouseup', () => { isDown = false; });

    container.addEventListener('mousemove', (e) => {
        if (!isDown) return;
        e.preventDefault();
        const x = e.pageX - container.offsetLeft;
        const walk = (x - startX) * 2;
        container.scrollLeft = scrollLeft - walk;
    });
}

function toggleDescontoModal() {
    const val = document.getElementById('edit-highlight').value;
    const bloco = document.getElementById('modal-bloco-desconto');
    if (val === '1') {
        bloco.style.display = 'block';
    } else {
        bloco.style.display = 'none';
    }
}

function abrirModalEdicao(id, name, category, aba, price, desconto, estoque, unidade, imgUrl, highlight, peso_quantidade, sabor, indicacoes, caracteristicas, ncm, cest, origem) {
    document.getElementById('edit-id').value = id;
    document.getElementById('edit-name').value = name;
    
    const selectAba = document.getElementById('edit-aba');
    if (selectAba) {
        selectAba.value = aba;
    }
    atualizarCategoriasPorAbaEdicao(category);

    document.getElementById('edit-price').value = price;
    document.getElementById('edit-desconto').value = desconto || '';
    document.getElementById('edit-estoque').value = estoque;
    document.getElementById('edit-unidade').value = unidade;
    document.getElementById('edit-highlight').value = highlight ? "1" : "0";
    
    toggleDescontoModal();

    document.getElementById('edit-ncm').value = ncm || '';
    document.getElementById('edit-cest').value = cest || '';
    document.getElementById('edit-origem').value = origem !== undefined ? origem : '0';

    document.getElementById('edit-peso-quantidade').value = peso_quantidade || '';
    document.getElementById('edit-sabor').value = sabor || '';
    document.getElementById('edit-indicacoes').value = indicacoes || '';
    document.getElementById('edit-caracteristicas').value = caracteristicas || '';

    const imgPreview = document.getElementById('edit-img-preview');
    if (imgUrl && imgUrl.trim() !== '') {
        imgPreview.src = imgUrl;
    } else {
        imgPreview.src = '../img/Logo.png';
    }

    document.getElementById('modal-edicao').style.display = 'flex';
}

function fecharModalEdicao() {
    document.getElementById('modal-edicao').style.display = 'none';
}

function abrirModalBannerMarcas() {
    document.getElementById('modal-banner-marcas').style.display = 'flex';
}

function fecharModalBannerMarcas() {
    document.getElementById('modal-banner-marcas').style.display = 'none';
}
</script>

<!-- MODAL DE GESTÃO DE BANNER E MARCAS -->
<div id="modal-banner-marcas" class="modal-overlay" onclick="fecharModalBannerMarcas()">
    <div class="modal-content admin-modal" onclick="event.stopPropagation()" style="max-width: 600px;">
        <span class="fechar-modal" onclick="fecharModalBannerMarcas()">&times;</span>
        <h3 style="margin-bottom: 15px; color: #2980b9; margin-top: 0;">🖼️ Gerenciar Banner e Marcas do Site</h3>
        
        <!-- Seção do Banner -->
        <div class="secao-titulo-modal" style="color: #2980b9;">📢 Banner Principal da Página Inicial</div>
        <div style="display: flex; align-items: center; gap: 15px; margin-top: 10px; background: #f8f9fa; padding: 10px; border-radius: 6px;">
            <img src="../img/banner.jpg" style="width: 150px; height: 60px; object-fit: cover; border: 1px solid #ddd; border-radius: 4px;" onerror="this.src='../img/Logo.png'">
            <div style="flex: 1;">
                <form action="salvar_banner_marcas.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="acao" value="upload">
                    <input type="hidden" name="tipo" value="banner">
                    <label style="margin-top: 0; font-size: 12px;">Alterar / Enviar Banner:</label>
                    <input type="file" name="nova_imagem" accept="image/*" required style="font-size: 12px; margin-bottom: 5px;">
                    <button type="submit" class="btn-novo" style="padding: 6px 12px; font-size: 12px; background: #2980b9;">Atualizar Banner</button>
                </form>
            </div>
        </div>

        <!-- Seção da Marca 1 -->
        <div class="secao-titulo-modal" style="color: #2980b9; margin-top: 20px;">🏷️ Marca 1 (Cabeçalho)</div>
        <div style="display: flex; align-items: center; gap: 15px; margin-top: 10px; background: #f8f9fa; padding: 10px; border-radius: 6px;">
            <img src="../img/marca1.png" style="width: 60px; height: 60px; object-fit: contain; border: 1px solid #ddd; border-radius: 4px; background: #fff;" onerror="this.src='../img/Logo.png'">
            <div style="flex: 1;">
                <form action="salvar_banner_marcas.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="acao" value="upload">
                    <input type="hidden" name="tipo" value="marca1">
                    <label style="margin-top: 0; font-size: 12px;">Alterar Marca 1 (Enviar PNG):</label>
                    <input type="file" name="nova_imagem" accept="image/png, image/jpeg" required style="font-size: 12px; margin-bottom: 5px;">
                    <button type="submit" class="btn-novo" style="padding: 6px 12px; font-size: 12px; background: #2980b9;">Salvar Marca 1</button>
                </form>
            </div>
            <div>
                <form action="salvar_banner_marcas.php" method="POST" onsubmit="return confirm('Deseja excluir a Marca 1?')">
                    <input type="hidden" name="acao" value="excluir">
                    <input type="hidden" name="alvo" value="marca1.png">
                    <button type="submit" class="btn-excluir" style="padding: 6px 10px; font-size: 12px;">Excluir</button>
                </form>
            </div>
        </div>

        <!-- Seção da Marca 2 -->
        <div class="secao-titulo-modal" style="color: #2980b9; margin-top: 20px;">🏷️ Marca 2 (Cabeçalho)</div>
        <div style="display: flex; align-items: center; gap: 15px; margin-top: 10px; background: #f8f9fa; padding: 10px; border-radius: 6px;">
            <img src="../img/marca2.png" style="width: 60px; height: 60px; object-fit: contain; border: 1px solid #ddd; border-radius: 4px; background: #fff;" onerror="this.src='../img/Logo.png'">
            <div style="flex: 1;">
                <form action="salvar_banner_marcas.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="acao" value="upload">
                    <input type="hidden" name="tipo" value="marca2">
                    <label style="margin-top: 0; font-size: 12px;">Alterar Marca 2 (Enviar PNG):</label>
                    <input type="file" name="nova_imagem" accept="image/png, image/jpeg" required style="font-size: 12px; margin-bottom: 5px;">
                    <button type="submit" class="btn-novo" style="padding: 6px 12px; font-size: 12px; background: #2980b9;">Salvar Marca 2</button>
                </form>
            </div>
            <div>
                <form action="salvar_banner_marcas.php" method="POST" onsubmit="return confirm('Deseja excluir a Marca 2?')">
                    <input type="hidden" name="acao" value="excluir">
                    <input type="hidden" name="alvo" value="marca2.png">
                    <button type="submit" class="btn-excluir" style="padding: 6px 10px; font-size: 12px;">Excluir</button>
                </form>
            </div>
        </div>
    </div>
</div>
</body>
</html>