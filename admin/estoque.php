<?php
session_start();
require_once 'conexao.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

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
        * { box-sizing: border-box; }
        body { font-family: Arial, sans-serif; margin: 0; padding: 15px; background: #f4f6f9; color: #333; }
        
        /* Cabeçalho da página */
        .header { display: flex; justify-content: space-between; align-items: center; background: #3498db; color: white; padding: 15px 20px; border-radius: 8px; flex-wrap: wrap; gap: 10px; }
        .header h1 { margin: 0; font-size: 20px; }
        .header-links a { color: white; text-decoration: none; font-weight: bold; background: #2980b9; padding: 8px 15px; border-radius: 6px; font-size: 14px; }
        
        .conteudo { margin-top: 15px; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        .barra-controlos { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px; }
        .btn-voltar { background: #7f8c8d; color: white; padding: 10px 18px; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 14px; display: inline-block; }
        .caixa-pesquisa { flex: 1; min-width: 200px; padding: 10px 14px; border: 1px solid #ccc; border-radius: 6px; font-size: 15px; }

        /* Menu de Abas (Filtro Rápido) */
        .menu-abas { display: flex; overflow-x: auto; gap: 10px; margin-bottom: 20px; padding-bottom: 8px; scrollbar-width: none; }
        .menu-abas::-webkit-scrollbar { display: none; }
        .btn-aba { background-color: #f1f1f1; border: none; padding: 8px 16px; border-radius: 20px; cursor: pointer; font-weight: 600; color: #555; white-space: nowrap; transition: all 0.3s ease; }
        .btn-aba:hover { background-color: #e0e0e0; }
        .btn-aba.ativo { background-color: #3498db; color: white; box-shadow: 0 2px 4px rgba(0,0,0,0.2); }

        /* Títulos das secções de abas */
        .secao-aba-titulo { font-size: 18px; color: #2c3e50; border-bottom: 2px solid #3498db; padding-bottom: 6px; margin-top: 25px; margin-bottom: 15px; text-transform: uppercase; letter-spacing: 0.5px; }
        
        /* Layout de Tabela para Desktop */
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; vertical-align: middle; }
        th { background-color: #f8f9fa; font-weight: bold; color: #555; text-transform: uppercase; font-size: 12px; }
        td img { width: 55px; height: 55px; object-fit: contain; border-radius: 4px; display: block; }

        /* Contadores (+ / -) */
        .contador-container { display: flex; align-items: center; gap: 12px; }
        .btn-contagem { width: 40px; height: 40px; font-size: 22px; font-weight: bold; color: white; border: none; border-radius: 8px; cursor: pointer; display: flex; justify-content: center; align-items: center; }
        .btn-menos { background-color: #e74c3c; }
        .btn-menos:active { background-color: #c0392b; }
        .btn-mais { background-color: #2e8b57; }
        .btn-mais:active { background-color: #1e521e; }
        .numero-estoque { font-size: 19px; font-weight: bold; min-width: 35px; text-align: center; }

        /* ==========================================
           VISUAL MÓVEL (CARTÕES GRANDES E VISÍVEIS)
           ========================================== */
        @media (max-width: 768px) {
            body { padding: 8px; }
            .conteudo { padding: 10px; background: transparent; box-shadow: none; margin-top: 10px; }
            
            .header { padding: 12px 15px; }
            .header h1 { font-size: 16px; }
            .barra-controlos { flex-direction: row; gap: 8px; }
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
                margin-top: 6px;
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

            .contador-container {
                justify-content: flex-end;
            }
        }
    </style>
</head>
<body>

<div class="header">
    <h1>📦 Modo Contagem de Estoque</h1>
    <div class="header-links">
        <a href="index.php">Voltar ao Painel</a>
    </div>
</div>

<div class="conteudo">
    <div class="barra-controlos">
        <a href="index.php" class="btn-voltar">← Voltar</a>
        <input type="text" id="busca" class="caixa-pesquisa" placeholder="🔍 Pesquisar produto em qualquer aba..." onkeyup="filtrarTabela()">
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
                            <th>Ajustar Estoque</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($listaProdutos as $p): ?>
                        <tr class="linha-produto">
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
                            <td data-label="PREÇO" style="color: #2e8b57; font-weight: bold;">
                                R$ <?= number_format($p['price'] ?? 0, 2, ',', '.') ?>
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

<script>
    let abaAtivaAtual = 'Todas';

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

        // Limpa a pesquisa ao trocar de aba para evitar conflitos visuais
        document.getElementById("busca").value = "";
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

                if (matchTexto && atendeAba) {
                    linha.style.display = "";
                    temProdutoVisivel = true;
                } else {
                    linha.style.display = "none";
                }
            });

            // Oculta o título da aba inteira se nenhum produto dentro dela corresponder à pesquisa
            if (input !== "" && !temProdutoVisivel) {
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
</script>
</body>
</html>