<?php
session_start();
require_once 'conexao.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

// Ordem alfabética pelo nome do produto para facilitar a organização
$stmt = $pdo->query("SELECT * FROM produtos ORDER BY name ASC");
$produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Painel Administrativo - Planeta Pet</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f9f9f9; }
        .header { display: flex; justify-content: space-between; align-items: center; background: #2e8b57; color: white; padding: 15px 20px; border-radius: 5px; }
        .header h1 { margin: 0; font-size: 24px; }
        .header-links a { color: white; text-decoration: none; font-weight: bold; background: #c0392b; padding: 8px 15px; border-radius: 4px; margin-left: 15px; }
        .conteudo { margin-top: 20px; background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        
        /* Controlos do topo (Adicionar e Pesquisar) */
        .barra-controlos { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px; }
        .btn-novo { display: inline-block; background: #2e8b57; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; font-weight: bold; }
        .btn-novo:hover { background: #1e521e; }
        .caixa-pesquisa { width: 100%; max-width: 400px; padding: 10px; border: 1px solid #ccc; border-radius: 4px; font-size: 16px; }
        
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; vertical-align: middle; }
        th { background-color: #f2f2f2; font-weight: bold; }
        
        /* Botões de Ação Desamontoados */
        .acoes { display: flex; gap: 10px; flex-wrap: wrap; }
        .btn-editar { background: #f39c12; color: white; padding: 8px 12px; text-decoration: none; border-radius: 4px; font-size: 14px; }
        .btn-excluir { background: #e74c3c; color: white; padding: 8px 12px; text-decoration: none; border-radius: 4px; font-size: 14px; }
        .btn-editar:hover { background: #e67e22; }
        .btn-excluir:hover { background: #c0392b; }
    </style>
</head>
<body>

<div class="header">
    <h1>Planeta Pet - Painel Central</h1>
    <div class="header-links">
        <span>Olá, <?= htmlspecialchars($_SESSION['admin_nome']); ?>! </span>
        <a href="sair.php">Terminar Sessão</a>
    </div>
</div>

<div class="conteudo">
    <div class="barra-controlos">
        <a href="form_produto.php" class="btn-novo">+ Adicionar Novo Produto</a>
        
        <!-- Barra de pesquisa instantânea -->
        <input type="text" id="busca" class="caixa-pesquisa" placeholder="🔍 Pesquisar pelo nome do produto..." onkeyup="filtrarTabela()">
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
                <td>
                    <?php if ($p['img']): ?>
                        <img src="../img/<?= htmlspecialchars($p['img']) ?>" width="50" style="border-radius: 4px;">
                    <?php else: ?>
                        <span style="color: #999; font-size: 12px;">Sem imagem</span>
                    <?php endif; ?>
                </td>
                <td class="nome-produto"><strong><?= htmlspecialchars($p['name']) ?></strong></td>
                <td><?= htmlspecialchars($p['category']) ?> <br><small style="color:#777;"><?= htmlspecialchars($p['aba']) ?></small></td>
                <td>R$ <?= number_format($p['price'], 2, ',', '.') ?></td>
                <td><?= htmlspecialchars($p['estoque']) ?> <?= htmlspecialchars($p['unidade_venda']) ?></td>
                <td class="acoes">
                    <a href="form_produto.php?id=<?= $p['id'] ?>" class="btn-editar">Editar</a>
                    <a href="excluir_produto.php?id=<?= $p['id'] ?>" class="btn-excluir" onclick="return confirm('Tem certeza que deseja excluir este produto permanentemente?');">Excluir</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
    // Função para filtrar a tabela dinamicamente enquanto o utilizador escreve
    function filtrarTabela() {
        let input = document.getElementById("busca").value.toLowerCase();
        let linhas = document.querySelectorAll("#corpo-tabela tr");

        linhas.forEach(linha => {
            // A classe nome-produto identifica a célula com o título
            let nome = linha.querySelector(".nome-produto").textContent.toLowerCase();
            
            // Mostra a linha se o nome incluir o que foi digitado, oculta se não incluir
            if (nome.includes(input)) {
                linha.style.display = "";
            } else {
                linha.style.display = "none";
            }
        });
    }
</script>

</body>
</html>