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
// Ordena os produtos por aba e depois por nome
$stmt = $pdo->query("SELECT * FROM produtos ORDER BY aba ASC, name ASC");
$produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Agrupar produtos por aba no PHP
$produtosPorAba = [];
foreach ($produtos as $p) {
    $aba = !empty($p['aba']) ? $p['aba'] : 'Outros';
    $produtosPorAba[$aba][] = $p;
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Contagem de Estoque - Planeta Pet</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { margin: 0; display: flex; height: 100vh; background-color: #f4f6f9; color: #333; }
        
        /* Menu Lateral (Sidebar) */

        /* Sidebar padrão (Desktop) */
        /* Menu Lateral Fixo */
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
.sidebar h2 { text-align: center; font-size: 24px; margin-bottom: 30px; letter-spacing: 1px; }
        .sidebar a { display: block; color: white; text-decoration: none; padding: 15px 20px; border-bottom: 1px solid #007a1a; transition: 0.3s; }
        .sidebar a:hover { background: #1e521e; }
        .sidebar a.ativo { background: #1e521e; font-weight: bold; border-left: 5px solid #ffa903; }
       .menu-item { padding: 15px 20px; color: white; text-decoration: none; display: block; font-weight: 600; transition: 0.3s; }
        .menu-item:hover { background-color: #007a2e; }
        .menu-item.active { background-color: #007a2e; border-left: 5px solid #f1c40f; }
      
        /* Conteúdo Principal */
       /* Área de Conteúdo Principal (Desktop) */
.main-content, .content {
    flex: 1;
    margin-left: 250px; /* IMPORTANTE: Empurra o conteúdo para a direita da barra lateral */
    padding: 30px;
    overflow-y: auto;
    box-sizing: border-box;
}
        .header-top { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #eaeaea; padding-bottom: 15px; margin-bottom: 25px; flex-wrap: wrap; gap: 10px; }
        .header-top h2 { margin: 0; color: #444; font-size: 22px; }
        
        .conteudo { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        .barra-controlos { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px; }
        .btn-voltar { background: #7f8c8d; color: white; padding: 10px 18px; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 14px; display: inline-block; }
        .caixa-pesquisa { flex: 1; min-width: 200px; padding: 10px 14px; border: 1px solid #ccc; border-radius: 6px; font-size: 15px; }

        /* Botão Filtro de Promoções */
        .btn-filtro-promocao { background-color: #fff3cd; color: #856404; border: 1px solid #ffe8a1; padding: 10px 16px; border-radius: 6px; font-weight: bold; font-size: 14px; cursor: pointer; transition: all 0.3s ease; white-space: nowrap; }
        .btn-filtro-promocao:hover { background-color: #ffe8a1; }
        .btn-filtro-promocao.ativo { background-color: #ffa903; color: #ffffff; border-color: #e09400; box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15); }

        /* Menu de Abas (Filtro Rápido) */
        .menu-abas { display: flex; overflow-x: auto; gap: 10px; margin-bottom: 20px; padding-bottom: 8px; scrollbar-width: none; }
        .menu-abas::-webkit-scrollbar { display: none; }
        .btn-aba { background-color: #f1f1f1; border: none; padding: 8px 16px; border-radius: 20px; cursor: pointer; font-weight: 600; color: #555; white-space: nowrap; transition: all 0.3s ease; }
        .btn-aba:hover { background-color: #e0e0e0; }
        .btn-aba.ativo { background-color: #3498db; color: white; box-shadow: 0 2px 4px rgba(0,0,0,0.2); }

        .secao-aba-titulo { font-size: 18px; color: #2c3e50; border-bottom: 2px solid #3498db; padding-bottom: 6px; margin-top: 25px; margin-bottom: 15px; text-transform: uppercase; letter-spacing: 0.5px; }
        
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; vertical-align: middle; }
        th { background-color: #f8f9fa; font-weight: bold; color: #555; text-transform: uppercase; font-size: 12px; }
        td img { width: 55px; height: 55px; object-fit: contain; border-radius: 4px; display: block; }

        .btn-highlight { padding: 6px 14px; border-radius: 20px; border: 1px solid #ccc; background-color: #f8f9fa; color: #666; font-size: 13px; font-weight: bold; cursor: pointer; transition: all 0.3s ease; white-space: nowrap; }
        .btn-highlight:hover { background-color: #e9ecef; }
        .btn-highlight.ativo { background-color: #fff3cd; color: #856404; border-color: #ffeba2; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }

        .contador-container { display: flex; align-items: center; gap: 12px; }
        .btn-contagem { width: 40px; height: 40px; font-size: 22px; font-weight: bold; color: white; border: none; border-radius: 8px; cursor: pointer; display: flex; justify-content: center; align-items: center; }
        .btn-menos { background-color: #e74c3c; }
        .btn-mais { background-color: #009b3a; }
        .numero-estoque { font-size: 19px; font-weight: bold; min-width: 35px; text-align: center; }

       /* VISUAL MÓVEL PADRONIZADO */
        @media (max-width: 768px) {
            body { flex-direction: column; height: auto; display: flex; padding: 0; }
            
            /* Sidebar vira cabeçalho superior fixo ou relativo */
            .sidebar { position: relative; width: 100%; height: auto; flex-direction: row; flex-wrap: wrap; justify-content: center; padding-top: 10px; z-index: 100; }
            .sidebar h2 { width: 100%; padding: 5px 0 10px 0; margin: 0; font-size: 20px; }
            
            /* Botões do Menu no Topo (Lado a Lado) */
            .menu-item { flex: 1; text-align: center; padding: 10px 2px; font-size: 11px; border-left: none !important; border-bottom: 3px solid transparent; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
            .menu-item.active { border-bottom: 3px solid #f1c40f; background-color: #007a2e; }
            
            
.sidebar-bottom .menu-item { background-color: #007a2e; border-top: none; }
.sidebar-bottom .menu-logout { background-color: #e74c3c; text-align: left; }
.sidebar-bottom .menu-logout:hover { background-color: #c0392b; }
            
            /* Ajuste de margens do conteúdo (Garante que o painel Desktop do index.php não empurre o conteúdo no Mobile) */
            .main-content, .content { padding: 10px; margin-left: 0; width: 100%; box-sizing: border-box; }
            .conteudo { padding: 10px; background: transparent; box-shadow: none; margin-top: 10px; }

            /* --- Mantenha as regras das TABELAS MOBILE (table, tr, td) que já existiam aqui abaixo --- */
            .main-content { padding: 15px; }
            .conteudo { padding: 10px; background: transparent; box-shadow: none; margin-top: 10px; }
            .barra-controlos { flex-direction: column; align-items: stretch; gap: 8px; }
            .caixa-pesquisa { width: 100%; font-size: 14px; }
            .btn-filtro-promocao { width: 100%; text-align: center; }

            table thead { display: none; }
            table, tbody, tr, td { display: block; width: 100%; box-sizing: border-box; }

            tr { background-color: #ffffff; margin-bottom: 16px; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06); padding: 16px; }
            td { display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: 1px solid #f1f5f9; }
            td:last-child { border-bottom: none; padding-bottom: 0; margin-top: 6px; }
            td::before { content: attr(data-label); font-weight: 700; color: #718096; text-transform: uppercase; font-size: 11px; letter-spacing: 0.5px; }
            td img { width: 65px; height: 65px; object-fit: contain; }
            .nome-produto { font-size: 15px; color: #1a202c; }
            .contador-container { justify-content: flex-end; }
            .btn-highlight { font-size: 12px; padding: 6px 10px; }
        }
    </style>
</head>
<body>

   <!-- Menu Lateral / Cabeçalho Mobile -->
    <div class="sidebar">
        <h2>Painel Admin</h2>
        <a href="index.php" class="menu-item">🛒 Pedidos</a>
        <a href="clientes.php" class="menu-item">👥 Clientes</a>
        <a href="editor_estoque.php" class="menu-item">📦 Gestão</a>
        <a href="estoque.php" class="menu-item active">⚡ Contagem</a>
        
        <div class="sidebar-bottom">
            <a href="../index.html" target="_blank" class="menu-item">Ir para a Loja ↗</a>
            <a href="login.php?sair=true" class="menu-item menu-logout">Sair / Logout</a>
        </div>
    </div>

    <!-- Área de Conteúdo Principal -->
    <div class="main-content">
        <div class="header-top">
            <h2>Gestão de Contagem e Promoções</h2>
            <div style="font-size: 14px; color: #666; text-align: right;">
                Olá, <strong><?= htmlspecialchars($_SESSION['admin_nome'] ?? 'Admin'); ?>!</strong>
            </div>
        </div>

        <div class="conteudo">
            <div class="barra-controlos">
                <a href="editor_estoque.php" class="btn-voltar">← Voltar ao Editor de Estoque</a>
                <input type="text" id="busca" class="caixa-pesquisa" placeholder="🔍 Pesquisar produto em qualquer aba..." onkeyup="filtrarTabela()">
                <button type="button" id="btn-filtro-promocao" class="btn-filtro-promocao" onclick="alternarFiltroPromocao()">⭐ Apenas Promoções</button>
            </div>

            <!-- Menu de Abas para Filtragem Rápida -->
            <div class="menu-abas" id="menu-abas">
                <button class="btn-aba ativo" onclick="filtrarPorAba('Todas', this)">Todas as Abas</button>
                <?php foreach (array_keys($produtosPorAba) as $nomeAba): ?>
                    <button class="btn-aba" onclick="filtrarPorAba('<?= htmlspecialchars($nomeAba) ?>', this)"><?= htmlspecialchars($nomeAba) ?></button>
                <?php endforeach; ?>
            </div>

            <div id="container-tabelas">
                <?php foreach ($produtosPorAba as $aba => $listaProdutos): ?>
                    <div class="bloco-aba" data-aba="<?= htmlspecialchars($aba) ?>">
                        <h3 class="secao-aba-titulo">📂 <?= htmlspecialchars($aba) ?></h3>
                        <table>
                            <thead>
                                <tr>
                                    <th>Imagem</th>
                                    <th>Nome do Produto</th>
                                    <th>Categoria</th>
                                    <th>Preço</th>
                                    <th>Promoção</th>
                                    <th>Ajustar Estoque</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($listaProdutos as $p): 
                                    $isHighlight = (!empty($p['highlight']) && $p['highlight'] !== 'false' && $p['highlight'] !== 0 && $p['highlight'] !== '0');
                                ?>
                                <tr class="linha-produto" id="linha-produto-<?= $p['id'] ?>" data-highlight="<?= $isHighlight ? '1' : '0' ?>">
                                    <td data-label="IMAGEM">
                                        <?php if ($p['img']): ?>
                                            <img src="../img/<?= htmlspecialchars($p['img']) ?>" alt="<?= htmlspecialchars($p['name']) ?>">
                                        <?php else: ?>
                                            <span style="color: #999; font-size: 12px;">Sem imagem</span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="PRODUTO" class="nome-produto">
                                        <strong><?= htmlspecialchars($p['name']) ?></strong>
                                    </td>
                                    <td data-label="CATEGORIA">
                                        <?= htmlspecialchars($p['category']) ?>
                                    </td>
                                    <td data-label="PREÇO" style="color: #009b3a; font-weight: bold;">
                                        R$ <?= number_format($p['price'] ?? 0, 2, ',', '.') ?>
                                    </td>
                                    <td data-label="PROMOÇÃO">
                                        <button class="btn-highlight <?= $isHighlight ? 'ativo' : '' ?>" id="btn-highlight-<?= $p['id'] ?>" onclick="alternarHighlight(<?= $p['id'] ?>)">
                                            <?= $isHighlight ? '⭐ Em Promoção' : '⚪ Normal' ?>
                                        </button>
                                    </td>
                                    <td data-label="AJUSTAR ESTOQUE">
                                        <div class="contador-container">
                                            <button class="btn-contagem btn-menos" onclick="alterarEstoque(<?= $p['id'] ?>, -1)">-</button>
                                            <span class="numero-estoque" id="estoque-<?= $p['id'] ?>"><?= htmlspecialchars($p['estoque']) ?></span>
                                            <button class="btn-contagem btn-mais" onclick="alterarEstoque(<?= $p['id'] ?>, 1)">+</button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

<script>
    let abaAtivaAtual = 'Todas';
    let somentePromocao = false;

    function alternarFiltroPromocao() {
        somentePromocao = !somentePromocao;
        let btn = document.getElementById('btn-filtro-promocao');
        
        if (somentePromocao) {
            btn.classList.add('ativo');
            btn.innerHTML = '⭐ Mostrando Apenas Promoções';
        } else {
            btn.classList.remove('ativo');
            btn.innerHTML = '⭐ Apenas Promoções';
        }

        filtrarTabela();
    }

    function filtrarPorAba(aba, botao) {
        abaAtivaAtual = aba;
        document.querySelectorAll('.btn-aba').forEach(btn => btn.classList.remove('ativo'));
        botao.classList.add('ativo');

        let blocos = document.querySelectorAll('.bloco-aba');
        blocos.forEach(bloco => {
            if (aba === 'Todas' || bloco.getAttribute('data-aba') === aba) {
                bloco.style.display = '';
            } else {
                bloco.style.display = 'none';
            }
        });

        filtrarTabela();
    }

    function filtrarTabela() {
        let input = document.getElementById("busca").value.toLowerCase();
        let blocos = document.querySelectorAll('.bloco-aba');

        blocos.forEach(bloco => {
            let abaNome = bloco.getAttribute('data-aba');
            let atendeAba = (abaAtivaAtual === 'Todas' || abaNome === abaAtivaAtual);
            
            let linhas = bloco.querySelectorAll('.linha-produto');
            let temProdutoVisivel = false;

            linhas.forEach(linha => {
                let nome = linha.querySelector(".nome-produto").textContent.toLowerCase();
                let matchTexto = nome.includes(input);
                let isPromo = linha.getAttribute('data-highlight') === '1';
                let atendePromocao = !somentePromocao || isPromo;

                if (matchTexto && atendeAba && atendePromocao) {
                    linha.style.display = "";
                    temProdutoVisivel = true;
                } else {
                    linha.style.display = "none";
                }
            });

            if ((input !== "" || somentePromocao) && !temProdutoVisivel) {
                bloco.style.display = "none";
            } else if (atendeAba) {
                bloco.style.display = "";
            }
        });
    }

    function alterarEstoque(id, alteracao) {
        let span = document.getElementById('estoque-' + id);
        let estoqueAtual = parseInt(span.innerText) || 0;
        let novoEstoque = estoqueAtual + alteracao;

        if (novoEstoque < 0) novoEstoque = 0;
        span.innerText = novoEstoque;

        fetch('atualizar_estoque_rapido.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'id=' + id + '&estoque=' + novoEstoque
        })
        .then(response => response.text())
        .then(resultado => {
            if (resultado !== 'sucesso') {
                alert('Erro ao atualizar o estoque no servidor.');
                location.reload();
            }
        });
    }

    function alternarHighlight(id) {
        let btn = document.getElementById('btn-highlight-' + id);
        let linha = document.getElementById('linha-produto-' + id);
        let estaEmPromocao = btn.classList.contains('ativo');
        let novoHighlight = estaEmPromocao ? 0 : 1;

        if (novoHighlight === 1) {
            btn.classList.add('ativo');
            btn.innerHTML = '⭐ Em Promoção';
            linha.setAttribute('data-highlight', '1');
        } else {
            btn.classList.remove('ativo');
            btn.innerHTML = '⚪ Normal';
            linha.setAttribute('data-highlight', '0');
        }

        if (somentePromocao) {
            filtrarTabela();
        }

        fetch('atualizar_highlight.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'id=' + id + '&highlight=' + novoHighlight
        })
        .then(response => response.text())
        .then(resultado => {
            if (resultado.trim() !== 'sucesso') {
                alert('Erro ao atualizar a promoção no servidor.');
                location.reload();
            }
        })
        .catch(erro => {
            console.error('Erro:', erro);
            alert('Erro ao comunicar com o servidor.');
            location.reload();
        });
    }
</script>
</body>
</html>