<?php
session_start();
require_once 'conexao.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$stmt = $pdo->query("SELECT * FROM produtos ORDER BY name ASC");
$produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <!-- A TAG ABAIXO É CRUCIAL PARA O SMARTPHONE NÃO ENCOLHER A PÁGINA -->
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
        
        /* Layout de Tabela para Desktop */
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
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

            /* Oculta o cabeçalho da tabela no telemóvel */
            table thead { display: none; }
            table, tbody, tr, td { display: block; width: 100%; box-sizing: border-box; }

            /* Cada linha converte-se num Cartão Branco Amplo */
            tr {
                background-color: #ffffff;
                margin-bottom: 16px;
                border-radius: 12px;
                border: 1px solid #e2e8f0;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
                padding: 16px;
            }

            /* Linhas internas do cartão */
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

            /* Nome do rótulo à esquerda (cinza escuro, letras maiúsculas) */
            td::before {
                content: attr(data-label);
                font-weight: 700;
                color: #718096;
                text-transform: uppercase;
                font-size: 11px;
                letter-spacing: 0.5px;
            }

            /* Fotos maiores e bem visíveis */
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
        <input type="text" id="busca" class="caixa-pesquisa" placeholder="🔍 Pesquisar produto para contar..." onkeyup="filtrarTabela()">
    </div>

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
        <tbody id="corpo-tabela">
            <?php foreach ($produtos as $p): ?>
            <tr>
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

<script>
    function filtrarTabela() {
        let input = document.getElementById("busca").value.toLowerCase();
        let linhas = document.querySelectorAll("#corpo-tabela tr");

        linhas.forEach(linha => {
            let nome = linha.querySelector(".nome-produto").textContent.toLowerCase();
            linha.style.display = nome.includes(input) ? "" : "none";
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