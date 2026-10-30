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

// ==========================================
// ROTA AJAX: BUSCAR DETALHES DO PEDIDO PARA O MODAL
// ==========================================
if (isset($_GET['acao']) && $_GET['acao'] === 'detalhes') {
    header('Content-Type: application/json');
    $id = (int)$_GET['id'];
    
    // Busca os dados gerais do pedido e do cliente
    $stmt = $pdo->prepare("SELECT p.*, c.nome AS cliente_nome, c.telefone AS cliente_telefone 
                           FROM pedidos p 
                           LEFT JOIN clientes c ON p.cliente_id = c.id 
                           WHERE p.id = ?");
    $stmt->execute([$id]);
    $pedido = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($pedido) {
        // Busca os itens comprados neste pedido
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
// CARREGAMENTO DA PÁGINA NORMAL
// ==========================================

// Busca os pedidos e faz um JOIN com a tabela de clientes para pegar o nome
$sql = "SELECT p.*, c.nome AS cliente_nome 
        FROM pedidos p 
        LEFT JOIN clientes c ON p.cliente_id = c.id 
        ORDER BY COALESCE(p.data_pedido, p.id) DESC"; 
$stmt = $pdo->query($sql);
$pedidos_brutos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Agrupa os pedidos pela data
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Admin - Pedidos</title>
    <style>
        /* ==========================================
           CSS COMPUTADOR (DESKTOP)
           ========================================== */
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
        /* Área de Conteúdo Principal (Desktop) */
.main-content, .content {
    flex: 1;
    margin-left: 250px; /* IMPORTANTE: Empurra o conteúdo para a direita da barra lateral */
    padding: 30px;
    overflow-y: auto;
    box-sizing: border-box;
}
        .header-top { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #eaeaea; padding-bottom: 15px; margin-bottom: 15px; }
        .header-top h2 { margin: 0; color: #444; font-size: 22px; }
        
        /* Filtros */
        .filtros-container { display: flex; gap: 15px; margin-bottom: 20px; background: white; padding: 15px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.02); }
        .filtros-container select { padding: 10px; border-radius: 4px; border: 1px solid #ccc; font-size: 14px; flex: 1; outline: none; }
        .filtros-container select:focus { border-color: #009b3a; }

        /* Tabela Desktop */
        table { width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px; }
        th { background-color: #009b3a; color: white; padding: 15px; text-align: left; font-weight: 600; font-size: 14px; text-transform: uppercase; }
        td { padding: 15px; border-bottom: 1px solid #f0f0f0; font-size: 14px; color: #555; vertical-align: middle; }
        tr:hover { background-color: #f9f9f9; }
        
        /* Cabeçalho de Data na Tabela */
        .linha-data td { background-color: #e8f5e9; font-weight: bold; color: #007a2e; font-size: 15px; text-align: center; padding: 10px; border-bottom: 2px solid #c8e6c9; }

        /* Badges de Status */
        .status { padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: bold; color: white; display: inline-block; text-align: center; min-width: 90px; }
        .st-pendente { background: #f39c12; }
        .st-separacao { background: #3498db; }
        .st-concluido { background: #2ecc71; }
        .st-cancelado { background: #e74c3c; }

        .badge-tipo { padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: bold; background: #eee; color: #555; }
        .tp-retirada { background: #e0f7fa; color: #00838f; border: 1px solid #b2ebf2; }
        .tp-entrega { background: #f3e5f5; color: #6a1b9a; border: 1px solid #e1bee7; }

        /* Botão Ação */
        .btn-acao { background: #f1c40f; color: #fff; border: none; padding: 8px 15px; border-radius: 4px; cursor: pointer; text-decoration: none; font-size: 13px; font-weight: bold; transition: 0.3s; }
        .btn-acao:hover { background: #f39c12; }

        /* Modal Styles */
        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); display: none; justify-content: center; align-items: center; z-index: 1000; padding: 15px; }
        .modal-content { background: white; width: 100%; max-width: 600px; border-radius: 8px; padding: 25px; max-height: 90vh; overflow-y: auto; position: relative; box-shadow: 0 5px 25px rgba(0,0,0,0.2); }
        .fechar-modal { position: absolute; top: 15px; right: 20px; font-size: 28px; cursor: pointer; color: #999; font-weight: bold; transition: 0.2s; }
        .fechar-modal:hover { color: #333; }
        
        .modal-sessao { border: 1px solid #eee; padding: 15px; border-radius: 6px; margin-bottom: 15px; background: #fafafa; }
        .modal-sessao h4 { margin-top: 0; margin-bottom: 10px; color: #009b3a; font-size: 16px; border-bottom: 1px solid #ddd; padding-bottom: 5px; }
        .modal-sessao p { margin: 5px 0; font-size: 14px; }
        
        .tabela-itens { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .tabela-itens th, .tabela-itens td { padding: 8px; border-bottom: 1px solid #eee; font-size: 13px; text-align: left; }
        .tabela-itens th { background: #f0f0f0; color: #333; }
        
        .totais-pedido { text-align: right; margin-top: 15px; font-size: 14px; }
        .totais-pedido span { display: inline-block; width: 120px; font-weight: bold; color: #333; }

        /* ==========================================
           ADAPTAÇÃO MÓVEL CORRIGIDA (TELEMÓVEIS)
           ========================================== */
        @media (max-width: 768px) {
            body { flex-direction: column; height: auto; display: flex; padding: 0; }
            
            /* Sidebar vira cabeçalho superior fixo */
            .sidebar { position: relative; width: 100%; height: auto; flex-direction: row; flex-wrap: wrap; justify-content: center; padding-top: 15px; z-index: 100; display: flex; }
            .sidebar h2 { width: 100%; padding: 5px 0 15px 0; margin: 0; font-size: 20px; text-align: center; }
            
            /* Botões do Menu no Topo (Lado a Lado) */
            .sidebar > a.menu-item { flex: 1; min-width: 25%; text-align: center; padding: 12px 2px; font-size: 11px; border-left: none !important; border-bottom: 3px solid transparent; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: block; box-sizing: border-box; }
            .sidebar > a.menu-item.active { border-bottom: 3px solid #f1c40f; background-color: #007a2e; }
            
            /* Botões Loja e Sair na base do menu verde */
            .sidebar-bottom { width: 100%; display: flex; flex-direction: row; margin-top: 0; }
            .sidebar-bottom .menu-item { flex: 1; font-size: 13px; padding: 12px; font-weight: bold; text-align: center; border-top: none; border-bottom: none; display: block; }
            
            /* Ajuste de margens do conteúdo */
            .main-content { padding: 15px; margin-left: 0; width: 100%; box-sizing: border-box; }
            
            /* Filtros Mobile */
            .filtros-container { flex-direction: column; gap: 10px; }
            .filtros-container select { width: 100%; }

            /* TABELA DE PEDIDOS NO MODO MOBILE */
            table thead { display: none; }
            table, tbody, tr, td { display: block; width: 100%; box-sizing: border-box; }
            
            /* Cabeçalho da data */
            .linha-data td { background-color: #e8f5e9; border-radius: 8px; margin-bottom: 10px; padding: 12px; font-size: 14px; text-align: center; border: none; }

            /* Estilo do cartão de pedido igual ao de clientes */
            .linha-pedido { background-color: #ffffff; margin-bottom: 15px; border-radius: 8px; border: 1px solid #ddd; box-shadow: 0 2px 5px rgba(0,0,0,0.05); padding: 12px; }
            .linha-pedido td { display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid #f1f1f1; font-size: 14px; text-align: right; }
            .linha-pedido td:last-child { border-bottom: none; justify-content: flex-end; margin-top: 5px; }
            .linha-pedido td::before { content: attr(data-label); font-weight: bold; color: #666; font-size: 12px; text-transform: uppercase; text-align: left; }
        }
    </style>
</head>
<body>

    <!-- Menu Lateral / Cabeçalho Mobile -->
   <!-- Menu Lateral / Cabeçalho Mobile -->
    <div class="sidebar">
        <h2>Painel Admin</h2>
        <a href="index.php" class="menu-item active">🛒 Pedidos</a>
        <a href="clientes.php" class="menu-item">👥 Clientes</a>
        <a href="editor_estoque.php" class="menu-item">📦 Gestão</a>
        <a href="estoque.php" class="menu-item">⚡ Contagem</a>
        
        <div class="sidebar-bottom">
            <a href="../index.html" target="_blank" class="menu-item">Ir para a Loja ↗</a>
            <a href="login.php?sair=true" class="menu-item menu-logout">Sair / Logout</a>
        </div>
    </div>

    <!-- Área de Conteúdo -->
    <div class="main-content">
        <div class="header-top">
            <h2>Gestão de Pedidos</h2>
            <div style="font-size: 14px; color: #666; text-align: right;">
                Olá, <strong><?php echo htmlspecialchars($_SESSION['admin_nome'] ?? 'Admin'); ?></strong><br>
                Total de Pedidos: <strong><?php echo count($pedidos_brutos); ?></strong>
            </div>
        </div>

        <!-- Filtros -->
        <div class="filtros-container">
            <select id="filtro-status" onchange="filtrarPedidos()">
                <option value="todos">Todos os Status (Pagos e Pendentes)</option>
                <option value="pago">Apenas Pagos / Aprovados</option>
                <option value="pendente">Apenas Pendentes (Não Pagos)</option>
                <option value="cancelado">Apenas Cancelados</option>
            </select>

            <select id="filtro-tipo" onchange="filtrarPedidos()">
                <option value="todos">Todas as Modalidades</option>
                <option value="entrega">Apenas Delivery (Entrega)</option>
                <option value="retirada">Apenas Retirada no Balcão</option>
            </select>
        </div>

        <!-- Tabelas por Data -->
        <div id="container-pedidos">
            <?php if (count($pedidos_por_data) > 0): ?>
                <table id="tabela-pedidos">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Cliente</th>
                            <th>Modo</th>
                            <th>Pagamento / Status</th>
                            <th>Total</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    
                    <?php foreach ($pedidos_por_data as $data => $pedidos_do_dia): ?>
                        <tbody class="grupo-data">
                            <!-- Cabeçalho da Data -->
                            <tr class="linha-data">
                                <td colspan="6">📅 Pedidos do dia <?php echo $data; ?></td>
                            </tr>
                            
                            <!-- Pedidos do dia -->
                            <?php foreach ($pedidos_do_dia as $p): 
                                // Lógica para cores e atributos de filtro
                                $st = strtolower($p['status']);
                                $end = strtolower($p['endereco_entrega']);
                                
                                // Categoria de Status (Pago vs Pendente)
                                $is_pago = (strpos($st, 'separ') !== false || strpos($st, 'aprovado') !== false || strpos($st, 'conclu') !== false) ? 'pago' : ($st === 'cancelado' ? 'cancelado' : 'pendente');
                                
                                // Categoria de Entrega (Retirada vs Delivery)
                                $is_retirada = (strpos($end, 'balcão') !== false || strpos($end, 'retirar') !== false) ? 'retirada' : 'entrega';
                                
                                // Classes Visuais
                                $classe_st = 'st-pendente';
                                if($is_pago === 'pago') $classe_st = 'st-separacao';
                                if(strpos($st, 'conclu') !== false || strpos($st, 'entregue') !== false) $classe_st = 'st-concluido';
                                if($is_pago === 'cancelado') $classe_st = 'st-cancelado';

                                $classe_tp = $is_retirada === 'retirada' ? 'tp-retirada' : 'tp-entrega';
                                $texto_tp = $is_retirada === 'retirada' ? '🏪 Balcão' : '🚚 Entrega';
                            ?>
                          <tr class="linha-pedido" data-status="<?php echo $is_pago; ?>" data-tipo="<?php echo $is_retirada; ?>">
                                <td data-label="ID" style="font-weight: bold;">#<?php echo $p['id']; ?></td>
                                <td data-label="CLIENTE">
                                    <strong><?php echo htmlspecialchars($p['cliente_nome'] ?: 'Cliente Anônimo'); ?></strong><br>
                                    <span style="font-size: 12px; color: #888;"><?php echo date('H:i', strtotime($p['data_pedido'] ?? $p['criado_em'] ?? 'now')); ?></span>
                                </td>
                                <td data-label="MODO"><span class="badge-tipo <?php echo $classe_tp; ?>"><?php echo $texto_tp; ?></span></td>
                                <td data-label="STATUS">
                                    <div style="font-size: 12px; margin-bottom: 5px; color: #555;"><?php echo htmlspecialchars($p['metodo_pagamento']); ?></div>
                                    <span class="status <?php echo $classe_st; ?>"><?php echo htmlspecialchars($p['status']); ?></span>
                                </td>
                                <td data-label="TOTAL" style="font-weight: bold; color: #2ecc71;">R$ <?php echo number_format($p['total'], 2, ',', '.'); ?></td>
                                <td data-label="AÇÕES">
                                    <button class="btn-acao" onclick="abrirModalPedido(<?php echo $p['id']; ?>)">👁️ Ver Detalhes</button>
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

    <!-- MODAL DE DETALHES DO PEDIDO -->
    <div class="modal-overlay" id="modal-pedido">
        <div class="modal-content">
            <span class="fechar-modal" onclick="fecharModal()">&times;</span>
            <h3 style="margin-top: 0; color: #009b3a; font-size: 24px; border-bottom: 2px solid #eee; padding-bottom: 10px;">
                Pedido <span id="md-id-pedido"></span>
                <span id="md-status" class="status" style="float: right; margin-top: 4px;"></span>
            </h3>
            
            <div id="loading-modal" style="text-align: center; padding: 20px; color: #666;">Carregando informações do pedido...</div>
            
            <div id="conteudo-modal" style="display: none;">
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
                    <h4>💳 Pagamento e Valores</h4>
                    <p><strong>Método:</strong> <span id="md-pagamento"></span></p>
                    
                    <table class="tabela-itens">
                        <thead>
                            <tr>
                                <th>Produto</th>
                                <th>Qtd</th>
                                <th>V. Unitário</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody id="md-lista-itens">
                            <!-- Injetado via JS -->
                        </tbody>
                    </table>

                    <div class="totais-pedido">
                        <p>Subtotal: <span style="font-weight: normal;">R$ <span id="md-subtotal"></span></span></p>
                        <p style="color: #e74c3c;">Desconto: <span style="font-weight: normal;">- R$ <span id="md-desconto"></span></span></p>
                        <p style="font-size: 18px; color: #2ecc71;">TOTAL: <span>R$ <span id="md-total"></span></span></p>
                    </div>
                </div>
                
                <div style="text-align: center; margin-top: 15px;">
                    <a id="btn-whatsapp-cliente" href="#" target="_blank" style="background: #25d366; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; font-weight: bold; display: inline-block;">Falar com Cliente no WhatsApp</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // FILTRAGEM DINÂMICA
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
                
                // Se nenhum pedido desse dia passar no filtro, esconde o cabeçalho da data
                const linhaData = grupo.querySelector('.linha-data');
                if (linhaData) {
                    linhaData.style.display = (linhasVisiveis > 0) ? '' : 'none';
                }
            });
        }

        // FUNÇÕES DO MODAL AJAX
        function abrirModalPedido(idPedido) {
            const modal = document.getElementById('modal-pedido');
            const loading = document.getElementById('loading-modal');
            const conteudo = document.getElementById('conteudo-modal');
            
            modal.style.display = 'flex';
            loading.style.display = 'block';
            conteudo.style.display = 'none';
            
            fetch(`pedidos.php?acao=detalhes&id=${idPedido}`)
                .then(res => res.json())
                .then(data => {
                    if (data.sucesso) {
                        const p = data.pedido;
                        
                        // Formata os números
                        const formataReal = (valor) => parseFloat(valor).toFixed(2).replace('.', ',');
                        
                        document.getElementById('md-id-pedido').innerText = `#${p.id}`;
                        
                        const elStatus = document.getElementById('md-status');
                        elStatus.innerText = p.status;
                        elStatus.className = 'status'; // Reseta classes
                        const stLow = p.status.toLowerCase();
                        if(stLow.includes('separ') || stLow.includes('aprovado')) elStatus.classList.add('st-separacao');
                        else if(stLow.includes('conclu') || stLow.includes('entreg')) elStatus.classList.add('st-concluido');
                        else if(stLow.includes('cancel')) elStatus.classList.add('st-cancelado');
                        else elStatus.classList.add('st-pendente');

                        document.getElementById('md-cliente-nome').innerText = p.cliente_nome || 'Cliente Anônimo';
                        document.getElementById('md-cliente-telefone').innerText = p.cliente_telefone || 'Não informado';
                        document.getElementById('md-endereco').innerText = p.endereco_entrega;
                        document.getElementById('md-pagamento').innerText = p.metodo_pagamento;
                        
                        document.getElementById('md-subtotal').innerText = formataReal(p.subtotal);
                        document.getElementById('md-desconto').innerText = formataReal(p.desconto);
                        document.getElementById('md-total').innerText = formataReal(p.total);

                        // Gera a lista de itens
                        let htmlItens = '';
                        p.itens.forEach(item => {
                            let subItem = parseFloat(item.quantidade) * parseFloat(item.preco_unitario);
                            htmlItens += `
                                <tr>
                                    <td><strong>${item.produto_nome}</strong></td>
                                    <td>${item.quantidade}x</td>
                                    <td>R$ ${formataReal(item.preco_unitario)}</td>
                                    <td><strong>R$ ${formataReal(subItem)}</strong></td>
                                </tr>
                            `;
                        });
                        document.getElementById('md-lista-itens').innerHTML = htmlItens;

                        // Configura o botão do WhatsApp
                        const btnWhats = document.getElementById('btn-whatsapp-cliente');
                        if (p.cliente_telefone) {
                            let foneNum = p.cliente_telefone.replace(/\D/g, ''); // Remove caracteres não numéricos
                            if (foneNum.length === 11 || foneNum.length === 10) foneNum = '55' + foneNum; // Adiciona DDI Brasil se não tiver
                            btnWhats.href = `https://wa.me/${foneNum}?text=Olá ${p.cliente_nome}! Referente ao seu pedido #${p.id} no Planeta Pet...`;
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

        function fecharModal() {
            document.getElementById('modal-pedido').style.display = 'none';
        }

        // Fechar clicando fora do modal
        window.onclick = function(event) {
            const modal = document.getElementById('modal-pedido');
            if (event.target === modal) {
                fecharModal();
            }
        }
    </script>
</body>
</html>