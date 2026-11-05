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

if (isset($_POST['admin_login']) && isset($_POST['senha_login'])) {
    $login = trim($_POST['admin_login']);
    $senha = trim($_POST['senha_login']);

    try {
        $stmtAdmin = $pdo->prepare("SELECT id, nome, usuario, senha FROM administradores WHERE usuario = ?");
        $stmtAdmin->execute([$login]);
        $admin = $stmtAdmin->fetch(PDO::FETCH_ASSOC);

        if ($admin) {
            $senhaBanco = $admin['senha'];
            $senhaValida = false;
            if (password_verify($senha, $senhaBanco)) {
                $senhaValida = true;
            } elseif ($senha === $senhaBanco) {
                $senhaValida = true;
            }

            if ($senhaValida) {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_nome'] = $admin['nome'] ?? $admin['usuario'];
                header("Location: clientes.php");
                exit;
            }
        }
        
        $erro_login = "Usuário ou senha incorretos. Acesso negado.";

    } catch (PDOException $e) {
        $erro_login = "Erro na base de dados: " . $e->getMessage();
    }
}

// Se não estiver autenticado, exibe a tela de login
if (!isset($_SESSION['admin_id'])) {
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Administração Planeta Pet</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f7f6; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-box { background: white; padding: 40px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); text-align: center; width: 100%; max-width: 350px; border-top: 5px solid #008b1f; }
        .login-box h2 { color: #008b1f; margin-top: 0; margin-bottom: 20px; }
        .login-box input { width: 100%; padding: 12px; margin-bottom: 15px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; font-size: 14px; }
        .login-box button { width: 100%; background: #008b1f; color: white; border: none; padding: 12px; border-radius: 4px; font-weight: bold; cursor: pointer; font-size: 15px; transition: 0.2s; }
        .login-box button:hover { background: #1e521e; }
        .erro { color: #e74c3c; font-size: 13px; font-weight: bold; margin-bottom: 15px; }
    </style>
</head>
<body>
    <div class="login-box">
        <h2>Painel Admin</h2>
        <?php if(isset($erro_login)) echo "<div class='erro'>$erro_login</div>"; ?>
        <form method="POST">
            <input type="text" name="admin_login" placeholder="Nome de Usuário (ex: criador, admin)" required autocomplete="off">
            <input autocomplete="off" type="password" name="senha_login" placeholder="Senha" required>
            <button type="submit">Aceder ao Painel</button>
        </form>
        <div style="margin-top: 20px; font-size: 12px;">
            <a href="../index.html" style="color: #666; text-decoration: none;">← Voltar à Loja</a>
        </div>
    </div>
</body>
</html>
<?php
    exit; 
}

// ==========================================
// 2. DASHBOARD DE CLIENTES (SÓ CARREGA SE ESTIVER LOGADO)
// ==========================================

// ROTA AJAX: BUSCAR DETALHES DO CLIENTE
if (isset($_GET['acao']) && $_GET['acao'] === 'get_detalhes') {
    header('Content-Type: application/json');
    $id = (int)$_GET['id'];
    
    $stmtC = $pdo->prepare("SELECT id, nome, email, telefone FROM clientes WHERE id = ?");
    $stmtC->execute([$id]);
    $cliente = $stmtC->fetch(PDO::FETCH_ASSOC);
    
    $stmtE = $pdo->prepare("SELECT * FROM enderecos WHERE cliente_id = ?");
    $stmtE->execute([$id]);
    $enderecos = $stmtE->fetchAll(PDO::FETCH_ASSOC);
    
    $stmtP = $pdo->prepare("SELECT * FROM pedidos WHERE cliente_id = ? ORDER BY data_pedido DESC");
    $stmtP->execute([$id]);
    $pedidos = $stmtP->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($pedidos as &$pedido) {
        $stmtI = $pdo->prepare("SELECT * FROM itens_pedido WHERE pedido_id = ?");
        $stmtI->execute([$pedido['id']]);
        $pedido['itens'] = $stmtI->fetchAll(PDO::FETCH_ASSOC);
    }
    
    echo json_encode(['cliente' => $cliente, 'enderecos' => $enderecos, 'pedidos' => $pedidos]);
    exit;
}

// CARREGAR LISTA DE CLIENTES
$stmtClientes = $pdo->query("SELECT id, nome, email, telefone, data_cadastro FROM clientes ORDER BY id DESC");
$clientes = $stmtClientes->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="../img/Logo.png" type="image/png"> 
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Admin - Clientes - Planeta Pet</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { margin: 0; display: flex; height: 100vh; background-color: #f4f6f9; color: #333; }
        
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
        .sidebar h2 { text-align: center; padding: 25px 0; margin: 0; font-size: 24px; letter-spacing: 1px; }
        .menu-item { padding: 15px 20px; color: white; text-decoration: none; display: block; font-weight: 600; transition: 0.3s; }
        .menu-item:hover { background-color: #007a2e; }
        .menu-item.active { background-color: #007a2e; border-left: 5px solid #f1c40f; }

        /* Bloco Inferior fixo na sequência do menu */
         .sidebar-bottom .menu-item { background-color: #007a2e; border-top: none; }
        .sidebar-bottom .menu-logout { background-color: #e74c3c; text-align: left; }
        .sidebar-bottom .menu-logout:hover { background-color: #c0392b; }

        /* Conteúdo Principal */
        .content { 
            flex: 1; 
            margin-left: 250px; 
            padding: 30px; 
            overflow-y: auto; 
            box-sizing: border-box; 
        }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; border-bottom: 2px solid #ddd; padding-bottom: 10px; flex-wrap: wrap; gap: 10px; }
        
        table { width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; }
        th { background-color: #009b3a; color: white; font-weight: bold; }
        tr:hover { background-color: #f1f9f3; }
        
        .btn-ver { background: #ffa903; color: white; border: none; padding: 8px 12px; border-radius: 4px; cursor: pointer; font-weight: bold; transition: 0.2s; }
        .btn-ver:hover { background: #e69500; }
        
        /* Modal Styles */
        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); display: none; justify-content: center; align-items: center; z-index: 1000; padding: 15px; box-sizing: border-box; }
        .modal-content { background: white; width: 100%; max-width: 800px; border-radius: 8px; padding: 20px; max-height: 85vh; overflow-y: auto; position: relative; box-shadow: 0 5px 25px rgba(0,0,0,0.2); }
        .fechar-modal { position: absolute; top: 15px; right: 20px; font-size: 24px; cursor: pointer; color: #666; font-weight: bold; }
        
        .card-secao { background: #f8f9fa; border: 1px solid #ddd; border-radius: 6px; padding: 15px; margin-bottom: 15px; }
        .card-secao h3 { margin-top: 0; color: #009b3a; border-bottom: 1px solid #ddd; padding-bottom: 8px; margin-bottom: 12px; font-size: 16px; }
        .badge { display: inline-block; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; background: #eee; }
        .badge.pendente { background: #fff3e5; color: #d35400; }
        .badge.concluido { background: #eef7f2; color: #2e8b57; }

        /* ==========================================
           ADAPTAÇÃO MOBILE (TELEMÓVEIS)
           ========================================== */
        @media (max-width: 768px) {
            body { flex-direction: column; height: auto; display: flex; padding: 0; }
            
            .sidebar { position: relative; width: 100%; height: auto; flex-direction: row; flex-wrap: wrap; justify-content: center; padding-top: 15px; z-index: 100; display: flex; }
            .sidebar h2 { width: 100%; padding: 5px 0 15px 0; margin: 0; font-size: 20px; text-align: center; }
            
            .sidebar > a.menu-item { flex: 1; min-width: 25%; text-align: center; padding: 12px 2px; font-size: 11px; border-left: none !important; border-bottom: 3px solid transparent; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: block; box-sizing: border-box; }
            .sidebar > a.menu-item.active { border-bottom: 3px solid #f1c40f; background-color: #007a2e; }
            
            .sidebar-bottom { width: 100%; display: flex; flex-direction: row; margin-top: 0; }
            .sidebar-bottom .menu-item { flex: 1; font-size: 13px; padding: 12px; font-weight: bold; text-align: center; border-top: none; border-bottom: none; display: block; }
            
            .content { margin-left: 0; padding: 15px; width: 100%; box-sizing: border-box; }
            
            table thead { display: none; }
            table, tbody, tr, td { display: block; width: 100%; box-sizing: border-box; }

            tr {
                background-color: #ffffff;
                margin-bottom: 15px;
                border-radius: 8px;
                border: 1px solid #ddd;
                box-shadow: 0 2px 5px rgba(0,0,0,0.05);
                padding: 12px;
            }

            td {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 8px 0;
                border-bottom: 1px solid #f1f1f1;
                font-size: 14px;
            }

            td:last-child {
                border-bottom: none;
                justify-content: flex-end;
                margin-top: 5px;
            }

            td::before {
                content: attr(data-label);
                font-weight: bold;
                color: #666;
                font-size: 12px;
                text-transform: uppercase;
            }
        }
    </style>
</head>
<body>

    <!-- Menu Lateral / Cabeçalho Mobile -->
    <div class="sidebar">
        <h2>Painel Admin</h2>
        <a href="index.php" class="menu-item">🛒 Pedidos</a>
        <a href="clientes.php" class="menu-item active">👥 Clientes</a>
        <a href="editor_estoque.php" class="menu-item">📦 Gestão</a>
        <a href="estoque.php" class="menu-item">⚡ Contagem</a>
        
        <div class="sidebar-bottom">
            <a href="../index.html" target="_blank" class="menu-item">Ir para a Loja ↗</a>
           <a href="login.php?sair=true" class="menu-item menu-logout">Sair / Logout</a>
        </div>
    </div>

    <div class="content">
        <div class="header">
            <h1 style="margin: 0; color: #333; font-size: 22px;">Gestão de Clientes</h1>
            <div style="text-align: right;">
                <p style="margin: 0; color: #666; font-size: 13px;">Olá, <strong><?= htmlspecialchars($_SESSION['admin_nome']) ?></strong></p>
                <p style="margin: 3px 0 0 0; color: #666; font-size: 13px;">Total: <strong><?= count($clientes) ?></strong></p>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nome</th>
                    <th>E-mail</th>
                    <th>Telefone</th>
                    <th>Data Registo</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($clientes as $c): ?>
                <tr>
                    <td data-label="ID">#<?= $c['id'] ?></td>
                    <td data-label="Nome"><strong><?= htmlspecialchars($c['nome']) ?></strong></td>
                    <td data-label="E-mail"><?= htmlspecialchars($c['email']) ?></td>
                    <td data-label="Telefone"><?= htmlspecialchars($c['telefone']) ?: '-' ?></td>
                    <td data-label="Registo"><?= date('d/m/Y H:i', strtotime($c['data_cadastro'])) ?></td>
                    <td data-label="Ações">
                        <button class="btn-ver" onclick="abrirDetalhesCliente(<?= $c['id'] ?>)">Ver Perfil</button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if(empty($clientes)): ?>
                <tr>
                    <td colspan="6" style="text-align: center; color: #666;">Nenhum cliente cadastrado ainda.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Modal Detalhes do Cliente -->
    <div class="modal-overlay" id="modal-cliente">
        <div class="modal-content">
            <span class="fechar-modal" onclick="fecharModal()">&times;</span>
            <h2 style="margin-top: 0; color: #333;" id="modal-nome-cliente">Carregando...</h2>
            
            <div class="card-secao">
                <h3>Dados Pessoais</h3>
                <p><strong>E-mail:</strong> <span id="modal-email"></span></p>
                <p><strong>Telefone:</strong> <span id="modal-telefone"></span></p>
            </div>

            <div class="card-secao">
                <h3>Endereços Salvos</h3>
                <div id="modal-enderecos"></div>
            </div>

            <div class="card-secao">
                <h3>Histórico de Pedidos</h3>
                <div id="modal-pedidos"></div>
            </div>
        </div>
    </div>

    <script>
       function abrirDetalhesCliente(id) {
            const modal = document.getElementById('modal-cliente');
            modal.style.display = 'flex';
            
            document.getElementById('modal-nome-cliente').innerText = "Carregando dados...";
            document.getElementById('modal-enderecos').innerHTML = "Buscando...";
            document.getElementById('modal-pedidos').innerHTML = "Buscando...";

            fetch('clientes.php?acao=get_detalhes&id=' + id)
                .then(res => res.json())
                .then(data => {
                    const c = data.cliente;
                    document.getElementById('modal-nome-cliente').innerText = c.nome;
                    document.getElementById('modal-email').innerText = c.email;
                    document.getElementById('modal-telefone').innerText = c.telefone || 'Não informado';

                    let htmlEnd = '';
                    if (data.enderecos.length > 0) {
                        data.enderecos.forEach(end => {
                            htmlEnd += `<div style="padding: 8px 0; border-bottom: 1px solid #eee; font-size: 14px;">
                                <strong>Rua:</strong> ${end.rua}, nº ${end.numero} <br>
                                <strong>Bairro:</strong> ${end.bairro} - ${end.cidade}/${end.estado} (CEP: ${end.cep})
                            </div>`;
                        });
                    } else {
                        htmlEnd = '<p style="color:#666; font-size: 14px;">Nenhum endereço cadastrado.</p>';
                    }
                    document.getElementById('modal-enderecos').innerHTML = htmlEnd;

                    let htmlPed = '';
                    if (data.pedidos.length > 0) {
                        data.pedidos.forEach(p => {
                            let statusClass = p.status.toLowerCase() === 'concluído' ? 'concluido' : 'pendente';
                            htmlPed += `<div style="background: white; border: 1px solid #eee; padding: 10px; margin-bottom: 10px; border-radius: 4px;">
                                <div style="display:flex; justify-content: space-between; margin-bottom: 8px;">
                                    <strong>Pedido #${p.id}</strong>
                                    <span class="badge ${statusClass}">${p.status}</span>
                                </div>
                                <p style="margin: 3px 0; font-size: 13px;"><strong>Data:</strong> ${p.data_pedido}</p>
                                <p style="margin: 3px 0; font-size: 13px;"><strong>Entrega:</strong> ${p.endereco_entrega}</p>
                                <p style="margin: 3px 0; font-size: 13px;"><strong>Pagamento:</strong> ${p.metodo_pagamento} - <strong>Total: R$ ${parseFloat(p.total).toFixed(2).replace('.', ',')}</strong></p>
                                <hr style="border: 0; border-top: 1px dashed #ccc; margin: 8px 0;">
                                <ul style="margin: 0; padding-left: 20px; font-size: 13px; color: #555;">`;
                            
                            p.itens.forEach(item => {
                                htmlPed += `<li>${item.quantidade}x ${item.produto_nome} (R$ ${parseFloat(item.preco_unitario).toFixed(2).replace('.', ',')})</li>`;
                            });

                            htmlPed += `</ul></div>`;
                        });
                    } else {
                        htmlPed = '<p style="color:#666; font-size: 14px;">Nenhum pedido realizado.</p>';
                    }
                    document.getElementById('modal-pedidos').innerHTML = htmlPed;
                })
                .catch(err => {
                    console.error("Erro ao buscar dados:", err);
                    document.getElementById('modal-nome-cliente').innerText = "Erro ao carregar dados.";
                });
        }

        function fecharModal() { document.getElementById('modal-cliente').style.display = 'none'; }
        window.onclick = function(event) {
            const modal = document.getElementById('modal-cliente');
            if (event.target === modal) fecharModal();
        }
    </script>
</body>
</html>