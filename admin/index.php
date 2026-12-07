<?php
session_start();

if (isset($_GET['sair'])) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit;
}

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once 'conexao.php';

// ==========================================
// ROTA AJAX: BUSCAR DETALHES DO PEDIDO
// ==========================================
if (isset($_GET['acao']) && $_GET['acao'] === 'detalhes') {
    header('Content-Type: application/json');
    $id = (int)$_GET['id'];
    
    $stmt = $pdo->prepare("SELECT p.*, c.nome AS cliente_nome, c.telefone AS cliente_telefone 
                           FROM pedidos p 
                           LEFT JOIN clientes c ON p.cliente_id = c.id 
                           WHERE p.id = ?");
    $stmt->execute([$id]);
    $pedido = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($pedido) {
        $stmtI = $pdo->prepare("SELECT * FROM itens_pedido WHERE pedido_id = ?");
        $stmtI->execute([$id]);
        $pedido['itens'] = $stmtI->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['sucesso' => true, 'pedido' => $pedido]);
    } else {
        echo json_encode(['sucesso' => false, 'erro' => 'Pedido não encontrado.']);
    }
    exit;
}

// ==========================================
// ROTA AJAX: ATUALIZAR STATUS, PAGAMENTO E ENTREGA
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['acao']) && $_GET['acao'] === 'atualizar') {
    header('Content-Type: application/json');
    $input = file_get_contents('php://input');
    $dados = json_decode($input, true);

    csrf_exigir(true);

    $id = (int)($dados['id'] ?? 0);
    $novo_status = (string)($dados['status'] ?? '');
    $novo_pagamento = (string)($dados['metodo_pagamento'] ?? '');
    $novo_status_entrega = (string)($dados['status_entrega'] ?? '');

    $status_validos = ['Pendente', 'Pago', 'Finalizado', 'Cancelado', 'Em Separação'];
    $entrega_validos = ['Pendente', 'Em Trânsito', 'Entregue', 'Retirado'];
    $pagamentos_validos = [
        'Pagar na Entrega: Pix', 'Pagar na Entrega: PIX (Na Entrega)',
        'Pagar na Entrega: Dinheiro', 'Pagar na Entrega: Maquininha', 'Pagar Agora: PIX',
    ];
    // O botão de reembolso acrescenta " (Reembolsado)" à forma de pagamento
    $pagamento_base = preg_replace('/ \(Reembolsado\)$/u', '', $novo_pagamento);

    if (!in_array($novo_status, $status_validos, true)
        || !in_array($novo_status_entrega, $entrega_validos, true)
        || !in_array($pagamento_base, $pagamentos_validos, true)) {
        json_out(['sucesso' => false, 'erro' => 'Dados de status inválidos.'], 400);
    } 

    if ($id > 0) {
        $stmt = $pdo->prepare("UPDATE pedidos SET status = ?, metodo_pagamento = ?, status_entrega = ? WHERE id = ?");
        $sucesso = $stmt->execute([$novo_status, $novo_pagamento, $novo_status_entrega, $id]);
        
        if ($sucesso) {
            echo json_encode(['sucesso' => true, 'mensagem' => 'Pedido atualizado com sucesso!']);
        } else {
            echo json_encode(['sucesso' => false, 'erro' => 'Erro ao atualizar no banco de dados.']);
        }
    } else {
        echo json_encode(['sucesso' => false, 'erro' => 'ID inválido.']);
    }
    exit;
}

// ==========================================
// CARREGAMENTO DAS TABELAS
// ==========================================
$sql = "SELECT p.*, c.nome AS cliente_nome 
        FROM pedidos p 
        LEFT JOIN clientes c ON p.cliente_id = c.id 
        ORDER BY COALESCE(p.data_pedido, p.id) DESC"; 
$stmt = $pdo->query($sql);
$pedidos_brutos = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pedidos_por_data = [];
foreach ($pedidos_brutos as $p) {
    $data_raw = $p['data_pedido'] ?? $p['criado_em'] ?? date('Y-m-d');
    $data_formatada = date('d/m/Y', strtotime($data_raw));
    $pedidos_por_data[$data_formatada][] = $p;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="<?= escapar(csrf_token()) ?>">
    <link rel="icon" href="../img/Logo.png" type="image/png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Painel Admin - Pedidos</title>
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

        .sidebar-bottom .menu-item { background-color: #007a2e; border-top: none; }
        .sidebar-bottom .menu-logout { background-color: #e74c3c; text-align: left; }
        .sidebar-bottom .menu-logout:hover { background-color: #c0392b; }

        .main-content { flex: 1; margin-left: 250px; padding: 30px; overflow-y: auto; box-sizing: border-box; }
        .header-top { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #eaeaea; padding-bottom: 15px; margin-bottom: 15px; }
        .header-top h2 { margin: 0; color: #444; font-size: 22px; }
        
        .filtros-container { display: flex; gap: 15px; margin-bottom: 20px; background: white; padding: 15px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.02); }
        .filtros-container select { padding: 10px; border-radius: 4px; border: 1px solid #ccc; font-size: 14px; flex: 1; outline: none; }

        table { width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px; }
        th { background-color: #009b3a; color: white; padding: 15px; text-align: left; font-weight: 600; font-size: 14px; text-transform: uppercase; }
        td { padding: 15px; border-bottom: 1px solid #f0f0f0; font-size: 14px; color: #555; vertical-align: middle; }
        tr:hover { background-color: #f9f9f9; }
        
        .linha-data td { background-color: #e8f5e9; font-weight: bold; color: #007a2e; font-size: 15px; text-align: center; padding: 10px; border-bottom: 2px solid #c8e6c9; }

        .status { padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: bold; color: white; display: inline-block; text-align: center; min-width: 90px; }
        .st-pendente { background: #f39c12; }
        .st-transito { background: #2980b9; } /* Azul para Em Trânsito */
        .st-pago { background: #2ecc71; }
        .st-finalizado { background: #27ae60; }
        .st-cancelado { background: #e74c3c; }

        .badge-tipo { padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: bold; background: #eee; color: #555; display: inline-block; text-align: center; }
        .tp-retirada { background: #e0f7fa; color: #00838f; border: 1px solid #b2ebf2; }
        .tp-entrega { background: #f3e5f5; color: #6a1b9a; border: 1px solid #e1bee7; }

        .btn-acao { background: #f1c40f; color: #fff; border: none; padding: 8px 15px; border-radius: 4px; cursor: pointer; text-decoration: none; font-size: 13px; font-weight: bold; transition: 0.3s; white-space: nowrap; }
        .btn-acao:hover { background: #f39c12; }

        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); display: none; justify-content: center; align-items: center; z-index: 1000; padding: 15px; }
        .modal-content { background: white; width: 100%; max-width: 600px; border-radius: 8px; padding: 25px; max-height: 90vh; overflow-y: auto; position: relative; box-shadow: 0 5px 25px rgba(0,0,0,0.2); }
        .fechar-modal { position: absolute; top: 15px; right: 20px; font-size: 28px; cursor: pointer; color: #999; font-weight: bold; }
        
        .modal-sessao { border: 1px solid #eee; padding: 15px; border-radius: 6px; margin-bottom: 15px; background: #fafafa; }
        .modal-sessao h4 { margin-top: 0; margin-bottom: 10px; color: #009b3a; font-size: 16px; border-bottom: 1px solid #ddd; padding-bottom: 5px; }
        .modal-sessao p { margin: 5px 0; font-size: 14px; }
        
        .tabela-itens { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .tabela-itens th, .tabela-itens td { padding: 8px; border-bottom: 1px solid #eee; font-size: 13px; text-align: left; }
        .tabela-itens th { background: #f0f0f0; color: #333; }
        
        .totais-pedido { text-align: right; margin-top: 15px; font-size: 14px; }
        select.field-edit { width: 100%; padding: 8px; border-radius: 4px; border: 1px solid #ccc; font-size: 14px; margin-top: 5px; }
        select.field-edit:disabled { background: #e9ecef; cursor: not-allowed; }

        /* NOTIFICAÇÃO TOAST */
        #toast-container { position: fixed; top: 25px; right: 25px; z-index: 10000; display: flex; flex-direction: column; gap: 10px; pointer-events: none; }
        .toast-msg { background-color: #2e8b57; color: white; padding: 12px 20px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.2); font-size: 14px; font-weight: bold; display: flex; align-items: center; gap: 10px; transform: translateX(150%); transition: transform 0.4s cubic-bezier(0.68, -0.55, 0.27, 1.55); pointer-events: auto; }
        .toast-msg.show { transform: translateX(0); }
        .toast-msg.erro { background-color: #e74c3c; }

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
            
            .main-content { margin-left: 0; padding: 15px; width: 100%; box-sizing: border-box; }
            .filtros-container { flex-direction: column; gap: 10px; }
            
            table thead { display: none; }
            table, tbody, tr, td { display: block; width: 100%; box-sizing: border-box; }

            .linha-pedido { background-color: #ffffff; margin-bottom: 15px; border-radius: 8px; border: 1px solid #ddd; box-shadow: 0 2px 5px rgba(0,0,0,0.05); padding: 12px; }
            .linha-pedido td { display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid #f1f1f1; font-size: 14px; text-align: right; }
            .linha-pedido td:last-child { border-bottom: none; justify-content: flex-end; margin-top: 5px; }
            .linha-pedido td::before { content: attr(data-label); font-weight: bold; color: #666; font-size: 12px; text-transform: uppercase; text-align: left; flex-shrink: 0; margin-right: 10px; }
        }
    </style>
</head>
<body>

    <!-- Menu Lateral / Cabeçalho Mobile -->
    <div class="sidebar">
        <h2>Painel Admin</h2>
        <a href="index.php" class="menu-item active">🛒 Pedidos</a>
        <a href="clientes.php" class="menu-item">👥 Clientes</a>
        <a href="editor_estoque.php" class="menu-item">📦 Gestão</a>
        <a href="estoque.php" class="menu-item">⚡ Contagem</a>
        
        <div class="sidebar-bottom">
            <a href="../index.html" target="_blank" class="menu-item">Ir para a Loja ↗</a>
            <a href="index.php?sair=1" class="menu-item menu-logout">Sair / Logout</a>
        </div>
    </div>

    <div class="main-content">
        <div class="header-top">
            <h2>Gestão de Pedidos</h2>
            <div style="font-size: 14px; color: #666; text-align: right;">
                Olá, <strong><?php echo htmlspecialchars($_SESSION['admin_nome'] ?? 'Admin'); ?></strong><br>
                Total de Pedidos: <strong><?php echo count($pedidos_brutos); ?></strong>
            </div>
        </div>

        <div class="filtros-container">
            <select id="filtro-status" onchange="filtrarPedidos()">
                <option value="todos">Todos os Status</option>
                <option value="pendente">Apenas Pendentes</option>
                <option value="pago">Apenas Pagos</option>
                <option value="finalizado">Apenas Finalizados</option>
                <option value="cancelado">Apenas Cancelados</option>
            </select>

            <select id="filtro-tipo" onchange="filtrarPedidos()">
                <option value="todos">Todas as Modalidades</option>
                <option value="entrega">Apenas Delivery (Entrega)</option>
                <option value="retirada">Apenas Retirada no Balcão</option>
            </select>
        </div>

        <div id="container-pedidos">
            <?php if (count($pedidos_por_data) > 0): ?>
                <table id="tabela-pedidos">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Cliente</th>
                            <th>Modo</th>
                            <th>Pagamento / Status</th>
                            <th>Entrega</th> <!-- NOVA COLUNA -->
                            <th>Total</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    
                    <?php foreach ($pedidos_por_data as $data => $pedidos_do_dia): ?>
                        <tbody class="grupo-data">
                            <tr class="linha-data">
                                <!-- ATUALIZADO COLSPAN DE 6 PARA 7 DEVIDO À NOVA COLUNA -->
                                <td colspan="7">📅 Pedidos do dia <?php echo $data; ?></td>
                            </tr>
                            
                            <?php foreach ($pedidos_do_dia as $p): 
                                // Tratamento Status Pagamento
                                $st_bruto = trim($p['status']);
                                $st_key = 'pendente'; $classe_st = 'st-pendente';
                                if (strpos(strtolower($st_bruto), 'cancel') !== false) { $st_key = 'cancelado'; $classe_st = 'st-cancelado'; $st_bruto = 'Cancelado'; } 
                                elseif (strpos(strtolower($st_bruto), 'finaliz') !== false || strpos(strtolower($st_bruto), 'entregue') !== false) { $st_key = 'finalizado'; $classe_st = 'st-finalizado'; $st_bruto = 'Finalizado'; } 
                                elseif (strpos(strtolower($st_bruto), 'pago') !== false || strpos(strtolower($st_bruto), 'aprov') !== false || strpos(strtolower($st_bruto), 'separ') !== false) { $st_key = 'pago'; $classe_st = 'st-pago'; $st_bruto = 'Pago'; } 
                                else { $st_key = 'pendente'; $classe_st = 'st-pendente'; $st_bruto = 'Pendente'; }

                                // Tratamento Tipo (Modo)
                                $end = strtolower($p['endereco_entrega']);
                                $is_retirada = (strpos($end, 'balcão') !== false || strpos($end, 'retirar') !== false) ? 'retirada' : 'entrega';
                                $classe_tp = $is_retirada === 'retirada' ? 'tp-retirada' : 'tp-entrega';
                                $texto_tp = $is_retirada === 'retirada' ? '🏪 Balcão' : '🚚 Entrega';

                                // Tratamento Status Entrega
                                $st_entrega_bruto = trim($p['status_entrega'] ?? 'Pendente');
                                $classe_entrega = 'st-pendente'; // Laranja Padrão
                                if (strpos(strtolower($st_entrega_bruto), 'trânsito') !== false) {
                                    $classe_entrega = 'st-transito'; // Azul
                                } elseif (strpos(strtolower($st_entrega_bruto), 'entregue') !== false || strpos(strtolower($st_entrega_bruto), 'retirado') !== false) {
                                    $classe_entrega = 'st-finalizado'; // Verde
                                }
                            ?>
                            <tr class="linha-pedido" data-status="<?php echo $st_key; ?>" data-tipo="<?php echo $is_retirada; ?>">
                                <td data-label="ID" style="font-weight: bold;">#<?php echo $p['id']; ?></td>
                                <td data-label="CLIENTE" style="text-align: left;">
                                    <strong><?php echo htmlspecialchars($p['cliente_nome'] ?: 'Cliente Anônimo'); ?></strong><br>
                                    <span style="font-size: 12px; color: #888;"><?php echo date('H:i', strtotime($p['data_pedido'] ?? $p['criado_em'] ?? 'now')); ?></span>
                                </td>
                                <td data-label="MODO"><span class="badge-tipo <?php echo $classe_tp; ?>"><?php echo $texto_tp; ?></span></td>
                                
                                <td data-label="PAGAMENTO / STATUS">
                                    <div style="font-size: 11px; margin-bottom: 4px; color: #555;"><?php echo htmlspecialchars($p['metodo_pagamento']); ?></div>
                                    <span class="status <?php echo $classe_st; ?>"><?php echo htmlspecialchars($st_bruto); ?></span>
                                </td>
                                
                                <!-- NOVA COLUNA NA TABELA VISUAL -->
                                <td data-label="ENTREGA">
                                    <span class="status <?php echo $classe_entrega; ?>"><?php echo htmlspecialchars($st_entrega_bruto); ?></span>
                                </td>

                                <td data-label="TOTAL" style="font-weight: bold; color: #2ecc71;">R$ <?php echo number_format($p['total'], 2, ',', '.'); ?></td>
                                <td data-label="AÇÕES">
                                    <button class="btn-acao" onclick="abrirModalPedido(<?php echo $p['id']; ?>)">👁️ Detalhes / Editar</button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    <?php endforeach; ?>
                </table>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; background: white; border-radius: 8px;">Nenhum pedido recebido ainda.</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- MODAL DE DETALHES E EDIÇÃO -->
    <div class="modal-overlay" id="modal-pedido">
        <div class="modal-content">
            <span class="fechar-modal" onclick="fecharModal()">&times;</span>
            <h3 style="margin-top: 0; color: #009b3a; font-size: 24px; border-bottom: 2px solid #eee; padding-bottom: 10px;">
                Pedido <span id="md-id-pedido"></span>
                <span id="md-status" class="status" style="float: right; margin-top: 4px;"></span>
            </h3>
            
            <div id="loading-modal" style="text-align: center; padding: 20px; color: #666;">Carregando informações do pedido...</div>
            
            <div id="conteudo-modal" style="display: none;">
                <input type="hidden" id="md-pedido-id-hidden">

                <!-- GERENCIAMENTO DE STATUS E PAGAMENTO -->
                <div class="modal-sessao" style="background: #eef7f2; border: 1px solid #bce0c8;">
                    <h4 style="color: #27ae60;">⚙️ Gestão de Status e Pagamento</h4>
                    
                    <div id="aviso-bloqueio-edicao" style="display: none; background: #e3f2fd; color: #0d47a1; padding: 8px; border-radius: 4px; font-size: 12px; margin-bottom: 10px; border: 1px solid #bbdefb;">
                        🔒 <strong>Pedido Pago / Concluído:</strong> Os dados de pagamento não podem ser alterados para evitar conflitos de caixa. Para cancelar a venda, solicite o reembolso.
                    </div>

                    <div style="margin-bottom: 10px;">
                        <label style="font-size: 13px; font-weight: bold;">Status Atual:</label>
                        <select id="edit-status" class="field-edit">
                            <option value="Pendente">Pendente</option>
                            <option value="Pago">Pago</option>
                            <option value="Finalizado">Finalizado</option>
                            <option value="Cancelado">Cancelado</option>
                        </select>
                    </div>

                    <div style="margin-bottom: 12px;">
                        <label style="font-size: 13px; font-weight: bold;">Forma de Pagamento no Ato/Geral:</label>
                        <select id="edit-pagamento" class="field-edit">
                            <option value="Pagar na Entrega: Pix">Pagar na Entrega: Pix</option>
                            <option value="Pagar na Entrega: Dinheiro">Pagar na Entrega: Dinheiro</option>
                            <option value="Pagar na Entrega: Maquininha">Pagar na Entrega: Cartão (Maquininha)</option>
                            <option value="Pagar Agora: PIX">Pagar Agora: Pix (Online)</option>
                        </select>
                    </div>

                    <!-- GESTÃO DE ENTREGA -->
                    <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #c8e6c9;">
                        <h4 style="color: #007a2e; margin-top: 0; font-size: 15px;">🚚 Gestão de Entrega</h4>
                        <div style="margin-bottom: 12px;">
                            <label style="font-size: 13px; font-weight: bold;">Status da Entrega/Retirada:</label>
                            <select id="edit-entrega" class="field-edit">
                                <option value="Pendente">Pendente / Aguardando</option>
                                <option value="Em Trânsito">Em Trânsito / Saiu para Entrega</option>
                                <option value="Entregue">Entregue / Retirado</option>
                            </select>
                        </div>
                    </div>

                    <button id="btn-salvar-status" onclick="salvarAlteracoesPedido()" style="width: 100%; background: #27ae60; color: white; border: none; padding: 10px; border-radius: 4px; font-weight: bold; cursor: pointer;">
                        💾 Salvar Alterações
                    </button>

                    <button id="btn-reembolso" onclick="solicitarReembolso()" style="display: none; margin-top: 8px; width: 100%; background: #e74c3c; color: white; border: none; padding: 10px; border-radius: 4px; font-weight: bold; cursor: pointer;">
                        ⚠️ Registrar Reembolso / Estorno
                    </button>
                </div>

                <div class="modal-sessao">
                    <h4>👤 Dados do Cliente</h4>
                    <p><strong>Nome:</strong> <span id="md-cliente-nome"></span></p>
                    <p><strong>Contato:</strong> <span id="md-cliente-telefone"></span></p>
                </div>

                <div class="modal-sessao">
                    <h4>📍 Informações de Entrega</h4>
                    <p><strong>Endereço:</strong> <span id="md-endereco"></span></p>
                </div>

                <div class="modal-sessao">
                    <h4>💳 Detalhes do Carrinho</h4>
                    <table class="tabela-itens">
                        <thead>
                            <tr>
                                <th>Produto</th>
                                <th>Qtd</th>
                                <th>V. Unitário</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody id="md-lista-itens"></tbody>
                    </table>

                    <div class="totais-pedido">
                        <p>Subtotal Produtos: <span style="font-weight: normal;">R$ <span id="md-subtotal"></span></span></p>
                        <p>Taxa de Entrega: <span style="font-weight: normal;">+ R$ <span id="md-frete"></span></span></p>
                        <p style="color: #e74c3c;">Desconto: <span style="font-weight: normal;">- R$ <span id="md-desconto"></span></span></p>
                        <hr style="border: 0; border-top: 1px solid #eee; margin: 8px 0;">
                        <p style="font-size: 18px; color: #2ecc71;">TOTAL FINAL: <span>R$ <span id="md-total"></span></span></p>
                    </div>
                </div>
                
                <div style="text-align: center; margin-top: 15px;">
                    <a id="btn-whatsapp-cliente" href="#" target="_blank" style="background: #25d366; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; font-weight: bold; display: inline-block;">Falar com Cliente no WhatsApp</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // FUNÇÃO GLOBAL DE TOAST NOTIFICATION PARA O ADMIN
        function escHtml(valor) {
            return String(valor ?? '').replace(/[&<>"']/g, c => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[c]));
        }

        function mostrarToastAdmin(mensagem, tipo = 'sucesso') {
            let container = document.getElementById('toast-container');
            if (!container) {
                container = document.createElement('div');
                container.id = 'toast-container';
                document.body.appendChild(container);
            }
            const toast = document.createElement('div');
            toast.className = `toast-msg ${tipo === 'erro' ? 'erro' : ''}`;
            
            let icone = '✅';
            if (tipo === 'erro') icone = '❌';

            const toastIcone = document.createElement('span');
            toastIcone.textContent = icone;
            const toastTexto = document.createElement('span');
            toastTexto.textContent = mensagem;
            toast.append(toastIcone, ' ', toastTexto);
            container.appendChild(toast);
            
            requestAnimationFrame(() => {
                toast.classList.add('show');
            });
            
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 400);
            }, 3000);
        }

        function filtrarPedidos() {
            const filtroStatus = document.getElementById('filtro-status').value;
            const filtroTipo = document.getElementById('filtro-tipo').value;
            
            const gruposData = document.querySelectorAll('.grupo-data');
            
            gruposData.forEach(grupo => {
                let linhasVisiveis = 0;
                const pedidos = grupo.querySelectorAll('.linha-pedido');
                
                pedidos.forEach(linha => {
                    const status = linha.getAttribute('data-status');
                    const tipo = linha.getAttribute('data-tipo');
                    
                    const passaStatus = (filtroStatus === 'todos' || status === filtroStatus);
                    const passaTipo = (filtroTipo === 'todos' || tipo === filtroTipo);
                    
                    if (passaStatus && passaTipo) {
                        linha.style.display = '';
                        linhasVisiveis++;
                    } else {
                        linha.style.display = 'none';
                    }
                });
                
                const linhaData = grupo.querySelector('.linha-data');
                if (linhaData) {
                    linhaData.style.display = (linhasVisiveis > 0) ? '' : 'none';
                }
            });
        }

        function abrirModalPedido(idPedido) {
            const modal = document.getElementById('modal-pedido');
            const loading = document.getElementById('loading-modal');
            const conteudo = document.getElementById('conteudo-modal');
            
            modal.style.display = 'flex';
            loading.style.display = 'block';
            conteudo.style.display = 'none';
            
            fetch(`index.php?acao=detalhes&id=${idPedido}`)
                .then(res => res.json())
                .then(data => {
                    if (data.sucesso) {
                        const p = data.pedido;
                        const formataReal = (valor) => parseFloat(valor || 0).toFixed(2).replace('.', ',');
                        
                        document.getElementById('md-pedido-id-hidden').value = p.id;
                        document.getElementById('md-id-pedido').innerText = `#${p.id}`;
                        
                        const editStatus = document.getElementById('edit-status');
                        const editPagamento = document.getElementById('edit-pagamento');
                        const editEntrega = document.getElementById('edit-entrega'); 
                        const avisoBloqueio = document.getElementById('aviso-bloqueio-edicao');
                        const btnSalvar = document.getElementById('btn-salvar-status');
                        const btnReembolso = document.getElementById('btn-reembolso');

                        let stLimpo = p.status;
                        if (stLimpo.toLowerCase().includes('cancel')) stLimpo = 'Cancelado';
                        else if (stLimpo.toLowerCase().includes('finaliz') || stLimpo.toLowerCase().includes('entreg')) stLimpo = 'Finalizado';
                        else if (stLimpo.toLowerCase().includes('pago') || stLimpo.toLowerCase().includes('separ')) stLimpo = 'Pago';
                        else stLimpo = 'Pendente';

                        editStatus.value = stLimpo;
                        
                        const stEntregaAtual = p.status_entrega || 'Pendente';
                        if (!Array.from(editEntrega.options).some(o => o.value === stEntregaAtual)) {
                            const opt = document.createElement('option');
                            opt.value = stEntregaAtual;
                            opt.text = stEntregaAtual;
                            editEntrega.add(opt);
                        }
                        editEntrega.value = stEntregaAtual;
                        
                        if (!Array.from(editPagamento.options).some(o => o.value === p.metodo_pagamento)) {
                            const opt = document.createElement('option');
                            opt.value = p.metodo_pagamento;
                            opt.text = p.metodo_pagamento;
                            editPagamento.add(opt);
                        }
                        editPagamento.value = p.metodo_pagamento;

                        if (stLimpo === 'Pago' || stLimpo === 'Finalizado') {
                            editStatus.disabled = true;
                            editPagamento.disabled = true;
                            avisoBloqueio.style.display = 'block';
                            btnSalvar.style.display = 'block'; 
                            
                            if (stLimpo === 'Pago') {
                                btnReembolso.style.display = 'block';
                            } else {
                                btnReembolso.style.display = 'none';
                            }
                        } else {
                            editStatus.disabled = false;
                            editPagamento.disabled = false;
                            avisoBloqueio.style.display = 'none';
                            btnSalvar.style.display = 'block';
                            btnReembolso.style.display = 'none';
                        }

                        const elStatus = document.getElementById('md-status');
                        elStatus.innerText = stLimpo;
                        elStatus.className = 'status'; 
                        if(stLimpo === 'Pago') elStatus.classList.add('st-pago');
                        else if(stLimpo === 'Finalizado') elStatus.classList.add('st-finalizado');
                        else if(stLimpo === 'Cancelado') elStatus.classList.add('st-cancelado');
                        else elStatus.classList.add('st-pendente');

                        document.getElementById('md-cliente-nome').innerText = p.cliente_nome || 'Cliente Anônimo';
                        document.getElementById('md-cliente-telefone').innerText = p.cliente_telefone || 'Não informado';
                        document.getElementById('md-endereco').innerText = p.endereco_entrega;
                        
                        document.getElementById('md-subtotal').innerText = formataReal(p.subtotal);
                        document.getElementById('md-frete').innerText = formataReal(p.valor_frete);
                        document.getElementById('md-desconto').innerText = formataReal(p.desconto);
                        document.getElementById('md-total').innerText = formataReal(p.total);

                        let htmlItens = '';
                        if (p.itens && p.itens.length > 0) {
                            p.itens.forEach(item => {
                                let subItem = parseFloat(item.quantidade) * parseFloat(item.preco_unitario);
                                htmlItens += `
                                    <tr>
                                        <td><strong>${escHtml(item.produto_nome)}</strong></td>
                                        <td>${item.quantidade}x</td>
                                        <td>R$ ${formataReal(item.preco_unitario)}</td>
                                        <td><strong>R$ ${formataReal(subItem)}</strong></td>
                                    </tr>
                                `;
                            });
                        } else {
                            htmlItens = '<tr><td colspan="4" style="text-align:center;">Nenhum item encontrado.</td></tr>';
                        }
                        document.getElementById('md-lista-itens').innerHTML = htmlItens;

                        const btnWhats = document.getElementById('btn-whatsapp-cliente');
                        if (p.cliente_telefone) {
                            let foneNum = p.cliente_telefone.replace(/\D/g, ''); 
                            if (foneNum.length === 11 || foneNum.length === 10) foneNum = '55' + foneNum; 
                            btnWhats.href = `https://wa.me/${foneNum}?text=${encodeURIComponent(`Olá ${p.cliente_nome || ''}! Referente ao seu pedido #${p.id} no Planeta Pet...`)}`;
                            btnWhats.style.display = 'inline-block';
                        } else {
                            btnWhats.style.display = 'none';
                        }

                        loading.style.display = 'none';
                        conteudo.style.display = 'block';
                    } else {
                        loading.innerText = "Erro: " + data.erro;
                    }
                })
                .catch(err => {
                    loading.innerText = "Erro ao carregar detalhes. Verifique a conexão.";
                });
        }

        function salvarAlteracoesPedido() {
            const id = document.getElementById('md-pedido-id-hidden').value;
            const status = document.getElementById('edit-status').value;
            const metodo_pagamento = document.getElementById('edit-pagamento').value;
            const status_entrega = document.getElementById('edit-entrega').value; 

            fetch('index.php?acao=atualizar', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content },
                body: JSON.stringify({ id, status, metodo_pagamento, status_entrega })
            })
            .then(res => res.json())
            .then(data => {
                if (data.sucesso) {
                    mostrarToastAdmin('Pedido atualizado com sucesso!', 'sucesso');
                    setTimeout(() => location.reload(), 1500); 
                } else {
                    mostrarToastAdmin('Erro: ' + data.erro, 'erro');
                }
            })
            .catch(err => mostrarToastAdmin('Erro de conexão ao salvar alterações.', 'erro'));
        }

        function solicitarReembolso() {
            const id = document.getElementById('md-pedido-id-hidden').value;
            const formaAnterior = document.getElementById('edit-pagamento').value;
            const status_entrega = document.getElementById('edit-entrega').value; 

            if (confirm("Tem certeza que deseja registrar o REEMBOLSO deste pedido?\n\nO status do pedido será alterado para CANCELADO.")) {
                fetch('index.php?acao=atualizar', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content },
                    body: JSON.stringify({ 
                        id: id, 
                        status: 'Cancelado', 
                        metodo_pagamento: formaAnterior + ' (Reembolsado)',
                        status_entrega: status_entrega
                    })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.sucesso) {
                        mostrarToastAdmin('Reembolso registrado com sucesso!', 'sucesso');
                        setTimeout(() => location.reload(), 1500); 
                    } else {
                        mostrarToastAdmin('Erro ao processar reembolso: ' + data.erro, 'erro');
                    }
                })
                .catch(err => mostrarToastAdmin('Erro de conexão ao registrar reembolso.', 'erro'));
            }
        }

        function fecharModal() {
            document.getElementById('modal-pedido').style.display = 'none';
        }

        window.onclick = function(event) {
            const modal = document.getElementById('modal-pedido');
            if (event.target === modal) fecharModal();
        }
    </script>
</body>
</html>