// =======================================================
// CATÁLOGO DE PRODUTOS PLANETA PET
// =======================================================

const numeroWhatsApp = "5573982560240";
let categoriaAtual = 'PaginaInicial'; 
let products = [];
let carrinho = [];
let cupomAplicado = null;
let freteGratisAtivo = false; // Substitui a variável descontoPercentual antiga
const TAXA_ENTREGA_PADRAO = 7.00; // tornar dinamico dps, de acordo com o endereço

function carregarProdutosDoBanco() {
    fetch('api_produtos.php')
        .then(resposta => {
            if (!resposta.ok) throw new Error('Erro ao ligar ao servidor');
            return resposta.json();
        })
        .then(dados => {
            products = dados;
            renderizarMenuNavegacaoDinamico(); // <--- Adicionado aqui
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
    const btnPerfil = document.getElementById('btn-perfil-topo') || document.getElementById('btn-perfil');
    const spanNome = document.getElementById('nome-usuario-topo');

    if (clienteSalvo && btnPerfil && spanNome) {
        const cliente = JSON.parse(clienteSalvo);
        // Pega apenas o primeiro nome do usuário
        const primeiroNome = cliente.nome.split(' ')[0];
        
        // Atualiza o texto do botão com o nome do usuário
        spanNome.innerText = primeiroNome;
        
        // Altera o destino do clique para a página da conta
        btnPerfil.href = 'minha_conta.html';
        btnPerfil.title = 'Gerenciar Minha Conta e Pedidos';
    }
})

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

    // 1. Tela Inicial
    if (categoriaAtual === 'PaginaInicial' && filterText === "") {
        if (secaoHome) secaoHome.style.display = 'block';
        if (secaoCatalogo) secaoCatalogo.style.display = 'none';
        if (carouselSection) carouselSection.style.display = 'block';
        if (mostruarioInfinito) mostruarioInfinito.style.display = 'block';

        const produtosDestaque = products.filter(p => p.highlight === true || p.highlight === 1 || p.highlight === "1");
        if (destaquesContainer && produtosDestaque.length > 0) {
            produtosDestaque.forEach(product => {
                destaquesContainer.innerHTML += criarCardProduto(product);
            });
        }
        return; 
    }

    // 2. Tela de Catálogo
    if (secaoHome) secaoHome.style.display = 'none';
    if (secaoCatalogo) secaoCatalogo.style.display = 'block';
    if (carouselSection) carouselSection.style.display = 'none';
    if (mostruarioInfinito) mostruarioInfinito.style.display = 'none';

    // Filtra por Aba / Categoria
    let produtosVisiveis = products.filter(product => {
        const abaDoProduto = product.aba || 'Geral';
        return (categoriaAtual === 'Todas') || (abaDoProduto === categoriaAtual);
    });

    // DINÂMICO: Descobre automaticamente todas as marcas/categorias presentes nos produtos filtrados
    const categoriasDinamicas = [...new Set(produtosVisiveis.map(p => p.category).filter(Boolean))].sort();

    categoriasDinamicas.forEach(categoria => {
        const produtosDaCategoria = produtosVisiveis.filter(p => p.category === categoria);
        if (produtosDaCategoria.length > 0) {
            const catBlock = document.createElement('div');
            catBlock.className = 'category-block';
            catBlock.id = `cat-block-${categoria.replace(/[^a-zA-Z0-9]/g, '-')}`;
            catBlock.innerHTML = `<h3 class="category-title">${categoria}</h3>`;

            const grid = document.createElement('div');
            grid.className = 'products-grid';

            produtosDaCategoria.forEach(product => {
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

function renderizarMenuNavegacaoDinamico() {
    const listaAbasContainer = document.querySelector('.lista-abas');
    if (!listaAbasContainer || !products || products.length === 0) return;

    // 1. Descobre todas as Abas cadastradas no banco de forma única
    const abasExistentes = [...new Set(products.map(p => p.aba || 'Geral').filter(Boolean))].sort();

    // Inicia com o botão "Ver Todos"
    let htmlMenu = `
        <li class="item-aba-todas">
            <a href="#" onclick="filtrarCategoria('Todas', this); fecharDropdownsMobile(); return false;">
                📦 Ver Todos os Produtos
            </a>
        </li>
    `;

    // 2. Constrói o HTML de cada Aba e suas Subcategorias/Marcas
    abasExistentes.forEach(aba => {
        const produtosDaAba = products.filter(p => (p.aba || 'Geral') === aba);
        const marcasDaAba = [...new Set(produtosDaAba.map(p => p.category).filter(Boolean))].sort();

        const abaEscapada = aba.replace(/'/g, "\\'");

        htmlMenu += `
            <li class="item-aba-has-sub" data-aba="${aba}">
                <div class="aba-header">
                    <a href="#" class="link-aba-title" onclick="filtrarCategoria('${abaEscapada}', this); fecharDropdownsMobile(); return false;">${aba}</a>
                    <span class="seta-sub" onclick="toggleSubmenuMobile(this, event)">▸</span>
                </div>
                <div class="dropdown-menu-nivel2">
        `;

        if (marcasDaAba.length > 0) {
            marcasDaAba.forEach(marca => {
                const marcaEscapada = marca.replace(/'/g, "\\'");
                htmlMenu += `<a href="#" onclick="filtrarCategoriaEMarca('${abaEscapada}', '${marcaEscapada}'); fecharDropdownsMobile(); return false;">${marca}</a>`;
            });
        } else {
            htmlMenu += `<span style="padding: 8px 15px; color: #888; font-size: 12px; display: block;">Todas as opções</span>`;
        }

        htmlMenu += `
                </div>
            </li>
        `;
    });

    listaAbasContainer.innerHTML = htmlMenu;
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
        <div class="product-card" style="${opacidadeCard}" onclick="abrirModalProduto(${product.id})">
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
           <div class="mostruario-card" style="${opacidade}" onclick="abrirModalProduto(${product.id})">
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

function abrirModalProduto(id) {
    const product = products.find(p => p.id == id);
    if (!product) return;

    const imagemOriginal = product.image || product.img || 'default.png';
    const imgPath = (imagemOriginal.startsWith('http://') || imagemOriginal.startsWith('https://')) ? imagemOriginal : `img/${imagemOriginal}`;
    const nome = product.name;
    const preco = parseFloat(product.price);
    const estoque = parseInt(product.estoque) || 0;

    document.getElementById('modal-img').src = imgPath;
    document.getElementById('modal-titulo').innerText = nome;
    document.getElementById('modal-preco').innerText = 'R$ ' + preco.toFixed(2).replace('.', ',');

    const divDetalhes = document.getElementById('modal-detalhes');
    const pPeso = document.getElementById('modal-peso');
    const pSabor = document.getElementById('modal-sabor');
    const pIndicacoes = document.getElementById('modal-indicacoes');
    const pCaracteristicas = document.getElementById('modal-caracteristicas');

    let temAlgumDetalhe = false;

    if (product.peso_quantidade && String(product.peso_quantidade).trim() !== '') {
        let pesoTexto = String(product.peso_quantidade).trim();
        pPeso.querySelector('span').innerText = pesoTexto;
        pPeso.style.display = 'block';
        temAlgumDetalhe = true;
    } else {
        pPeso.style.display = 'none';
    }
    if (product.sabor && product.sabor.trim() !== '') {
        pSabor.querySelector('span').innerText = product.sabor;
        pSabor.style.display = 'block';
        temAlgumDetalhe = true;
    } else {
        pSabor.style.display = 'none';
    }

    if (product.indicacoes && product.indicacoes.trim() !== '') {
        pIndicacoes.querySelector('span').innerText = product.indicacoes;
        pIndicacoes.style.display = 'block';
        temAlgumDetalhe = true;
    } else {
        pIndicacoes.style.display = 'none';
    }

    if (product.caracteristicas && product.caracteristicas.trim() !== '') {
        pCaracteristicas.querySelector('span').innerText = product.caracteristicas;
        pCaracteristicas.style.display = 'block';
        temAlgumDetalhe = true;
    } else {
        pCaracteristicas.style.display = 'none';
    }

    divDetalhes.style.display = temAlgumDetalhe ? 'block' : 'none';

    const modalEstoque = document.getElementById('modal-estoque');
    const containerBotoes = document.getElementById('modal-botoes-container');
    const nomeSeguro = nome.replace(/'/g, "\\'");
    containerBotoes.innerHTML = '';

    if (estoque > 0) {
        if (modalEstoque) { modalEstoque.innerHTML = `📦 ${estoque} un. disponíveis`; modalEstoque.style.color = '#2e8b57'; }
        const linkWhatsapp = `https://wa.me/${numeroWhatsApp}?text=${encodeURIComponent(`Olá! Tenho uma dúvida sobre o produto "${nome}".`)}`;
        
        containerBotoes.innerHTML = `
            <div class="botoes-acao-card">
                <button class="btn-comprar-card" onclick="adicionarAoCarrinho('${nomeSeguro}', ${preco}, ${estoque}, '${imgPath}'); fecharModalProduto();">Comprar</button>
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
    // Esconde todas as etapas
    document.getElementById('checkout-etapa-1').style.display = 'none';
    document.getElementById('checkout-etapa-2').style.display = 'none';
    document.getElementById('checkout-etapa-3').style.display = 'none';
    
    // Mostra a etapa selecionada
    document.getElementById('checkout-etapa-' + etapa).style.display = 'block';

    // Dispara as funções de carregamento específicas de cada etapa
    if (etapa === 2) {
        carregarEnderecosCliente(); // Carrega os endereços ou a opção de retirada no balcão
    } else if (etapa === 3) {
        montarResumoPedido(); // Monta o resumo com produtos, frete, descontos e endereço escolhido
    }

    // Atualiza a barra de progresso e os emblemas visuais
    const barraFill = document.getElementById('checkout-progress-fill');
    const badge1 = document.getElementById('step-indicator-1');
    const badge2 = document.getElementById('step-indicator-2');
    const badge3 = document.getElementById('step-indicator-3');

    if (badge1) badge1.classList.remove('ativo');
    if (badge2) badge2.classList.remove('ativo');
    if (badge3) badge3.classList.remove('ativo');

    if (etapa === 1) {
        if (barraFill) barraFill.style.width = '33%';
        if (badge1) badge1.classList.add('ativo');
    } else if (etapa === 2) {
        if (barraFill) barraFill.style.width = '66%';
        if (badge1) badge1.classList.add('ativo');
        if (badge2) badge2.classList.add('ativo');
    } else if (etapa === 3) {
        if (barraFill) barraFill.style.width = '100%';
        if (badge1) badge1.classList.add('ativo');
        if (badge2) badge2.classList.add('ativo');
        if (badge3) badge3.classList.add('ativo');
    }
}

function aplicarCupom() {
    const codigo = document.getElementById('input-cupom').value.trim().toUpperCase();
    const msg = document.getElementById('mensagem-cupom');
    
    // Lista de cupons que dão frete grátis
    const cuponsFreteGratis = ["FRETEGRATIS", "PLANETAOFF"];

    if (cuponsFreteGratis.includes(codigo)) {
        freteGratisAtivo = true;
        cupomAplicado = codigo;
        msg.style.color = "#2e8b57";
        msg.innerText = `Cupom "${codigo}" aplicado! Frete Grátis ativado.`;
        mostrarNotificacao(`Frete Grátis aplicado com sucesso!`, "sucesso");
    } else {
        freteGratisAtivo = false;
        cupomAplicado = null;
        msg.style.color = "#e74c3c";
        msg.innerText = "Cupom inválido ou expirado.";
        mostrarNotificacao("Cupom inválido ou expirado.", "erro");
    }
    
    atualizarInterfaceCarrinho();
    montarResumoPedido(); // Atualiza os valores da Etapa 3 imediatamente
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

    // Mostra selo de Frete Grátis na Etapa 1 se o cupom estiver ativo
    if (freteGratisAtivo && linhaDesconto) {
        linhaDesconto.style.display = 'block';
        linhaDesconto.innerHTML = `<span style="color:#2e8b57; font-weight: bold;">🎁 Cupom de Frete Grátis Ativado!</span>`;
    } else if (linhaDesconto) {
        linhaDesconto.style.display = 'none';
    }

    if (totalDisplay) totalDisplay.innerText = subtotal.toFixed(2).replace('.', ',');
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

    // CORREÇÃO: Calcula o subtotal sem depender de variáveis inexistentes
    const subtotal = carrinho.reduce((acc, item) => acc + (item.preco * item.quantidade), 0);
    const permiteEntrega = subtotal >= 50;

    const cliente = JSON.parse(clienteSalvo);
    
    fetch(`api_enderecos.php?acao=listar&cliente_id=${cliente.id}`)
        .then(res => res.json())
        .then(data => {
            containerEnderecos.innerHTML = '<p style="margin: 0 0 12px 0; font-weight: bold; color: #333;">Como deseja receber o seu pedido?</p>';
            
            if (!permiteEntrega) {
                containerEnderecos.innerHTML += `
                    <div style="background: #fff3e5; padding: 10px; border-radius: 6px; font-size: 13px; text-align: center; margin-bottom: 12px; border: 1px solid #ffa903; color: #d35400;">
                        ⚠️ Pedidos abaixo de R$ 50,00 estão disponíveis <strong>apenas para retirada no balcão</strong>.
                    </div>
                `;
            }

            const temEnderecos = (data.sucesso && data.enderecos && data.enderecos.length > 0);
            const checkBalcao = (!temEnderecos || !permiteEntrega) ? 'checked' : '';

            containerEnderecos.innerHTML += `
                <div style="margin-bottom: 12px; background: #eef7f2; padding: 10px; border-radius: 6px; border: 1px solid #bce0c8;">
                    <label style="cursor: pointer; display: flex; align-items: flex-start; gap: 8px; margin: 0;">
                        <input type="radio" name="endereco_selecionado" value="Retirar no balcão" ${checkBalcao} style="margin-top: 3px; accent-color: var(--primaria);"> 
                        <span><strong>🏪 Retirar no balcão</strong><br><span style="color:#555; font-size:12px;">Passe na nossa loja para retirar o seu pedido sem taxas.</span></span>
                    </label>
                </div>
            `;

            if (temEnderecos) {
                data.enderecos.forEach((end, index) => {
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

// ----------------------------------------------------
// NOVA FUNÇÃO: Montar Resumo de Pedido (Com Taxa e Descontos)
// ----------------------------------------------------
function montarResumoPedido() {
    const container = document.getElementById('resumo-pedido');
    if (!container) return;
    
    const radioSelecionado = document.querySelector('input[name="endereco_selecionado"]:checked');
    let enderecoFinal = radioSelecionado ? radioSelecionado.value : "Balcão / Retirada";

    // 1. Calcula a taxa inicial
    let taxaFrete = (enderecoFinal === "Retirar no balcão" || enderecoFinal === "Balcão / Retirada") ? 0.00 : TAXA_ENTREGA_PADRAO;
    
    // 2. Zera a taxa se o cupom estiver ativo
    let freteCortesia = false;
    if (freteGratisAtivo && taxaFrete > 0) {
        taxaFrete = 0.00;
        freteCortesia = true;
    }

    let subtotal = 0;
    let htmlItens = '<ul style="padding-left: 20px; margin: 10px 0; color: #444; font-size: 14px;">';
    
    carrinho.forEach(item => {
        let subItem = item.preco * item.quantidade;
        htmlItens += `<li style="margin-bottom: 4px;"><strong>${item.quantidade}x</strong> ${item.nome} - R$ ${subItem.toFixed(2).replace('.', ',')}</li>`;
        subtotal += subItem;
    });
    htmlItens += '</ul>';

    // Total agora é apenas Subtotal + Frete (que será zero se o cupom for usado)
    let totalFinal = subtotal + taxaFrete;

    let resumoHtml = `
        <h3 style="color: #009b3a; margin-top: 0; font-size: 18px; font-family: 'Chewy', cursive; letter-spacing: 1px;">Resumo da Compra</h3>
        ${htmlItens}
        <hr style="border: 0; border-top: 1px dashed #dcdcdc; margin: 10px 0;">
        <p style="margin: 5px 0; font-size: 14px; color: #555;">
            <strong>Entrega em:</strong> <span style="color:#333;">${enderecoFinal}</span>
        </p>

        <div style="font-size: 14px; color: #444; margin-top: 10px; line-height: 1.6;">
            <div style="display: flex; justify-content: space-between;">
                <span>Subtotal dos Produtos:</span>
                <span>R$ ${subtotal.toFixed(2).replace('.', ',')}</span>
            </div>`;

    if (freteCortesia) {
        resumoHtml += `
            <div style="display: flex; justify-content: space-between; color: #2e8b57; font-weight: bold;">
                <span>Taxa de Entrega (Frete):</span>
                <span>Grátis (Cupom)</span>
            </div>`;
    } else {
        resumoHtml += `
            <div style="display: flex; justify-content: space-between;">
                <span>Taxa de Entrega (Frete):</span>
                <span>+ R$ ${taxaFrete.toFixed(2).replace('.', ',')}</span>
            </div>`;
    }

    resumoHtml += `
        </div>
        <hr style="border: 0; border-top: 1px solid #fae1cc; margin: 10px 0;">
        <div style="display: flex; justify-content: space-between; align-items: center; font-size: 18px; font-weight: bold; color: #009b3a;">
            <span>Total a Pagar:</span>
            <span>R$ ${totalFinal.toFixed(2).replace('.', ',')}</span>
        </div>
    `;

    container.innerHTML = resumoHtml;
}

function mudarMomentoPagamento(momento) {
    const blocoAgora = document.getElementById('opcoes-pagar-agora');
    const blocoEntrega = document.getElementById('opcoes-pagar-entrega');
    const containerCartao = document.getElementById('container-cartao-checkout');

    if (containerCartao) containerCartao.style.display = 'none';

    document.querySelectorAll('input[name="metodo_especifico"]').forEach(el => el.checked = false);

    if (momento === 'agora') {
        if (blocoAgora) blocoAgora.style.display = 'block';
        if (blocoEntrega) blocoEntrega.style.display = 'none';
    } else if (momento === 'entrega') {
        if (blocoAgora) blocoAgora.style.display = 'none';
        if (blocoEntrega) blocoEntrega.style.display = 'block';
    }
}

function verificarSeQuerCartaoSalvo(mostrar) {
    const containerCartao = document.getElementById('container-cartao-checkout');
    if (!containerCartao) return;
    
    if (mostrar) {
        containerCartao.style.display = 'block';
        carregarCartoesNoCheckout();
    } else {
        containerCartao.style.display = 'none';
    }
}

function carregarCartoesNoCheckout() {
    const clienteSalvo = localStorage.getItem('clienteLogado');
    const selectCartao = document.getElementById('select-cartao-salvo');
    
    if (!clienteSalvo || !selectCartao) return;
    
    const cliente = JSON.parse(clienteSalvo);
    const cartoes = JSON.parse(localStorage.getItem(`cartoes_cliente_${cliente.id}`)) || [];
    
    selectCartao.innerHTML = '<option value="">Selecione um cartão cadastrado...</option>';
    
    cartoes.forEach((cartao, index) => {
        const finalCartao = cartao.numero.slice(-4);
        const option = document.createElement('option');
        option.value = index;
        option.text = `💳 Cartão ${cartao.bandeira} (Final ${finalCartao}) - ${cartao.nome}`;
        selectCartao.appendChild(option);
    });
}

function toggleFormNovoCartaoCheckout(e) {
    e.preventDefault();
    const form = document.getElementById('form-novo-cartao-checkout');
    if (form) form.style.display = form.style.display === 'none' ? 'block' : 'none';
}

function salvarCartaoDiretoCheckout() {
    const clienteSalvo = localStorage.getItem('clienteLogado');
    if (!clienteSalvo) return;
    const cliente = JSON.parse(clienteSalvo);

    const numero = document.getElementById('checkout-cartao-numero').value.trim();
    const nome = document.getElementById('checkout-cartao-nome').value.trim();
    const validade = document.getElementById('checkout-cartao-validade').value.trim();
    const bandeira = document.getElementById('checkout-cartao-bandeira').value;

    if (numero.length < 19 || !nome || validade.length < 5) {
        mostrarNotificacao("Preencha todos os dados do cartão corretamente.", "aviso");
        return;
    }

    const cartoes = JSON.parse(localStorage.getItem(`cartoes_cliente_${cliente.id}`)) || [];
    cartoes.push({ numero, nome, validade, bandeira });
    localStorage.setItem(`cartoes_cliente_${cliente.id}`, JSON.stringify(cartoes));
    
    mostrarNotificacao("Cartão salvo com sucesso!", "sucesso");
    
    document.querySelectorAll('#form-novo-cartao-checkout input').forEach(input => input.value = '');
    const formNovo = document.getElementById('form-novo-cartao-checkout');
    if (formNovo) formNovo.style.display = 'none';

    carregarCartoesNoCheckout();
    const selectCartao = document.getElementById('select-cartao-salvo');
    if (selectCartao) selectCartao.selectedIndex = cartoes.length;
}

let linkWhatsappFinalizado = ""; 
let pedidoAtualId = null;

// ----------------------------------------------------
// NOVA FUNÇÃO: Finalizar Pedido Computando as Variáveis Corretas
// ----------------------------------------------------
function finalizarPedidoFinal() {
    if (carrinho.length === 0) { mostrarNotificacao("O seu carrinho está vazio.", "aviso"); return; }

    const radioSelecionado = document.querySelector('input[name="endereco_selecionado"]:checked');
    let enderecoFinal = radioSelecionado ? radioSelecionado.value : "Balcão / Retirada";

    const radioMomento = document.querySelector('input[name="momento_pagamento"]:checked');
    const radioMetodo = document.querySelector('input[name="metodo_especifico"]:checked');

    if (!radioMomento || !radioMetodo) {
        mostrarNotificacao("Selecione o momento e a forma de pagamento.", "aviso");
        return;
    }

   let pagamentoDescricao = "";
    if (radioMomento.value === 'agora') {
        if (radioMetodo.value === 'PIX') {
            pagamentoDescricao = "Pagar Agora: PIX";
        }
    } else {
        const nomesMetodos = { 'Dinheiro_Entrega': 'Dinheiro', 'Cartao_Maquininha': 'Maquininha', 'Pix_Entrega': 'PIX (Na Entrega)' };
        pagamentoDescricao = `Pagar na Entrega: ${nomesMetodos[radioMetodo.value]}`;
    }

    const observacoes = document.getElementById('cliente-obs') ? document.getElementById('cliente-obs').value.trim() : '';
    
  // NOVA MATEMÁTICA PARA FRETE GRÁTIS
    const subtotal = carrinho.reduce((acc, item) => acc + (item.preco * item.quantidade), 0);
    
    let taxaFrete = (enderecoFinal === "Retirar no balcão" || enderecoFinal === "Balcão / Retirada") ? 0.00 : TAXA_ENTREGA_PADRAO;
    if (freteGratisAtivo) taxaFrete = 0.00; // Cupom zera o frete
    
    const valorDesconto = 0.00; // Como o desconto é no frete, o desconto bruto de produtos é zero
    let totalCalculado = subtotal + taxaFrete;
    if(totalCalculado < 0) totalCalculado = 0;

    const clienteSalvo = localStorage.getItem('clienteLogado');
    const dadosCliente = clienteSalvo ? JSON.parse(clienteSalvo) : { id: 1, nome: "Anônimo", telefone: "", cpf: "00000000000" };

    const pacotePedido = {
        cliente: { id: dadosCliente.id, nome: dadosCliente.nome, telefone: dadosCliente.telefone, cpf: dadosCliente.cpf, endereco: enderecoFinal, pagamento: pagamentoDescricao },
        carrinho: carrinho, 
        subtotal: subtotal, 
        valor_frete: taxaFrete, 
        desconto: valorDesconto, 
        total: totalCalculado
    };

    const btnConfirmar = document.querySelector('#checkout-etapa-3 button:last-child');
    if (btnConfirmar) { btnConfirmar.innerText = "Processando..."; btnConfirmar.disabled = true; }

    fetch('api_pedidos.php?acao=criar', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(pacotePedido) })
    .then(response => response.json())
    .then(data => {
        if (btnConfirmar) { btnConfirmar.innerText = "Confirmar e Enviar Pedido"; btnConfirmar.disabled = false; }

        if (data.sucesso) {
            pedidoAtualId = data.pedido_id;

            let textoWhats = `*NOVO PEDIDO (Planeta Pet)* - Nº ${data.pedido_id}%0A%0A*Cliente:* ${dadosCliente.nome}%0A*Endereço:* ${enderecoFinal}%0A*Pagamento:* ${pagamentoDescricao}%0A`;
            if (observacoes) textoWhats += `*Obs:* ${encodeURIComponent(observacoes)}%0A`;
            textoWhats += `%0A*Itens:*%0A`;
            carrinho.forEach(item => { textoWhats += `- ${item.quantidade}x ${item.nome} (R$ ${item.preco.toFixed(2)})%0A`; });
            textoWhats += `----------%0A`;
            textoWhats += `Subtotal: R$ ${subtotal.toFixed(2)}%0A`;
            if(taxaFrete > 0) textoWhats += `Frete: R$ ${taxaFrete.toFixed(2)}%0A`;
            if(valorDesconto > 0) textoWhats += `Desconto: - R$ ${valorDesconto.toFixed(2)}%0A`;
            textoWhats += `*TOTAL FINAL: R$ ${totalCalculado.toFixed(2)}*%0A`;

            linkWhatsappFinalizado = `https://wa.me/${numeroWhatsApp}?text=${textoWhats}`;

            if (data.pagamento && data.pagamento.tipo === 'PIX') {
                document.getElementById('checkout-etapa-3').style.display = 'none';
                document.getElementById('checkout-etapa-4').style.display = 'block';
                
                document.getElementById('codigo-pix-input').value = data.pagamento.pix_copia_cola;
                document.getElementById('qr-code-pix').src = `https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=${encodeURIComponent(data.pagamento.pix_copia_cola)}`;
                
                document.getElementById('btn-whatsapp-pix').onclick = function() {
                    limparCarrinhoAposCompra();
                    window.open(linkWhatsappFinalizado, '_blank');
                    fecharCarrinho();
                };
                mostrarNotificacao("Escaneie o QR Code ou copie a chave para pagar.", "sucesso");
            } 
            else {
                limparCarrinhoAposCompra();
                mostrarNotificacao("Pedido finalizado com sucesso!", "sucesso");
                fecharCarrinho();
                setTimeout(() => { window.open(linkWhatsappFinalizado, '_blank'); }, 800);
            }
        } else { 
            mostrarNotificacao("Erro: " + (data.erro || "Desconhecido"), "erro"); 
        }
    })
    .catch(erro => {
        if (btnConfirmar) { btnConfirmar.innerText = "Confirmar e Enviar Pedido"; btnConfirmar.disabled = false; }
        mostrarNotificacao("Erro de comunicação com o servidor.", "erro");
    });
}

function limparCarrinhoAposCompra() {
    carrinho = []; 
    cupomAplicado = null; 
    descontoPercentual = 0;
    localStorage.removeItem('carrinhoPlanetaPet');
    atualizarInterfaceCarrinho();
}

function cancelarPedidoPix() {
    if (!pedidoAtualId) {
        fecharCarrinho();
        return;
    }

    if (confirm("Deseja realmente cancelar este pedido?")) {
        fetch('api_pedidos.php?acao=cancelar', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ pedido_id: pedidoAtualId })
        })
        .then(res => res.json())
        .then(data => {
            if (data.sucesso) {
                mostrarNotificacao("Pedido cancelado com sucesso.", "aviso");
            }
        })
        .catch(err => console.error("Erro ao cancelar:", err))
        .finally(() => {
            pedidoAtualId = null;
            document.getElementById('checkout-etapa-4').style.display = 'none';
            document.getElementById('checkout-etapa-3').style.display = 'block';
            fecharCarrinho(); 
        });
    }
}

function copiarCodigoPix() {
    const inputPix = document.getElementById('codigo-pix-input');
    const btnCopiar = document.getElementById('btn-copiar-pix');
    
    inputPix.select();
    inputPix.setSelectionRange(0, 99999);

    navigator.clipboard.writeText(inputPix.value).then(() => {
        btnCopiar.innerText = "Copiado!";
        btnCopiar.style.background = "#25d366";
        mostrarNotificacao("Código Pix copiado!", "sucesso");
        
        setTimeout(() => {
            btnCopiar.innerText = "Copiar";
            btnCopiar.style.background = "#ffa903";
        }, 3000);
    }).catch(err => {
        mostrarNotificacao("Erro ao copiar o código.", "erro");
    });
}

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

    if (!email || !senha) { 
        mostrarNotificacao("Insira o seu e-mail e senha.", "aviso"); 
        return; 
    }

    fetch('api_auth.php?acao=login', {
        method: 'POST', 
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email, senha })
    })
    .then(res => res.json())
    .then(data => {
        if (data.sucesso) {
            mostrarNotificacao(`Bem-vindo, ${data.cliente.nome}!`, "sucesso");
            localStorage.setItem('clienteLogado', JSON.stringify(data.cliente));
            
            // Atualiza imediatamente o botão do topo
            const spanNome = document.getElementById('nome-usuario-topo');
            const btnPerfil = document.getElementById('btn-perfil-topo') || document.getElementById('btn-perfil');
            
            if (spanNome && btnPerfil) {
                spanNome.innerText = data.cliente.nome.split(' ')[0];
                btnPerfil.href = 'minha_conta.html';
            }

            fecharAuthModal();
            abrirCarrinho();
            avancarParaEtapa(2); 
        } else { 
            mostrarNotificacao(data.erro, "erro"); 
        }
    })
    .catch(err => console.error(err));
}
function mascararCPF(valor) {
    let v = valor.replace(/\D/g, '');
    if (v.length > 11) v = v.substring(0, 11);
    v = v.replace(/(\d{3})(\d)/, '$1.$2');
    v = v.replace(/(\d{3})(\d)/, '$1.$2');
    v = v.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
    return v;
}

function validarCPF(cpf) {
    cpf = cpf.replace(/\D/g, '');
    if (cpf.length !== 11 || /^(\d)\1{10}$/.test(cpf)) return false;

    let soma = 0;
    for (let i = 0; i < 9; i++) {
        soma += parseInt(cpf.charAt(i)) * (10 - i);
    }
    let resto = (soma * 10) % 11;
    if (resto === 10 || resto === 11) resto = 0;
    if (resto !== parseInt(cpf.charAt(9))) return false;

    soma = 0;
    for (let i = 0; i < 10; i++) {
        soma += parseInt(cpf.charAt(i)) * (11 - i);
    }
    resto = (soma * 10) % 11;
    if (resto === 10 || resto === 11) resto = 0;
    if (resto !== parseInt(cpf.charAt(10))) return false;

    return true;
}

document.addEventListener("DOMContentLoaded", function() {
    const camposCpf = document.querySelectorAll('input[id*="cpf"]');
    camposCpf.forEach(input => {
        input.addEventListener('input', function(e) {
            e.target.value = mascararCPF(e.target.value);
        });
    });
});

function fazerCadastroModal() {
    const nome = document.getElementById('nome-cad-modal').value.trim();
    const telefone = document.getElementById('tel-cad-modal').value.trim();
    const email = document.getElementById('email-cad-modal').value.trim();
    const senha = document.getElementById('senha-cad-modal').value.trim();
    const cpfInput = document.getElementById('cpf-cad-modal');
    const cpf = cpfInput ? cpfInput.value.trim() : '';

    if (!nome || !email || !senha || !cpf) { 
        mostrarNotificacao("Preencha todos os campos obrigatórios.", "aviso"); 
        return; 
    }

    if (!validarCPF(cpf)) {
        mostrarNotificacao("CPF inválido. Verifique os números digitados.", "erro");
        return;
    }

    fetch('api_auth.php?acao=cadastrar', {
        method: 'POST', 
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ nome, telefone, email, senha, cpf })
    }).then(res => res.json()).then(data => {
        if (data.sucesso) {
            mostrarNotificacao("Conta criada! Faça login para continuar.", "sucesso");
            alternarAbaAuth('login');
        } else { 
            mostrarNotificacao(data.erro, "erro"); 
        }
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

function mostrarNotificacao(mensagem, tipo = 'sucesso') {
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `toast-msg ${tipo}`;
    
    let icone = '✅';
    if (tipo === 'erro') icone = '❌';
    if (tipo === 'aviso') icone = '⚠️';

    toast.innerHTML = `<span>${icone}</span> <span>${mensagem}</span>`;
    container.appendChild(toast);

    setTimeout(() => { toast.classList.add('show'); }, 10);

    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => { toast.remove(); }, 400); 
    }, 3000);
}

document.addEventListener("DOMContentLoaded", function() {
    const inputCep = document.getElementById('end-cep');
    
    if (inputCep) {
        inputCep.addEventListener('blur', function() {
            let cep = this.value.replace(/\D/g, ''); 

            if (cep.length === 8) {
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

function popularSubmenusCategorias() {
    if (!products || products.length === 0) return;

    const mapaAbas = {
        'Rações': 'sub-Rações',
        'Petiscos': 'sub-Petiscos',
        'Produtos para Aves': 'sub-Aves',
        'Medicamentos Pets': 'sub-Medicamentos',
        'Higiene': 'sub-Higiene',
        'Acessórios para Pets': 'sub-Acessórios',
        'Produtos para Humanos': 'sub-ParaDonos'
    };

    Object.keys(mapaAbas).forEach(abaKey => {
        const containerId = mapaAbas[abaKey];
        const container = document.getElementById(containerId);
        if (!container) return;

        const produtosDaAba = products.filter(p => (p.aba || 'Rações') === abaKey);
        const marcasUnicas = [...new Set(produtosDaAba.map(p => p.category).filter(Boolean))].sort();

        if (marcasUnicas.length === 0) {
            container.innerHTML = '<span style="padding: 8px 15px; color: #888; font-size: 12px; display: block;">Todas as marcas</span>';
            return;
        }

        let html = '';
        marcasUnicas.forEach(marca => {
            const marcaEscapada = marca.replace(/'/g, "\\'");
            const abaEscapada = abaKey.replace(/'/g, "\\'");
            html += `<a href="#" onclick="filtrarCategoriaEMarca('${abaEscapada}', '${marcaEscapada}'); fecharDropdownsMobile(); return false;">${marca}</a>`;
        });

        container.innerHTML = html;
    });
}

function filtrarCategoriaEMarca(abaEscolhida, marcaEscolhida) {
    categoriaAtual = abaEscolhida;

    const btnTodos = document.getElementById('btn-todos');
    const botoes = document.querySelectorAll('.btn-categoria');
    botoes.forEach(btn => btn.classList.remove('ativo'));
    if (btnTodos) btnTodos.classList.add('ativo');

    const barraPesquisa = document.getElementById('search-bar');
    if (barraPesquisa) barraPesquisa.value = "";

    renderProducts();

    setTimeout(() => {
        const catBlockId = `cat-block-${marcaEscolhida.replace(/[^a-zA-Z0-9]/g, '-')}`;
        const targetElement = document.getElementById(catBlockId);
        if (targetElement) {
            targetElement.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }, 150);
}

function toggleSubmenuMobile(setaElement, event) {
    event.stopPropagation();
    event.preventDefault();
    const itemParent = setaElement.closest('.item-aba-has-sub');
    if (itemParent) {
        itemParent.classList.toggle('aberto');
    }
}

function fecharDropdownsMobile() {
    const mainDropdown = document.querySelector('.dropdown-item-main');
    if (mainDropdown) mainDropdown.classList.remove('aberto');

    const abasAbertas = document.querySelectorAll('.item-aba-has-sub.aberto');
    abasAbertas.forEach(aba => aba.classList.remove('aberto'));
}

document.addEventListener('DOMContentLoaded', function() {
    const btnTrigger = document.querySelector('.btn-dropdown-trigger');
    const mainDropdown = document.querySelector('.dropdown-item-main');

    if (btnTrigger && mainDropdown) {
        btnTrigger.addEventListener('click', function(e) {
            if (window.innerWidth <= 768) {
                mainDropdown.classList.toggle('aberto');
            }
        });
    }

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.dropdown-item-main')) {
            fecharDropdownsMobile();
        }
    });
});