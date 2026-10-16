// =======================================================
// CATÁLOGO DE PRODUTOS PLANETA PET
// =======================================================

const numeroWhatsApp = "5573982560240";
let categoriaAtual = 'PaginaInicial'; 
let products = [];
let carrinho = [];
let cupomAplicado = null;
let descontoPercentual = 0;

function carregarProdutosDoBanco() {
    fetch('api_produtos.php')
        .then(resposta => {
            if (!resposta.ok) throw new Error('Erro ao ligar ao servidor');
            return resposta.json();
        })
        .then(dados => {
            products = dados;
            renderProducts();
            iniciarMostruarioAleatorio();
            recuperarCarrinho();
        })
        .catch(erro => {
            console.error('Falha ao carregar o catálogo:', erro);
            document.getElementById('catalog').innerHTML = '<p style="text-align:center;">Erro ao carregar os produtos. Tente recarregar a página.</p>';
        });
}

carregarProdutosDoBanco();

document.addEventListener("DOMContentLoaded", function() {
    const clienteSalvo = localStorage.getItem('clienteLogado');
    const btnPerfil = document.getElementById('btn-perfil');
    const spanNome = document.getElementById('nome-usuario-topo');

    if (clienteSalvo && btnPerfil && spanNome) {
        const cliente = JSON.parse(clienteSalvo);
        const primeiroNome = cliente.nome.split(' ')[0];
        spanNome.innerText = primeiroNome;
        btnPerfil.href = 'minha_conta.html';
        btnPerfil.title = 'Gerir Minha Conta e Pedidos';
    }
});

function filtrarCategoria(categoriaEscolhida, botaoClicado) {
    categoriaAtual = categoriaEscolhida;
    const botoes = document.querySelectorAll('.btn-categoria');
    botoes.forEach(btn => btn.classList.remove('ativo'));
    if (botaoClicado) botaoClicado.classList.add('ativo');

    const barraPesquisa = document.getElementById('search-bar');
    if (barraPesquisa && categoriaEscolhida !== 'Todas') barraPesquisa.value = "";

    const textoBusca = barraPesquisa ? barraPesquisa.value : "";
    renderProducts(textoBusca);
}

function renderProducts(filterText = "") {
    const catalogContainer = document.getElementById('catalog');
    const carouselContainer = document.getElementById('carousel');
    const carouselSection = document.querySelector('.carousel-section');
    const mostruarioInfinito = document.querySelector('.mostruario-section');
    const destaquesContainer = document.getElementById('produtos-destaque');
    const secaoHome = document.getElementById('secao-home'); 
    const secaoCatalogo = document.getElementById('secao-catalogo'); 

    if (!catalogContainer) return;

    catalogContainer.innerHTML = "";
    if (carouselContainer) carouselContainer.innerHTML = "";
    if (destaquesContainer) destaquesContainer.innerHTML = "";

    if (categoriaAtual === 'PaginaInicial' && filterText === "") {
        if (secaoHome) secaoHome.style.display = 'block';
        if (secaoCatalogo) secaoCatalogo.style.display = 'none';
        if (carouselSection) carouselSection.style.display = 'block';
        if (mostruarioInfinito) mostruarioInfinito.style.display = 'block';

        const produtosDestaque = products.filter(p => p.highlight === true);
        if (destaquesContainer && produtosDestaque.length > 0) {
            produtosDestaque.forEach(product => {
                destaquesContainer.innerHTML += criarCardProduto(product);
            });
        }
        return; 
    }

    if (secaoHome) secaoHome.style.display = 'none';
    if (secaoCatalogo) secaoCatalogo.style.display = 'block';
    if (carouselSection) carouselSection.style.display = 'none';
    if (mostruarioInfinito) mostruarioInfinito.style.display = 'none';

    let produtosVisiveis = products.filter(product => {
        const abaDoProduto = product.aba || 'Rações';
        return (categoriaAtual === 'Todas') || (abaDoProduto === categoriaAtual);
    });

    const marcasOrdem = [
        "Xerife", "Foster", "Destak", "Gran Plus", "Quatree", "Quali day", "Billy Dog & Cat", "Nature",
        "Alcanis", "Ammy dog", "Pitty", "Vittamax", "Quartz", "Faisca", "Snow", "Garf",
        "Whiskas", "Receita especial", "Evolute", "Bone", "Sachês", "Petiscos",
        "Para donos", "Temperos", "Doces", "Suplementos", "Medicamentos", "Inseticidas",
        "Sementes", "Ração para aves", "Acessórios para aves", "Acessórios", "Casas e camas", 
        "Comedor", "Brinquedos", "Coleiras e guias", "Enforcador de metal", "Shampoos", 
        "Anti-xixi/coco", "Produtos de limpeza", "Perfumes"
    ];

    marcasOrdem.forEach(marca => {
        const produtosDaMarca = produtosVisiveis.filter(p => p.category === marca);
        if (produtosDaMarca.length > 0) {
            const catBlock = document.createElement('div');
            catBlock.className = 'category-block';
            catBlock.innerHTML = `<h3 class="category-title">${marca}</h3>`;

            const grid = document.createElement('div');
            grid.className = 'products-grid';

            produtosDaMarca.forEach(product => {
                grid.innerHTML += criarCardProduto(product);
            });

            catBlock.appendChild(grid);
            catalogContainer.appendChild(catBlock);
        }
    });

    if (catalogContainer.innerHTML === "") {
        catalogContainer.innerHTML = "<p style='text-align:center; padding: 20px; font-size: 18px; color: #666;'>Nenhum produto encontrado nesta secção.</p>";
    }
}

function criarCardProduto(product) {
    const imagemOriginal = product.image || product.img || 'default.png';
    const imgPath = (imagemOriginal.startsWith('http://') || imagemOriginal.startsWith('https://'))
        ? imagemOriginal : `img/${imagemOriginal}`;
    const nomeSeguro = product.name.replace(/'/g, "\\'");
    const estoque = parseInt(product.estoque) || 0;
    const unidade = product.unidade_venda || 'un';

    let badgeEstoque = '';
    let blocoBotoes = '';
    let opacidadeCard = '';

    if (estoque > 0) {
        badgeEstoque = `<div style="color: #2e8b57; font-size: 13px; margin: 5px 0; font-weight: bold; text-align: center;">📦 ${estoque} ${unidade}. disponíveis</div>`;
        const linkWhatsapp = `https://wa.me/${numeroWhatsApp}?text=${encodeURIComponent(`Olá! Tenho uma dúvida sobre o produto "${product.name}".`)}`;
        blocoBotoes = `
            <div class="botoes-acao-card">
                <button class="btn-comprar-card" onclick="adicionarAoCarrinho('${nomeSeguro}', ${product.price}, ${estoque}, '${imgPath}')">Comprar</button>
                <a href="${linkWhatsapp}" target="_blank" class="btn-whatsapp-card" title="Tirar Dúvidas">💬</a>
            </div>
        `;
    } else {
        badgeEstoque = `<div style="color: #e74c3c; font-size: 13px; margin: 5px 0; font-weight: bold; text-align: center;">❌ Em falta</div>`;
        opacidadeCard = 'opacity: 0.65;';
        const linkWhatsapp = `https://wa.me/${numeroWhatsApp}?text=${encodeURIComponent(`Olá! Vi no site que o produto "${product.name}" está em falta. Têm previsão de chegada?`)}`;
        blocoBotoes = `<a href="${linkWhatsapp}" target="_blank" class="btn-whatsapp-produto" style="background: #7f8c8d; text-align: center; display: block; width: 100%;">Avise-me</a>`;
    }

    return `
        <div class="product-card" style="${opacidadeCard}" onclick="abrirModalProduto('${imgPath}', '${nomeSeguro}', ${product.price}, ${estoque})">
            <img src="${imgPath}" alt="${product.name}" loading="lazy" onerror="this.onerror=null; this.src='img/Logo.png'">
            <div class="product-title">${product.name}</div>
            ${badgeEstoque}
            <div class="rodape-produto" onclick="event.stopPropagation()">
                <div class="product-price">R$ ${product.price.toFixed(2).replace('.', ',')}</div>
                ${blocoBotoes}
            </div>
        </div>
    `;
}

function iniciarMostruarioAleatorio() {
    const track = document.getElementById('mostruario-track');
    if (!track || typeof products === 'undefined') return;

    let itensAleatorios = [...products].sort(() => Math.random() - 0.5);
    itensAleatorios = [...itensAleatorios, ...itensAleatorios];

    track.innerHTML = itensAleatorios.map(product => {
        const imagemOriginal = product.image || product.img || 'default.png';
        const imgPath = (imagemOriginal.startsWith('http://') || imagemOriginal.startsWith('https://')) ? imagemOriginal : `img/${imagemOriginal}`;
        const nomeSeguro = product.name.replace(/'/g, "\\'");
        const estoque = parseInt(product.estoque) || 0;
        const opacidade = estoque > 0 ? '' : 'opacity: 0.65;';
        const avisoFalta = estoque > 0 ? '' : '<div style="color: #e74c3c; font-size: 11px; font-weight:bold; margin-top:3px; text-align:center;">❌ Em falta</div>';

        return `
            <div class="mostruario-card" style="${opacidade}" onclick="abrirModalProduto('${imgPath}', '${nomeSeguro}', ${product.price}, ${estoque})">
                <img src="${imgPath}" loading="lazy" alt="${product.name}" onerror="this.onerror=null; this.src='img/Logo.png'" draggable="false">
                <h4>${product.name}</h4>
                <p style="margin-bottom: 2px;">R$ ${product.price.toFixed(2).replace('.', ',')}</p>
                ${avisoFalta}
            </div>
        `;
    }).join('');

    let isDragging = false; let isPaused = false; let startX; let scrollLeft; let velocidadeAutoScroll = 0.6;
    function autoScroll() {
        if (!isPaused && !isDragging) {
            track.scrollLeft += velocidadeAutoScroll;
            if (track.scrollLeft >= (track.scrollWidth / 2)) track.scrollLeft = 0;
        }
        requestAnimationFrame(autoScroll);
    }
    autoScroll();

    track.addEventListener('mouseenter', () => { isPaused = true; });
    track.addEventListener('mouseleave', () => { isPaused = false; isDragging = false; track.classList.remove('active'); });
    track.addEventListener('mousedown', (e) => {
        isDragging = true; track.classList.add('active');
        startX = e.pageX - track.offsetLeft; scrollLeft = track.scrollLeft;
    });
    track.addEventListener('mouseup', () => { isDragging = false; track.classList.remove('active'); });
    track.addEventListener('mousemove', (e) => {
        if (!isDragging) return; e.preventDefault();
        const x = e.pageX - track.offsetLeft; const walk = (x - startX) * 2;
        track.scrollLeft = scrollLeft - walk;
    });
}

function abrirModalProduto(imagem, nome, preco, estoque = 1) {
    document.getElementById('modal-img').src = imagem;
    document.getElementById('modal-titulo').innerText = nome;
    document.getElementById('modal-preco').innerText = 'R$ ' + preco.toFixed(2).replace('.', ',');

    const modalEstoque = document.getElementById('modal-estoque');
    const containerBotoes = document.getElementById('modal-botoes-container');
    const nomeSeguro = nome.replace(/'/g, "\\'");
    containerBotoes.innerHTML = '';

    if (estoque > 0) {
        if (modalEstoque) { modalEstoque.innerHTML = `📦 ${estoque} un. disponíveis`; modalEstoque.style.color = '#2e8b57'; }
        const linkWhatsapp = `https://wa.me/${numeroWhatsApp}?text=${encodeURIComponent(`Olá! Tenho uma dúvida sobre o produto "${nome}".`)}`;
        
        containerBotoes.innerHTML = `
            <div class="botoes-acao-card">
                <button class="btn-comprar-card" onclick="adicionarAoCarrinho('${nomeSeguro}', ${preco}, ${estoque}, '${imagem}'); fecharModalProduto();">Comprar</button>
                <a href="${linkWhatsapp}" target="_blank" class="btn-whatsapp-card" title="Tirar Dúvidas">💬</a>
            </div>
        `;
    } else {
        if (modalEstoque) { modalEstoque.innerHTML = `❌ Em falta`; modalEstoque.style.color = '#e74c3c'; }
        const linkWhatsapp = `https://wa.me/${numeroWhatsApp}?text=${encodeURIComponent(`Olá! Vi no site que o produto "${nome}" está em falta. Têm previsão de chegada?`)}`;
        containerBotoes.innerHTML = `<a href="${linkWhatsapp}" target="_blank" class="btn-whatsapp-produto" style="background: #7f8c8d; text-align: center; display: block; width: 100%;">Avise-me</a>`;
    }
    document.getElementById('produto-modal').classList.add('ativo');
}

function fecharModalProduto() {
    document.getElementById('produto-modal').classList.remove('ativo');
}

const barraPesquisa = document.getElementById('search-bar');
if (barraPesquisa) {
    let timeoutBusca;
    barraPesquisa.addEventListener('input', (e) => {
        if (categoriaAtual === 'PaginaInicial' && e.target.value !== "") categoriaAtual = 'Todas';
        const termo = e.target.value;
        clearTimeout(timeoutBusca);
        timeoutBusca = setTimeout(() => {
            fetch(`api_produtos.php?busca=${encodeURIComponent(termo)}`)
                .then(resposta => resposta.json())
                .then(dados => { products = dados; renderProducts(); })
                .catch(erro => console.error("Erro na busca inteligente:", erro));
        }, 300); 
    });
}

// =======================================================
// LÓGICA DO CARRINHO (ETAPAS E INTEGRAÇÃO)
// =======================================================

function adicionarAoCarrinho(nome, preco, estoque, imagem = 'img/default.png') {
    if (estoque <= 0) { 
        mostrarNotificacao("Este produto encontra-se esgotado.", "erro"); 
        return; 
    }
    
    const itemExistente = carrinho.find(item => item.nome === nome);
    if (itemExistente) {
        if (itemExistente.quantidade < estoque) { 
            itemExistente.quantidade++; 
        } else { 
            mostrarNotificacao("Quantidade máxima em stock atingida para este item.", "aviso"); 
            return; 
        }
    } else {
        carrinho.push({ nome: nome, preco: preco, quantidade: 1, img: imagem });
    }
    
    salvarCarrinho();
    atualizarInterfaceCarrinho();
    mostrarNotificacao(`<strong>${nome}</strong> adicionado ao carrinho!`, "sucesso");
}

function removerDoCarrinho(index) {
    carrinho.splice(index, 1);
    salvarCarrinho();
    atualizarInterfaceCarrinho();
}

// --- FUNÇÕES DE PERSISTÊNCIA DO CARRINHO ---
function salvarCarrinho() {
    localStorage.setItem('carrinhoPlanetaPet', JSON.stringify(carrinho));
}

function recuperarCarrinho() {
    const carrinhoSalvo = localStorage.getItem('carrinhoPlanetaPet');
    
    if (carrinhoSalvo) {
        let carrinhoTemporario = JSON.parse(carrinhoSalvo);
        carrinho = []; 

        carrinhoTemporario.forEach(itemSalvo => {
            const produtoAtual = products.find(p => p.name.replace(/'/g, "\\'") === itemSalvo.nome || p.name === itemSalvo.nome);
            
            if (produtoAtual) {
                const estoqueDisponivel = parseInt(produtoAtual.estoque) || 0;
                
                if (estoqueDisponivel > 0) {
                    let quantidadeValida = Math.min(itemSalvo.quantidade, estoqueDisponivel);
                    
                    carrinho.push({
                        nome: itemSalvo.nome,
                        preco: parseFloat(produtoAtual.price), 
                        quantidade: quantidadeValida,
                        img: itemSalvo.img || 'img/default.png'
                    });
                }
            }
        });
        
        salvarCarrinho(); 
        atualizarInterfaceCarrinho(); 
    }
}

function abrirCarrinho() {
    const modal = document.getElementById('carrinho-modal');
    const avisoLogin = document.getElementById('container-aviso-login');
    const saudacao = document.getElementById('container-saudacao');
    
    if (modal) {
        modal.classList.add('ativo');
        avancarParaEtapa(1);
        atualizarInterfaceCarrinho();

        const clienteSalvo = localStorage.getItem('clienteLogado');
        if (clienteSalvo) {
            const cliente = JSON.parse(clienteSalvo);
            if (avisoLogin) avisoLogin.style.display = 'none';
            if (saudacao) {
                saudacao.style.display = 'block';
                saudacao.innerHTML = `🛒 Olá, <span style="color:#008b1f;">${cliente.nome}</span>! Pronto para finalizar?`;
            }
        } else {
            if (avisoLogin) avisoLogin.style.display = 'block';
            if (saudacao) saudacao.style.display = 'none';
        }
    }
}

function fecharCarrinho() {
    const modal = document.getElementById('carrinho-modal');
    if (modal) modal.classList.remove('ativo');
}

function avancarParaEtapa(etapa) {
    if (etapa === 2 && carrinho.length === 0) { 
        mostrarNotificacao("Adicione produtos antes de avançar.", "aviso"); 
        return; 
    }
    
    // BLOQUEIO INTELIGENTE: Pede login sem sair da página
    if (etapa === 2 && !localStorage.getItem('clienteLogado')) {
        mostrarNotificacao("Faça login para selecionar o endereço.", "aviso"); 
        fecharCarrinho(); 
        abrirAuthModal(); 
        return;
    }

    // NOVA REGRA: Bloqueia a Etapa 3 se o valor for menor que R$ 50 e o cliente tentar entrega
    if (etapa === 3) {
        const subtotal = carrinho.reduce((acc, item) => acc + (item.preco * item.quantidade), 0);
        const totalFinal = subtotal - (subtotal * (descontoPercentual / 100));
        const radioSelecionado = document.querySelector('input[name="endereco_selecionado"]:checked');

        if (!radioSelecionado) {
            mostrarNotificacao("Selecione uma opção de entrega ou retirada.", "aviso");
            return;
        }

        // Se NÃO for retirada no balcão e o valor for menor que 50, barra o cliente
        if (radioSelecionado.value !== "Retirar no balcão" && totalFinal < 50) {
            mostrarNotificacao("Para entregas, o pedido mínimo é de R$ 50,00.", "aviso");
            return; 
        }
    }
    
    document.getElementById('checkout-etapa-1').style.display = (etapa === 1) ? 'block' : 'none';
    document.getElementById('checkout-etapa-2').style.display = (etapa === 2) ? 'block' : 'none';
    document.getElementById('checkout-etapa-3').style.display = (etapa === 3) ? 'block' : 'none';
    
    if (etapa === 2) carregarEnderecosCliente();
    if (etapa === 3) montarResumoPedido();
}

function aplicarCupom() {
    const codigo = document.getElementById('input-cupom').value.trim().toUpperCase();
    const msg = document.getElementById('mensagem-cupom');
    const cuponsValidos = { "PLANETA10": 10 };

    if (cuponsValidos[codigo]) {
        descontoPercentual = cuponsValidos[codigo];
        cupomAplicado = codigo;
        msg.style.color = "#2e8b57";
        msg.innerText = `Cupom "${codigo}" aplicado com sucesso (${descontoPercentual}% OFF)!`;
        mostrarNotificacao(`Cupom aplicado: ${descontoPercentual}% de desconto!`, "sucesso");
    } else {
        descontoPercentual = 0;
        cupomAplicado = null;
        msg.style.color = "#e74c3c";
        msg.innerText = "Cupom inválido ou expirado.";
        mostrarNotificacao("Cupom inválido ou expirado.", "erro");
    }
    atualizarInterfaceCarrinho();
}

function atualizarInterfaceCarrinho() {
    const lista = document.getElementById('lista-carrinho');
    const contador = document.getElementById('contador-carrinho');
    const totalDisplay = document.getElementById('total-carrinho');
    const linhaDesconto = document.getElementById('linha-desconto');
    
    let subtotal = 0;
    let qtdItens = 0;

    carrinho.forEach(item => {
        subtotal += (item.preco * item.quantidade);
        qtdItens += item.quantidade;
    });

    if (contador) contador.innerText = qtdItens;

    let valorDesconto = subtotal * (descontoPercentual / 100);
    let totalFinal = subtotal - valorDesconto;

    if (lista) {
        lista.innerHTML = '';
        if (carrinho.length === 0) {
            lista.innerHTML = '<p style="text-align:center; color:#666; padding: 20px;">O seu carrinho está vazio.</p>';
        } else {
            carrinho.forEach((item, index) => {
                lista.innerHTML += `
                    <div class="item-carrinho-visual" style="display: flex; align-items: center; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #eee;">
                        <div class="item-carrinho-info" style="display: flex; align-items: center; gap: 12px; flex: 1;">
                            <img src="${item.img || 'img/default.png'}" style="width: 45px; height: 45px; object-fit: contain; border-radius: 6px; border: 1px solid #ddd;" onerror="this.src='img/Logo.png'">
                            <div style="font-size: 14px; color: #333; line-height: 1.4;">
                                <strong>${item.quantidade}x</strong> ${item.nome}
                            </div>
                        </div>
                        <div style="font-size: 14px; color: #555; text-align: right; white-space: nowrap;">
                            R$ ${(item.preco * item.quantidade).toFixed(2).replace('.', ',')} 
                            <span style="color: #e74c3c; font-weight: bold; cursor: pointer; margin-left: 10px; font-size: 16px;" onclick="removerDoCarrinho(${index})" title="Remover item">X</span>
                        </div>
                    </div>
                `;
            });
        }
    }

    if (descontoPercentual > 0 && linhaDesconto) {
        linhaDesconto.style.display = 'block';
        linhaDesconto.innerHTML = `Desconto (${descontoPercentual}%): <span style="color:#e74c3c;">- R$ ${valorDesconto.toFixed(2).replace('.', ',')}</span>`;
    } else if (linhaDesconto) {
        linhaDesconto.style.display = 'none';
    }

    if (totalDisplay) totalDisplay.innerText = totalFinal.toFixed(2).replace('.', ',');
}

function toggleFormEndereco(e) {
    if(e) e.preventDefault();
    const box = document.getElementById('box-novo-endereco');
    if(box) box.style.display = (box.style.display === 'none' || box.style.display === '') ? 'block' : 'none';
}

function carregarEnderecosCliente() {
    const containerEnderecos = document.getElementById('lista-enderecos-cliente');
    const clienteSalvo = localStorage.getItem('clienteLogado');

    if (!containerEnderecos) return;
    if (!clienteSalvo) {
        containerEnderecos.innerHTML = `<p style="color:#666; font-size:13px; text-align:center;">Faça login para ver as opções de entrega.</p>`;
        return;
    }

    // Calcula o valor do pedido para verificar a regra dos 50 reais
    const subtotal = carrinho.reduce((acc, item) => acc + (item.preco * item.quantidade), 0);
    const totalFinal = subtotal - (subtotal * (descontoPercentual / 100));
    const permiteEntrega = totalFinal >= 50;

    const cliente = JSON.parse(clienteSalvo);
    
    fetch(`api_enderecos.php?acao=listar&cliente_id=${cliente.id}`)
        .then(res => res.json())
        .then(data => {
            containerEnderecos.innerHTML = '<p style="margin: 0 0 12px 0; font-weight: bold; color: #333;">Como deseja receber o seu pedido?</p>';
            
            // Exibe aviso amarelo se a compra não atingiu R$ 50,00
            if (!permiteEntrega) {
                containerEnderecos.innerHTML += `
                    <div style="background: #fff3e5; padding: 10px; border-radius: 6px; font-size: 13px; text-align: center; margin-bottom: 12px; border: 1px solid #ffa903; color: #d35400;">
                        ⚠️ Pedidos abaixo de R$ 50,00 estão disponíveis <strong>apenas para retirada no balcão</strong>.
                    </div>
                `;
            }

            const temEnderecos = (data.sucesso && data.enderecos && data.enderecos.length > 0);
            
            // A opção de balcão já vem marcada se NÃO tiver endereços OU se NÃO permitir entrega
            const checkBalcao = (!temEnderecos || !permiteEntrega) ? 'checked' : '';

            // 1. Injeta a Opção Fixa: Retirar no balcão
            containerEnderecos.innerHTML += `
                <div style="margin-bottom: 12px; background: #eef7f2; padding: 10px; border-radius: 6px; border: 1px solid #bce0c8;">
                    <label style="cursor: pointer; display: flex; align-items: flex-start; gap: 8px; margin: 0;">
                        <input type="radio" name="endereco_selecionado" value="Retirar no balcão" ${checkBalcao} style="margin-top: 3px; accent-color: var(--primaria);"> 
                        <span><strong>🏪 Retirar no balcão</strong><br><span style="color:#555; font-size:12px;">Passe na nossa loja para retirar o seu pedido sem taxas.</span></span>
                    </label>
                </div>
            `;

            // 2. Renderiza os endereços do cliente (se existirem)
            if (temEnderecos) {
                data.enderecos.forEach((end, index) => {
                    // Se não permite entrega, bloqueia o radio (disabled) e aplica opacidade
                    const propDisabled = !permiteEntrega ? 'disabled' : '';
                    const opacidade = !permiteEntrega ? 'opacity: 0.5; cursor: not-allowed;' : 'cursor: pointer;';
                    const checkEndereco = (permiteEntrega && index === 0) ? 'checked' : ''; 
                    
                    containerEnderecos.innerHTML += `
                        <div style="margin-bottom: 8px; border-bottom: 1px solid #eee; padding-bottom: 8px; ${opacidade}">
                            <label style="${opacidade} display: flex; align-items: flex-start; gap: 8px;">
                                <input type="radio" name="endereco_selecionado" value="${end.rua}, nº ${end.numero} (${end.bairro}) - ${end.cidade}/${end.estado}" ${checkEndereco} ${propDisabled} style="margin-top: 3px; accent-color: var(--primaria);"> 
                                <span><strong>🚚 Entrega em: ${end.rua}, nº ${end.numero}</strong><br><span style="color:#666; font-size:12px;">(${end.bairro}) - ${end.cidade}/${end.estado}</span></span>
                            </label>
                            <div style="text-align: right; margin-top: -10px;">
                                <span class="btn-remover-endereco" style="color: #e74c3c; font-size: 12px; cursor: pointer; text-decoration: underline; font-weight: bold;" onclick="excluirEndereco(${end.id})">Excluir</span>
                            </div>
                        </div>
                    `;
                });
            }
        })
        .catch(err => {
            console.error("Erro ao carregar endereços:", err);
            containerEnderecos.innerHTML = '<p style="color:#e74c3c; text-align:center;">Erro ao carregar opções de entrega.</p>';
        });
}

function salvarNovoEnderecoCarrinho() {
    const clienteSalvo = localStorage.getItem('clienteLogado');
    if (!clienteSalvo) { 
        mostrarNotificacao("Precisa de iniciar sessão para salvar um endereço.", "aviso"); 
        setTimeout(() => { window.location.href = 'perfil.html'; }, 1500);
        return; 
    }
    
    const cliente = JSON.parse(clienteSalvo);
    const novoEnd = {
        cliente_id: cliente.id,
        cep: document.getElementById('end-cep').value.trim(), rua: document.getElementById('end-rua').value.trim(),
        numero: document.getElementById('end-numero').value.trim(), complemento: document.getElementById('end-complemento').value.trim(),
        bairro: document.getElementById('end-bairro').value.trim(), cidade: document.getElementById('end-cidade').value.trim(),
        estado: document.getElementById('end-estado').value.trim()
    };

    if (!novoEnd.rua || !novoEnd.numero || !novoEnd.bairro || !novoEnd.cidade) {
        mostrarNotificacao("Por favor, preencha Rua, Número, Bairro e Cidade.", "aviso"); 
        return;
    }

    fetch('api_enderecos.php?acao=cadastrar', {
        method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(novoEnd)
    }).then(res => res.json()).then(data => {
        if (data.sucesso) {
            mostrarNotificacao(data.mensagem, "sucesso");
            document.querySelectorAll('#box-novo-endereco input').forEach(input => input.value = '');
            document.getElementById('box-novo-endereco').style.display = 'none'; 
            carregarEnderecosCliente();
        } else { 
            mostrarNotificacao(data.erro, "erro"); 
        }
    }).catch(err => console.error("Erro ao guardar endereço:", err));
}

function excluirEndereco(id) {
    const cliente = JSON.parse(localStorage.getItem('clienteLogado'));
    if (confirm("Tem certeza que deseja excluir este endereço?")) {
        fetch('api_enderecos.php?acao=excluir', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: id, cliente_id: cliente.id })
        }).then(res => res.json()).then(data => {
            if (data.sucesso) {
                mostrarNotificacao("Endereço excluído com sucesso.", "sucesso");
                carregarEnderecosCliente();
            }
        });
    }
}

function montarResumoPedido() {
    const container = document.getElementById('resumo-pedido');
    if (!container) return;

    const radioSelecionado = document.querySelector('input[name="endereco_selecionado"]:checked');
    let endereco = radioSelecionado ? radioSelecionado.value : "Nenhum endereço selecionado (Retirada no Balcão)";

    let resumoHtml = `<h4 style="margin: 0 0 10px 0; color: #008b1f; font-size: 15px;">Resumo da Compra</h4>`;
    resumoHtml += `<ul style="padding-left: 20px; margin-bottom: 10px; color: #444; font-size: 13px;">`;
    
    let subtotal = 0;
    carrinho.forEach(item => {
        resumoHtml += `<li style="margin-bottom: 4px;"><strong>${item.quantidade}x</strong> ${item.nome} - R$ ${(item.preco * item.quantidade).toFixed(2).replace('.', ',')}</li>`;
        subtotal += (item.preco * item.quantidade);
    });
    resumoHtml += `</ul>`;

    let valorDesconto = subtotal * (descontoPercentual / 100);
    let totalFinal = subtotal - valorDesconto;

    resumoHtml += `<div style="border-top: 1px dashed #ccc; padding-top: 10px; margin-top: 10px;">`;
    resumoHtml += `<p style="margin: 5px 0; font-size: 13px;"><strong>Entrega em:</strong> <span style="color:#555;">${endereco}</span></p>`;
    
    if (descontoPercentual > 0) {
        resumoHtml += `<p style="margin: 5px 0; font-size: 13px; color:#e74c3c;"><strong>Desconto Aplicado:</strong> - R$ ${valorDesconto.toFixed(2).replace('.', ',')} (${descontoPercentual}% OFF)</p>`;
    }
    
    resumoHtml += `<p style="margin: 10px 0 0 0; font-size: 16px; color:#2e8b57;"><strong>Total a Pagar: R$ ${totalFinal.toFixed(2).replace('.', ',')}</strong></p>`;
    resumoHtml += `</div>`;

    container.innerHTML = resumoHtml;
}

function finalizarPedidoFinal() {
    if (carrinho.length === 0) { 
        mostrarNotificacao("O seu carrinho está vazio.", "aviso"); 
        return; 
    }

    const radioSelecionado = document.querySelector('input[name="endereco_selecionado"]:checked');
    let enderecoFinal = radioSelecionado ? radioSelecionado.value : "Balcão / Retirada";

    const pagamento = document.getElementById('cliente-pagamento').value;
    const observacoes = document.getElementById('cliente-obs').value.trim();

    const subtotal = carrinho.reduce((acc, item) => acc + (item.preco * item.quantidade), 0);
    const totalCalculado = subtotal - (subtotal * (descontoPercentual / 100));

    const clienteSalvo = localStorage.getItem('clienteLogado');
    const dadosCliente = clienteSalvo ? JSON.parse(clienteSalvo) : { id: 1, nome: "Cliente Anónimo", telefone: "Não informado" };

    const pacotePedido = {
        cliente: { id: dadosCliente.id, nome: dadosCliente.nome, telefone: dadosCliente.telefone, endereco: enderecoFinal, pagamento: pagamento },
        carrinho: carrinho, total: totalCalculado
    };

    fetch('api_pedidos.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(pacotePedido)
    }).then(response => response.json()).then(data => {
        if (data.sucesso) {
            let textoWhats = `*NOVO PEDIDO (Planeta Pet)* - Nº ${data.pedido_id}%0A%0A`;
            textoWhats += `*Cliente:* ${dadosCliente.nome}%0A*Endereço:* ${enderecoFinal}%0A*Pagamento:* ${pagamento}%0A`;
            if (cupomAplicado) textoWhats += `*Cupom Utilizado:* ${cupomAplicado} (${descontoPercentual}% OFF)%0A`;
            if (observacoes) textoWhats += `*Obs:* ${encodeURIComponent(observacoes)}%0A`;
            
            textoWhats += `%0A*Itens:*%0A`;
            carrinho.forEach(item => { textoWhats += `- ${item.quantidade}x ${item.nome} (R$ ${item.preco.toFixed(2)})%0A`; });
            textoWhats += `%0A*TOTAL: R$ ${totalCalculado.toFixed(2)}*`;
            
            carrinho = []; 
            cupomAplicado = null; 
            descontoPercentual = 0;
            
            localStorage.removeItem('carrinhoPlanetaPet');
            
            atualizarInterfaceCarrinho(); 
            fecharCarrinho();
            
            mostrarNotificacao("Pedido enviado com sucesso!", "sucesso");
            setTimeout(() => {
                window.open(`https://wa.me/${numeroWhatsApp}?text=${textoWhats}`, '_blank');
            }, 1000);
            
        } else { 
            mostrarNotificacao("Erro ao processar pedido: " + data.erro, "erro"); 
        }
    }).catch(erro => console.error("Erro crítico ao finalizar compra:", erro));
}

// =======================================================
// COOKIES E PWA
// =======================================================
document.addEventListener("DOMContentLoaded", function() {
    const cookieBanner = document.getElementById("cookie-banner");
    const btnAceitar = document.getElementById("aceitar-cookies");
    if (!localStorage.getItem("cookiesAceites") && cookieBanner) {
        setTimeout(() => { cookieBanner.classList.add("show"); }, 1000);
    }
    if (btnAceitar) {
        btnAceitar.addEventListener("click", function() {
            localStorage.setItem("cookiesAceites", "true");
            if (cookieBanner) cookieBanner.classList.remove("show");
        });
    }
});

let deferredPrompt;
const btnInstalar = document.getElementById('btn-instalar-app');
window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault(); deferredPrompt = e;
    if (btnInstalar) btnInstalar.style.display = 'inline-flex';
});

if (btnInstalar) {
    btnInstalar.addEventListener('click', async () => {
        if (deferredPrompt) {
            deferredPrompt.prompt();
            await deferredPrompt.userChoice;
            deferredPrompt = null;
            btnInstalar.style.display = 'none';
        } else {
            mostrarNotificacao('Para instalar: Toque no menu do navegador e selecione "Adicionar ao Ecrã Principal".', "aviso");
        }
    });
}
// ==========================================
// LÓGICA DO MODAL DE AUTENTICAÇÃO EXPRESSA
// ==========================================

function abrirAuthModal() {
    document.getElementById('auth-modal').classList.add('ativo');
}

function fecharAuthModal() {
    document.getElementById('auth-modal').classList.remove('ativo');
}

function alternarAbaAuth(tipo) {
    const secLogin = document.getElementById('secao-login-modal');
    const secCadastro = document.getElementById('secao-cadastro-modal');
    const tabLogin = document.getElementById('tab-login-modal');
    const tabCadastro = document.getElementById('tab-cadastro-modal');

    if (tipo === 'login') {
        secLogin.style.display = 'block'; secCadastro.style.display = 'none';
        tabLogin.style.color = 'var(--primaria)'; tabLogin.style.borderBottom = '3px solid var(--primaria)';
        tabCadastro.style.color = '#666'; tabCadastro.style.borderBottom = 'none';
    } else {
        secLogin.style.display = 'none'; secCadastro.style.display = 'block';
        tabCadastro.style.color = 'var(--primaria)'; tabCadastro.style.borderBottom = '3px solid var(--primaria)';
        tabLogin.style.color = '#666'; tabLogin.style.borderBottom = 'none';
    }
}

function fazerLoginModal() {
    const email = document.getElementById('email-login-modal').value.trim();
    const senha = document.getElementById('senha-login-modal').value.trim();

    if (!email || !senha) { mostrarNotificacao("Insira o seu e-mail e senha.", "aviso"); return; }

    fetch('api_auth.php?acao=login', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email, senha })
    }).then(res => res.json()).then(data => {
        if (data.sucesso) {
            mostrarNotificacao(`Bem-vindo, ${data.cliente.nome}!`, "sucesso");
            localStorage.setItem('clienteLogado', JSON.stringify(data.cliente));
            
            // Atualiza o nome no topo
            const spanNome = document.getElementById('nome-usuario-topo');
            const btnPerfil = document.getElementById('btn-perfil');
            if (spanNome && btnPerfil) {
                spanNome.innerText = data.cliente.nome.split(' ')[0];
                btnPerfil.href = 'minha_conta.html';
            }

            // Magia acontece aqui: fecha o login e reabre o carrinho direto na etapa 2!
            fecharAuthModal();
            abrirCarrinho();
            avancarParaEtapa(2); 
        } else { mostrarNotificacao(data.erro, "erro"); }
    }).catch(err => console.error(err));
}

function fazerCadastroModal() {
    const nome = document.getElementById('nome-cad-modal').value.trim();
    const telefone = document.getElementById('tel-cad-modal').value.trim();
    const email = document.getElementById('email-cad-modal').value.trim();
    const senha = document.getElementById('senha-cad-modal').value.trim();

    if (!nome || !email || !senha) { mostrarNotificacao("Preencha todos os campos obrigatórios.", "aviso"); return; }

    fetch('api_auth.php?acao=cadastrar', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ nome, telefone, email, senha })
    }).then(res => res.json()).then(data => {
        if (data.sucesso) {
            mostrarNotificacao("Conta criada! Faça login para continuar.", "sucesso");
            alternarAbaAuth('login');
        } else { mostrarNotificacao(data.erro, "erro"); }
    }).catch(err => console.error(err));
}

function mostrarEsqueciSenhaModal(e) {
    e.preventDefault();
    const email = prompt("Insira o e-mail cadastrado para recuperar a senha:");
    if (!email) return;

    fetch('api_auth.php?acao=recuperar', {
        method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ email })
    }).then(res => res.json()).then(data => {
        if (data.sucesso) mostrarNotificacao(data.mensagem, "sucesso");
        else mostrarNotificacao(data.erro, "erro");
    }).catch(err => console.error(err));
}
// ==========================================
// SISTEMA DE NOTIFICAÇÕES (TOAST)
// ==========================================
function mostrarNotificacao(mensagem, tipo = 'sucesso') {
    // 1. Cria o container de toasts se ele ainda não existir
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        document.body.appendChild(container);
    }

    // 2. Cria a notificação individual
    const toast = document.createElement('div');
    toast.className = `toast-msg ${tipo}`;
    
    // 3. Define um ícone automático baseado no tipo
    let icone = '✅';
    if (tipo === 'erro') icone = '❌';
    if (tipo === 'aviso') icone = '⚠️';

    toast.innerHTML = `<span>${icone}</span> <span>${mensagem}</span>`;

    // 4. Adiciona à tela
    container.appendChild(toast);

    // 5. Anima a entrada
    setTimeout(() => { toast.classList.add('show'); }, 10);

    // 6. Remove a notificação automaticamente após 3 segundos
    setTimeout(() => {
        toast.classList.remove('show');
        // Espera a animação de saída terminar para remover o elemento do HTML
        setTimeout(() => { toast.remove(); }, 400); 
    }, 3000);
}

// ==========================================
// BUSCA DE CEP AUTOMÁTICA (ViaCEP)
// ==========================================
document.addEventListener("DOMContentLoaded", function() {
    const inputCep = document.getElementById('end-cep');
    
    if (inputCep) {
        inputCep.addEventListener('blur', function() {
            // Remove qualquer traço ou ponto que o utilizador tenha digitado
            let cep = this.value.replace(/\D/g, ''); 

            if (cep.length === 8) {
                // Efeito visual de carregamento
                document.getElementById('end-rua').value = "Buscando...";
                document.getElementById('end-bairro').value = "Buscando...";
                document.getElementById('end-cidade').value = "Buscando...";
                document.getElementById('end-estado').value = "...";

                fetch(`https://viacep.com.br/ws/${cep}/json/`)
                    .then(res => res.json())
                    .then(dados => {
                        if (!dados.erro) {
                            document.getElementById('end-rua').value = dados.logradouro;
                            document.getElementById('end-bairro').value = dados.bairro;
                            document.getElementById('end-cidade').value = dados.localidade;
                            document.getElementById('end-estado').value = dados.uf;
                            
                            // Formata o input com o traço e foca no número
                            inputCep.value = cep.substring(0, 5) + '-' + cep.substring(5, 8);
                            document.getElementById('end-numero').focus(); 
                        } else {
                            mostrarNotificacao("CEP não encontrado.", "aviso");
                            limparCamposCep();
                        }
                    })
                    .catch(err => {
                        console.error("Erro ao buscar CEP:", err);
                        mostrarNotificacao("Erro ao buscar o CEP na base de dados.", "erro");
                        limparCamposCep();
                    });
            } else if (cep.length > 0) {
                mostrarNotificacao("CEP inválido. O CEP deve conter 8 dígitos.", "aviso");
                limparCamposCep();
            }
        });
    }
});

function limparCamposCep() {
    document.getElementById('end-rua').value = "";
    document.getElementById('end-bairro').value = "";
    document.getElementById('end-cidade').value = "";
    document.getElementById('end-estado').value = "";
}

window.addEventListener('appinstalled', () => { if (btnInstalar) btnInstalar.style.display = 'none'; });