// =======================================================
// CATÁLOGO DE PRODUTOS PLANETA PET
// =======================================================

const numeroWhatsApp = "5573982560240";
let categoriaAtual = document.getElementById('secao-home') ? 'PaginaInicial' : 'Todas'; 
let agruparPorPeso = false; 
let products = [];
let carrinho = [];
let cupomAplicado = null;
let freteGratisAtivo = false; 
const TAXA_ENTREGA_PADRAO = 5.00; 
let fotosModalAtuais = [];
let indiceFotoAtual = 0;

// =======================================================
// GESTÃO DE INSTALAÇÃO DO PWA (APP)
// =======================================================

let deferredPrompt = null;

window.addEventListener('beforeinstallprompt', (e) => {
    // Impede o mini-infobar padrão do navegador de aparecer automaticamente
    e.preventDefault();
    // Guarda o evento para disparar quando o usuário clicar no botão
    deferredPrompt = e;

    // Mostra o botão de instalar no topo e opcionalmente exibe o pop-up após alguns segundos
    const btnTopoInstalar = document.getElementById('btn-instalar-topo');
    if (btnTopoInstalar) {
        btnTopoInstalar.style.display = 'inline-flex';
    }

    // Exibe o pop-up personalizado automaticamente uma única vez por visita (opcional)
    if (!localStorage.getItem('appInstaladoPrompt')) {
        setTimeout(() => {
            abrirModalInstalacao();
        }, 3000); // Aparece 3 segundos após carregar a página inicial
    }
});

function escapeHtml(valor) {
    return String(valor ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));
}

function abrirModalInstalacao() {
    const modal = document.getElementById('modal-instalacao-app');
    if (modal) {
        modal.style.display = 'flex';
        modal.classList.add('ativo');
    }
}

function fecharModalInstalacao() {
    const modal = document.getElementById('modal-instalacao-app');
    if (modal) {
        modal.style.display = 'none';
        modal.classList.remove('ativo');
    }
    localStorage.setItem('appInstaladoPrompt', 'true');
}

function executarInstalacaoApp() {
    fecharModalInstalacao();

    if (deferredPrompt) {
        // Mostra o prompt nativo de instalação do navegador
        deferredPrompt.prompt();

        // Aguarda a escolha do utilizador
        deferredPrompt.userChoice.then((choiceResult) => {
            if (choiceResult.outcome === 'accepted') {
                mostrarNotificacao("Obrigado por instalar o aplicativo Planeta Pet!", "sucesso");
            } else {
                console.log('O usuário dispensou a instalação do PWA.');
            }
            deferredPrompt = null;
        });
    } else {
        // Fallback caso o navegador não suporte a instalação direta via prompt
        alert("Para instalar o app, clique no menu do seu navegador (três pontos ou partilhar) e selecione 'Adicionar ao ecrã inicial' ou 'Instalar aplicação'.");
    }
}

window.addEventListener('appinstalled', (evt) => {
    mostrarNotificacao("Aplicativo instalado com sucesso!", "sucesso");
    const btnTopoInstalar = document.getElementById('btn-instalar-topo');
    if (btnTopoInstalar) {
        btnTopoInstalar.style.display = 'none';
    }
    localStorage.setItem('appInstaladoPrompt', 'true');
});

// fim da gestão de instalação do PWA


function toggleAgrupamento() {
    const checkbox = document.getElementById('checkbox-agrupamento');
    if (checkbox) {
        agruparPorPeso = checkbox.checked;
    }
    renderProducts(); 
}

function carregarProdutosDoBanco() {
    fetch('api_produtos.php')
        .then(resposta => {
            if (!resposta.ok) throw new Error('Erro ao ligar ao servidor');
            return resposta.json();
        })
        .then(dados => {
            if (dados && Array.isArray(dados.produtos)) {
                products = dados.produtos;
            } else if (Array.isArray(dados)) {
                products = dados;
            } else {
                products = [];
            }
            
            renderizarMenuNavegacaoDinamico(); 
            renderProducts();
            iniciarMostruarioAleatorio();
            recuperarCarrinho();
        })
        .catch(erro => {
            console.error('Falha ao carregar o catálogo:', erro);
            const cat = document.getElementById('catalog');
            if (cat) cat.innerHTML = '<p style="text-align:center; color: #e74c3c;">Erro ao conectar com a base de dados. Verifique o ficheiro api_produtos.php.</p>';
        });
}

carregarProdutosDoBanco();

document.addEventListener("DOMContentLoaded", function() {
    const clienteSalvo = localStorage.getItem('clienteLogado');
    const btnPerfil = document.getElementById('btn-perfil-topo') || document.getElementById('btn-perfil');
    const spanNome = document.getElementById('nome-usuario-topo');

    if (clienteSalvo && btnPerfil && spanNome) {
        const cliente = JSON.parse(clienteSalvo);
        const primeiroNome = cliente.nome.split(' ')[0];
        spanNome.innerText = primeiroNome;
        btnPerfil.href = 'minha_conta.html';
        btnPerfil.title = 'Gerenciar Minha Conta e Pedidos';
    }
});

function filtrarCategoria(categoriaEscolhida, botaoClicado) {
    categoriaAtual = categoriaEscolhida;
    
    agruparPorPeso = false;
    const checkbox = document.getElementById('checkbox-agrupamento');
    if (checkbox) checkbox.checked = false;

    const botoes = document.querySelectorAll('.menu-principal > li > .btn-categoria');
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
    const btnAgrupamentoContainer = document.getElementById('controle-agrupamento');

    if (catalogContainer) catalogContainer.innerHTML = "";
    if (carouselContainer) carouselContainer.innerHTML = "";
    if (destaquesContainer) destaquesContainer.innerHTML = "";

    if (!Array.isArray(products) || products.length === 0) {
        if (catalogContainer && categoriaAtual !== 'PaginaInicial') {
            catalogContainer.innerHTML = `
                <div style="text-align:center; padding: 40px; background: #fff3e5; border: 1px solid #ffa903; border-radius: 8px; max-width: 600px; margin: 20px auto;">
                    <h3 style="color: #d35400;">Oops! A loja está vazia.</h3>
                    <p style="color: #555;">O ficheiro <strong>api_produtos.php</strong> não retornou nenhum produto para o JavaScript.</p>
                </div>
            `;
        }
        return;
    }

    // === LÓGICA DA PÁGINA INICIAL ===
    if (categoriaAtual === 'PaginaInicial' && filterText === "") {
        if (secaoHome) secaoHome.style.display = 'block';
        if (secaoCatalogo) secaoCatalogo.style.display = 'none';
        if (carouselSection) carouselSection.style.display = 'block';
        if (mostruarioInfinito) mostruarioInfinito.style.display = 'block';
        if (btnAgrupamentoContainer) btnAgrupamentoContainer.style.display = 'none';

        const produtosDestaque = products.filter(p => {
            const chavesDestaque = ['highlight', 'destaque', 'promocao', 'oferta', 'is_highlight'];
            for (let chave of chavesDestaque) {
                if (p[chave] == 1 || p[chave] === true || String(p[chave]).toLowerCase() === "true" || String(p[chave]).toLowerCase() === "on" || String(p[chave]).toLowerCase() === "sim") return true;
            }
            return false;
        });

        if (destaquesContainer) {
            if (produtosDestaque.length > 0) {
                produtosDestaque.forEach(product => { destaquesContainer.innerHTML += criarCardProduto(product); });
            } else {
                destaquesContainer.innerHTML = "<p style='text-align:center; width:100%; grid-column: 1 / -1; color:#666; font-size: 16px;'>Não temos promoções ativas no momento. Fique de olho, novidades em breve!</p>";
            }
        }
        return; 
    }

    // === LÓGICA DO CATÁLOGO DE PRODUTOS ===
    if (secaoHome) secaoHome.style.display = 'none';
    if (secaoCatalogo) secaoCatalogo.style.display = 'block';
    if (carouselSection) carouselSection.style.display = 'none';
    if (mostruarioInfinito) mostruarioInfinito.style.display = 'none';

    if (!catalogContainer) return;

    let produtosVisiveis = products.filter(product => {
        const abaDoProduto = product.aba || 'Geral';
        let matchCategoria = (categoriaAtual === 'Todas') || (String(abaDoProduto).trim() === String(categoriaAtual).trim());
        let matchBusca = true;
        if (filterText !== "") {
            const nomeProd = product.name || product.nome || "";
            matchBusca = String(nomeProd).toLowerCase().includes(filterText.toLowerCase());
        }
        return matchCategoria && matchBusca;
    });

    if (produtosVisiveis.length === 0) {
        catalogContainer.innerHTML = `<p style='text-align:center; padding: 30px; font-size: 18px; color: #666;'>Nenhum produto associado à aba "<strong>${escapeHtml(categoriaAtual)}</strong>".</p>`;
        return;
    }

    const visualizandoRacoes = categoriaAtual.toLowerCase().includes('raç') || categoriaAtual.toLowerCase().includes('racao');

    if (btnAgrupamentoContainer) {
        if (visualizandoRacoes) {
            btnAgrupamentoContainer.style.display = 'flex'; 
        } else {
            btnAgrupamentoContainer.style.display = 'none'; 
            agruparPorPeso = false; 
        }
    }

    let chavesAgrupamento = [];
    
    if (agruparPorPeso && visualizandoRacoes) {
        chavesAgrupamento = [...new Set(produtosVisiveis.map(p => {
            return (p.peso_quantidade && String(p.peso_quantidade).trim() !== '') ? String(p.peso_quantidade).trim() : 'Sem peso especificado';
        }))].sort((a, b) => {
            let numA = parseFloat(a.replace(/[^\d.,]/g, '').replace(',', '.')) || 0;
            let numB = parseFloat(b.replace(/[^\d.,]/g, '').replace(',', '.')) || 0;
            if (numA !== numB) return numA - numB;
            return a.localeCompare(b);
        });
    } else {
        chavesAgrupamento = [...new Set(produtosVisiveis.map(p => p.category || p.categoria || p.marca || 'Diversos').filter(Boolean))].sort();
    }

    chavesAgrupamento.forEach(chave => {
        const produtosDoGrupo = produtosVisiveis.filter(p => {
            if (agruparPorPeso && visualizandoRacoes) {
                let pPeso = (p.peso_quantidade && String(p.peso_quantidade).trim() !== '') ? String(p.peso_quantidade).trim() : 'Sem peso especificado';
                return pPeso === chave;
            } else {
                let pCat = p.category || p.categoria || p.marca || 'Diversos';
                return pCat === chave;
            }
        });

        if (produtosDoGrupo.length > 0) {
            const catBlock = document.createElement('div');
            catBlock.className = 'category-block';
            catBlock.id = `cat-block-${chave.replace(/[^a-zA-Z0-9]/g, '-')}`;
            
            let tituloBloco = (agruparPorPeso && visualizandoRacoes) ? `Peso / Volume: ${chave}` : chave;
            catBlock.innerHTML = `<h3 class="category-title">${escapeHtml(tituloBloco)}</h3>`;

            const grid = document.createElement('div');
            grid.className = 'products-grid';

            produtosDoGrupo.forEach(product => {
                grid.innerHTML += criarCardProduto(product);
            });

            catBlock.appendChild(grid);
            catalogContainer.appendChild(catBlock);
        }
    });
}

function renderizarMenuNavegacaoDinamico() {
    const listaAbasContainer = document.querySelector('.lista-abas');
    if (!listaAbasContainer || !products || products.length === 0) return;

    const abasExistentes = [...new Set(products.map(p => p.aba || 'Geral').filter(Boolean))].sort();

    let htmlMenu = ''; 

    abasExistentes.forEach(aba => {
        const produtosDaAba = products.filter(p => (p.aba || 'Geral') === aba);
        const marcasDaAba = [...new Set(produtosDaAba.map(p => p.category).filter(Boolean))].sort();
        const abaEscapada = aba.replace(/'/g, "\\'");

        htmlMenu += `
            <li class="item-aba-has-sub" data-aba="${escapeHtml(aba)}">
                <div class="aba-header" onclick="toggleSubmenuAba(this, event)">
                    <a href="#" class="link-aba-title" onclick="clicarAbaMenu('${escapeHtml(abaEscapada)}', this); return false;">${escapeHtml(aba)}</a>
                    <span class="seta-sub">▸</span>
                </div>
                <div class="dropdown-menu-nivel2">
        `;

        if (marcasDaAba.length > 0) {
            marcasDaAba.forEach(marca => {
                const marcaEscapada = marca.replace(/'/g, "\\'");
                htmlMenu += `<a href="#" onclick="filtrarCategoriaEMarca('${escapeHtml(abaEscapada)}', '${escapeHtml(marcaEscapada)}'); fecharDropdowns(); return false;">${escapeHtml(marca)}</a>`;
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

function clicarAbaMenu(abaNome, elementoLink) {
    const itemParent = elementoLink.closest('.item-aba-has-sub');
    if (itemParent) {
        const estaAberto = itemParent.classList.contains('aberto');
        
        if (!estaAberto) {
            document.querySelectorAll('.item-aba-has-sub.aberto').forEach(el => el.classList.remove('aberto'));
            itemParent.classList.add('aberto');
            return;
        }
    }
    
    filtrarCategoria(abaNome, null);
    fecharDropdowns();
}

function criarCardProduto(product) {
    const imagemOriginal = product.image || product.img || 'default.png';
    const imgPath = (imagemOriginal.startsWith('http://') || imagemOriginal.startsWith('https://'))
        ? imagemOriginal : `img/${imagemOriginal}`;
    
    const nomeDoProduto = product.name || product.nome || 'Produto Sem Nome';
    
    // O valor na base de dados (price) agora é sempre o PREÇO ORIGINAL
    const precoOriginal = parseFloat(product.price || product.preco || 0);
    const valorDesconto = parseFloat(product.desconto || 0);
    
    // Verifica se está em destaque
    const chavesDestaque = ['highlight', 'destaque', 'promocao', 'oferta', 'is_highlight'];
    let estaEmDestaque = false;
    for (let chave of chavesDestaque) {
        if (product[chave] == 1 || product[chave] === true || String(product[chave]).toLowerCase() === "true" || String(product[chave]).toLowerCase() === "on" || String(product[chave]).toLowerCase() === "sim") {
            estaEmDestaque = true;
            break;
        }
    }

    // Calcula se está em promoção e qual o preço final
    const emPromocao = estaEmDestaque && (valorDesconto > 0);
    const precoAtual = emPromocao ? (precoOriginal - valorDesconto) : precoOriginal;

    // Calcula a percentagem real para exibir na estrela
    let percentualDesconto = '';
    if (emPromocao && precoOriginal > 0) {
        const descontoPerc = Math.round((valorDesconto / precoOriginal) * 100);
        percentualDesconto = `${descontoPerc}%`;
    }

    const nomeSeguro = String(nomeDoProduto).replace(/'/g, "\\'");
    const estoque = parseInt(product.estoque) || 0;
    const unidade = product.unidade_venda || 'un';

    let badgeEstoque = '';
    let blocoBotoes = '';
    let opacidadeCard = '';

    if (estoque > 0) {
        badgeEstoque = `<div style="color: #2e8b57; font-size: 13px; margin: 3px 0; font-weight: bold; text-align: center;">📦 ${estoque} ${escapeHtml(unidade)}. disponíveis</div>`;
        const linkWhatsapp = `https://wa.me/${numeroWhatsApp}?text=${encodeURIComponent(`Olá! Tenho uma dúvida sobre o produto "${nomeDoProduto}".`)}`;
        blocoBotoes = `
            <div class="botoes-acao-card">
                <button class="btn-comprar-card" onclick="adicionarAoCarrinho('${escapeHtml(nomeSeguro)}', ${precoAtual}, ${estoque}, '${escapeHtml(imgPath)}', ${parseInt(product.id) || 0})">Comprar</button>
                <a href="${linkWhatsapp}" target="_blank" class="btn-whatsapp-card" title="Tirar Dúvidas">💬</a>
            </div>
        `;
    } else {
        badgeEstoque = `<div style="color: #e74c3c; font-size: 13px; margin: 3px 0; font-weight: bold; text-align: center;">❌ Em falta</div>`;
        opacidadeCard = 'opacity: 0.65;';
        const linkWhatsapp = `https://wa.me/${numeroWhatsApp}?text=${encodeURIComponent(`Olá! Vi no site que o produto "${nomeDoProduto}" está em falta. Têm previsão de chegada?`)}`;
        blocoBotoes = `<a href="${linkWhatsapp}" target="_blank" class="btn-whatsapp-produto" style="background: #7f8c8d; text-align: center; display: block; width: 100%;">Avise-me</a>`;
    }

    let seloPromocaoHtml = '';
    let precosHtml = '';

    if (emPromocao) {
    seloPromocaoHtml = `
        <div class="badge-promocao-estrela" title="Produto em Promoção: ${percentualDesconto} de desconto">
            <svg viewBox="0 0 100 100" class="selo-promocao-svg">
                <!-- Estrela de 12 pontas serrilhada vermelha -->
                <path d="M50 2 L59.8 5.1 L74 8.4 L76.9 23.1 L91.6 26 L86.7 40.2 L98 50 L86.7 59.8 L91.6 74 L76.9 76.9 L74 91.6 L59.8 86.7 L50 98 L40.2 86.7 L26 91.6 L23.1 76.9 L8.4 74 L13.3 59.8 L2 50 L13.3 40.2 L8.4 26 L23.1 23.1 L26 8.4 L40.2 5.1 Z" fill="#ff3823" />
                <!-- Porcentagem/Texto no centro da estrela -->
                <text x="50" y="55" text-anchor="middle" dominant-baseline="middle" font-size="28" font-weight="900" fill="#ffffff" font-family="Arial, sans-serif">
                    ${percentualDesconto}
                </text>
            </svg>
        </div>
    `;
    precosHtml = `
        <div class="product-price-container promocao">
            <span class="preco-antigo">R$ ${precoOriginal.toFixed(2).replace('.', ',')}</span>
            <span class="preco-novo">R$ ${precoAtual.toFixed(2).replace('.', ',')}</span>
        </div>
    `;
    } else {
        precosHtml = `
            <div class="product-price-container">
                <span class="preco-novo">R$ ${precoAtual.toFixed(2).replace('.', ',')}</span>
            </div>
        `;
    }

    return `
        <div class="product-card" style="${opacidadeCard}" onclick="abrirModalProduto(${product.id})">
            ${seloPromocaoHtml}
            <img src="${escapeHtml(imgPath)}" alt="${escapeHtml(nomeDoProduto)}" loading="lazy" onerror="this.onerror=null; this.src='img/Logo.png'">
            <div class="product-title">${escapeHtml(nomeDoProduto)}</div>
            ${badgeEstoque}
            <div class="rodape-produto" onclick="event.stopPropagation()">
                ${precosHtml}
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
        const estoque = parseInt(product.estoque) || 0;
        const opacidade = estoque > 0 ? '' : 'opacity: 0.65;';
        const avisoFalta = estoque > 0 ? '' : '<div style="color: #e74c3c; font-size: 11px; font-weight:bold; margin-top:3px; text-align:center;">❌ Em falta</div>';

        return `
           <div class="mostruario-card" style="${opacidade}" onclick="abrirModalProduto(${product.id})">
                <img src="${escapeHtml(imgPath)}" loading="lazy" alt="${escapeHtml(product.name)}" onerror="this.onerror=null; this.src='img/Logo.png'" draggable="false">
                <h4>${escapeHtml(product.name)}</h4>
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

function formatarCaminhoImagem(nomeImg) {
    if (!nomeImg) return 'img/Logo.png';
    nomeImg = String(nomeImg).trim();
    if (nomeImg.startsWith('http://') || nomeImg.startsWith('https://')) return nomeImg;
    if (nomeImg.startsWith('img/')) return nomeImg;
    if (nomeImg.startsWith('../img/')) return nomeImg.replace('../', '');
    return `img/${nomeImg.replace(/^\/+/, '')}`;
}

function selecionarFotoPorIndice(index) {
    if (fotosModalAtuais.length === 0) return;
    
    if (index < 0) {
        indiceFotoAtual = fotosModalAtuais.length - 1;
    } else if (index >= fotosModalAtuais.length) {
        indiceFotoAtual = 0;
    } else {
        indiceFotoAtual = index;
    }

    const fotoPath = fotosModalAtuais[indiceFotoAtual];
    const modalImg = document.getElementById('modal-img');
    if (modalImg) modalImg.src = fotoPath;

    const thumbs = document.querySelectorAll('.modal-thumb-item');
    thumbs.forEach((t, i) => {
        if (i === indiceFotoAtual) {
            t.classList.add('ativo');
        } else {
            t.classList.remove('ativo');
        }
    });
}

function navegarFotoModal(direcao) {
    selecionarFotoPorIndice(indiceFotoAtual + direcao);
}

function abrirModalProduto(id) {
    const product = products.find(p => p.id == id);
    if (!product) return;

    const imgCapa = product.image || product.img || 'default.png';
    const imgPathCapa = formatarCaminhoImagem(imgCapa);
    const nome = product.name;
    
    // NOVO: Cálculo do preço com desconto idêntico ao do criarCardProduto()
    const precoOriginal = parseFloat(product.price || product.preco || 0);
    const valorDesconto = parseFloat(product.desconto || 0);
    
    const chavesDestaque = ['highlight', 'destaque', 'promocao', 'oferta', 'is_highlight'];
    let estaEmDestaque = false;
    for (let chave of chavesDestaque) {
        if (product[chave] == 1 || product[chave] === true || String(product[chave]).toLowerCase() === "true" || String(product[chave]).toLowerCase() === "on" || String(product[chave]).toLowerCase() === "sim") {
            estaEmDestaque = true;
            break;
        }
    }

    const emPromocao = estaEmDestaque && (valorDesconto > 0);
    const precoAtual = emPromocao ? (precoOriginal - valorDesconto) : precoOriginal;
    const estoque = parseInt(product.estoque) || 0;

    fotosModalAtuais = [];
    if (imgCapa && imgCapa !== 'default.png') {
        fotosModalAtuais.push(imgPathCapa);
    }

    const fotosAdicionais = product.galeria || product.fotos || product.imagens || [];
    fotosAdicionais.forEach(f => {
        const nomeFoto = (typeof f === 'object' && f !== null) ? f.imagem : f;
        if (nomeFoto) {
            const pathFoto = formatarCaminhoImagem(nomeFoto);
            if (!fotosModalAtuais.includes(pathFoto)) {
                fotosModalAtuais.push(pathFoto);
            }
        }
    });

    if (fotosModalAtuais.length === 0) {
        fotosModalAtuais.push('img/Logo.png');
    }

    indiceFotoAtual = 0;
    document.getElementById('modal-img').src = fotosModalAtuais[0];
    document.getElementById('modal-titulo').innerText = nome;
    
    // NOVO: Atualiza o texto do modal para mostrar o desconto (se houver)
    if (emPromocao) {
        document.getElementById('modal-preco').innerHTML = `<span style="text-decoration: line-through; color: #999; font-size: 16px; margin-right: 10px;">R$ ${precoOriginal.toFixed(2).replace('.', ',')}</span> <span style="color: #e74c3c; font-weight: bold;">R$ ${precoAtual.toFixed(2).replace('.', ',')}</span>`;
    } else {
        document.getElementById('modal-preco').innerText = 'R$ ' + precoAtual.toFixed(2).replace('.', ',');
    }

    const modalGaleria = document.getElementById('modal-galeria');
    const btnPrev = document.getElementById('btn-seta-prev');
    const btnNext = document.getElementById('btn-seta-next');

    if (fotosModalAtuais.length > 1) {
        if (btnPrev) btnPrev.style.display = 'flex';
        if (btnNext) btnNext.style.display = 'flex';
        
        if (modalGaleria) {
            modalGaleria.innerHTML = '';
            modalGaleria.style.display = 'flex';
            
            fotosModalAtuais.forEach((fotoPath, idx) => {
                const thumb = document.createElement('img');
                thumb.src = fotoPath;
                thumb.setAttribute('loading', 'lazy'); // <-- NOVO: Adiciona o lazy loading nas miniaturas
                thumb.className = 'modal-thumb-item' + (idx === 0 ? ' ativo' : '');
                thumb.onerror = function() { this.src = 'img/Logo.png'; };
                thumb.onclick = function() {
                    selecionarFotoPorIndice(idx);
                };
                modalGaleria.appendChild(thumb);
            });
        }
    } else {
        if (btnPrev) btnPrev.style.display = 'none';
        if (btnNext) btnNext.style.display = 'none';
        if (modalGaleria) modalGaleria.style.display = 'none';
    }

    const divDetalhes = document.getElementById('modal-detalhes');
    const pPeso = document.getElementById('modal-peso');
    const pSabor = document.getElementById('modal-sabor');
    const pIndicacoes = document.getElementById('modal-indicacoes');
    const pCaracteristicas = document.getElementById('modal-caracteristicas');

    let temAlgumDetalhe = false;

    if (product.peso_quantidade && String(product.peso_quantidade).trim() !== '') {
        pPeso.querySelector('span').innerText = String(product.peso_quantidade).trim();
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
        
        // NOVO: O botão "Comprar" agora envia o 'precoAtual' para o carrinho em vez do preço original
        containerBotoes.innerHTML = `
            <div class="botoes-acao-card">
                <button class="btn-comprar-card" onclick="adicionarAoCarrinho('${escapeHtml(nomeSeguro)}', ${precoAtual}, ${estoque}, '${escapeHtml(imgPathCapa)}', ${parseInt(product.id) || 0}); fecharModalProduto();">Comprar</button>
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

// Acha o produto pelo nome (o nome pode vir com apóstrofo escapado)
function buscarProdutoPorNome(nome) {
    return products.find(p => p.name === nome || p.name.replace(/'/g, "\\'") === nome);
}

function adicionarAoCarrinho(nome, preco, estoque, imagem = 'img/default.png', id = 0) {
    if (estoque <= 0) {
        mostrarNotificacao("Este produto encontra-se esgotado.", "erro");
        return;
    }
    if (!id) {
        const produto = buscarProdutoPorNome(nome);
        id = produto ? parseInt(produto.id) || 0 : 0;
    }

    const itemExistente = carrinho.find(item => item.nome === nome);
    if (itemExistente) {
        if (!itemExistente.id && id) itemExistente.id = id;
        if (itemExistente.quantidade < estoque) {
            itemExistente.quantidade++; 
        } else { 
            mostrarNotificacao("Quantidade máxima em stock atingida para este item.", "aviso"); 
            return; 
        }
    } else {
        carrinho.push({ id: id, nome: nome, preco: preco, quantidade: 1, img: imagem });
    }
    
    salvarCarrinho();
    atualizarInterfaceCarrinho();
    mostrarNotificacao(`${nome} adicionado ao carrinho!`, "sucesso");
}

function removerDoCarrinho(index) {
    carrinho.splice(index, 1);
    salvarCarrinho();
    atualizarInterfaceCarrinho();
}

function alterarQuantidade(index, delta) {
    if (index < 0 || index >= carrinho.length) return;

    const itemCarrinho = carrinho[index];
    const novaQuantidade = itemCarrinho.quantidade + delta;

    // Se a quantidade chegar a zero (ou menos), remove o item do carrinho
    if (novaQuantidade <= 0) {
        removerDoCarrinho(index);
        return;
    }

    // Busca o produto original para checar o limite do estoque
    const produtoOriginal = products.find(p => p.name.replace(/'/g, "\\'") === itemCarrinho.nome || p.name === itemCarrinho.nome);
    
    if (produtoOriginal) {
        const estoqueDisponivel = parseInt(produtoOriginal.estoque) || 0;
        
        if (novaQuantidade > estoqueDisponivel) {
            mostrarNotificacao("Quantidade máxima em estoque atingida para este item.", "aviso");
            return;
        }
    }

    // Atualiza a quantidade e salva
    itemCarrinho.quantidade = novaQuantidade;
    salvarCarrinho();
    atualizarInterfaceCarrinho();
    
    // Atualiza o resumo caso o usuário já esteja na Etapa 3 do checkout
    if (document.getElementById('checkout-etapa-3').style.display === 'block') {
        montarResumoPedido(); 
    }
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
                        id: parseInt(produtoAtual.id) || 0,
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
                saudacao.innerHTML = `🛒 Olá, <span style="color:#008b1f;">${escapeHtml(cliente.nome)}</span>! Pronto para finalizar?`;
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
    if (etapa > 1) {
        const clienteSalvo = localStorage.getItem('clienteLogado');
if (!clienteSalvo) {
    mostrarNotificacao("Faça login para finalizar a compra.", "aviso");
    return;
}
const dadosCliente = JSON.parse(clienteSalvo);
    }

    document.getElementById('checkout-etapa-1').style.display = 'none';
    document.getElementById('checkout-etapa-2').style.display = 'none';
    document.getElementById('checkout-etapa-3').style.display = 'none';
    
    document.getElementById('checkout-etapa-' + etapa).style.display = 'block';

    if (etapa === 2) {
        carregarEnderecosCliente(); 
    } else if (etapa === 3) {
        montarResumoPedido(); 
    }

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
    montarResumoPedido(); 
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
                            <img src="${escapeHtml(item.img || 'img/default.png')}" style="width: 45px; height: 45px; object-fit: contain; border-radius: 6px; border: 1px solid #ddd;" onerror="this.src='img/Logo.png'">
                            <div style="display: flex; flex-direction: column; gap: 6px;">
                                <div style="font-size: 14px; color: #333; line-height: 1.2;">
                                    ${escapeHtml(item.nome)}
                                </div>
                                <!-- NOVO: Controles de quantidade + e - -->
                                <div style="display: flex; align-items: center; gap: 10px; background: #f8f9fa; border: 1px solid #ddd; border-radius: 4px; padding: 2px 6px; width: fit-content;">
                                    <button onclick="alterarQuantidade(${index}, -1)" style="border: none; background: none; cursor: pointer; font-size: 16px; font-weight: bold; color: #e74c3c; padding: 0 4px;" title="Diminuir quantidade">-</button>
                                    <span style="font-weight: bold; font-size: 14px; min-width: 16px; text-align: center; color: #333;">${item.quantidade}</span>
                                    <button onclick="alterarQuantidade(${index}, 1)" style="border: none; background: none; cursor: pointer; font-size: 16px; font-weight: bold; color: #2e8b57; padding: 0 4px;" title="Aumentar quantidade">+</button>
                                </div>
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
                                <input type="radio" name="endereco_selecionado" value="${escapeHtml(end.rua)}, nº ${escapeHtml(end.numero)} (${escapeHtml(end.bairro)}) - ${escapeHtml(end.cidade)}/${escapeHtml(end.estado)}" ${checkEndereco} ${propDisabled} style="margin-top: 3px; accent-color: var(--primaria);"> 
                                <span><strong>🚚 Entrega em: ${escapeHtml(end.rua)}, nº ${escapeHtml(end.numero)}</strong><br><span style="color:#666; font-size:12px;">(${escapeHtml(end.bairro)}) - ${escapeHtml(end.cidade)}/${escapeHtml(end.estado)}</span></span>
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
    const cliente = JSON.parse(localStorage.getItem('clienteLogado') || 'null');
    if (!cliente) { mostrarNotificacao("Faça login novamente.", "aviso"); return; }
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
    let enderecoFinal = radioSelecionado ? radioSelecionado.value : "Balcão / Retirada";

    let taxaFrete = (enderecoFinal === "Retirar no balcão" || enderecoFinal === "Balcão / Retirada") ? 0.00 : TAXA_ENTREGA_PADRAO;
    
    let freteCortesia = false;
    if (freteGratisAtivo && taxaFrete > 0) {
        taxaFrete = 0.00;
        freteCortesia = true;
    }

    let subtotal = 0;
    
    // Estrutura flexível para exibir a imagem e o nome lado a lado
    let htmlItens = '<div style="margin: 10px 0; border-top: 1px dashed #f5d7b5; padding-top: 10px;">';
    
    carrinho.forEach(item => {
        let subItem = item.preco * item.quantidade;
        htmlItens += `
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px; border-bottom: 1px solid #fae1cc; padding-bottom: 10px;">
                <!-- NOVO: Adicionado loading="lazy" na imagem da miniatura -->
                <img src="${escapeHtml(item.img || 'img/default.png')}" loading="lazy" style="width: 45px; height: 45px; object-fit: contain; border-radius: 6px; border: 1px solid #ddd; background: #fff;" onerror="this.src='img/Logo.png'">
                <div style="flex: 1; font-size: 13px; color: #444; line-height: 1.3;">
                    <strong>${item.quantidade}x</strong> ${escapeHtml(item.nome)}
                </div>
                <div style="font-size: 13px; font-weight: bold; color: #555;">
                    R$ ${subItem.toFixed(2).replace('.', ',')}
                </div>
            </div>
        `;
        subtotal += subItem;
    });
    htmlItens += '</div>';

    let totalFinal = subtotal + taxaFrete;

    let resumoHtml = `
        <h3 style="color: #009b3a; margin-top: 0; margin-bottom: 5px; font-size: 18px; font-family: 'Chewy', cursive; letter-spacing: 1px;">Resumo da Compra</h3>
        ${htmlItens}
        <p style="margin: 10px 0 5px 0; font-size: 14px; color: #555;">
            <strong>Entrega em:</strong> <span style="color:#333;">${escapeHtml(enderecoFinal)}</span>
        </p>

        <div style="font-size: 14px; color: #444; margin-top: 10px; line-height: 1.6;">
            <div style="display: flex; justify-content: space-between;">
                <span>Subtotal dos Produtos:</span>
                <span>R$ ${subtotal.toFixed(2).replace('.', ',')}</span>
            </div>
            `;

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

let linkWhatsappFinalizado = ""; 
let pedidoAtualId = null;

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
    const subtotal = carrinho.reduce((acc, item) => acc + (item.preco * item.quantidade), 0);
    
    let taxaFrete = (enderecoFinal === "Retirar no balcão" || enderecoFinal === "Balcão / Retirada") ? 0.00 : TAXA_ENTREGA_PADRAO;
    if (freteGratisAtivo) taxaFrete = 0.00; 
    
    const valorDesconto = 0.00; 
    let totalCalculado = subtotal + taxaFrete;
    if(totalCalculado < 0) totalCalculado = 0;

    const clienteSalvo = localStorage.getItem('clienteLogado');
    if (!clienteSalvo) {
        mostrarNotificacao("Faça login para finalizar a compra.", "aviso");
        return;
    }
    const dadosCliente = JSON.parse(clienteSalvo);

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

            let textoWhats = `*NOVO PEDIDO (Planeta Pet)* - Nº ${data.pedido_id}%0A%0A*Cliente:* ${encodeURIComponent(dadosCliente.nome)}%0A*Endereço:* ${encodeURIComponent(enderecoFinal)}%0A*Pagamento:* ${pagamentoDescricao}%0A`;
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
            mostrarNotificacao(data.erro || "Desconhecido", "erro");
            if (data.redirecionar_login) {
    localStorage.removeItem('clienteLogado');
    mostrarNotificacao(data.erro, "aviso");
    setTimeout(() => { window.location.href = 'perfil.html'; }, 1500);
    return;
}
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
    freteGratisAtivo = false;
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
    inputPix.setSelectionRange(0, 9999);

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

    const toastIcone = document.createElement('span');
    toastIcone.textContent = icone;
    const toastTexto = document.createElement('span');
    toastTexto.textContent = mensagem;
    toast.append(toastIcone, ' ', toastTexto);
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

function filtrarCategoriaEMarca(abaEscolhida, marcaEscolhida) {
    categoriaAtual = abaEscolhida;

    agruparPorPeso = false;
    const checkbox = document.getElementById('checkbox-agrupamento');
    if (checkbox) checkbox.checked = false;

    const btnTodos = document.getElementById('btn-todos');
    const botoes = document.querySelectorAll('.menu-principal > li > .btn-categoria');
    botoes.exports?.forEach?.(btn => btn.classList.remove('ativo'));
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

function toggleSubmenuAba(headerElement, event) {
    if (event.target.classList.contains('link-aba-title')) {
        return;
    }

    event.stopPropagation();
    event.preventDefault();

    const itemParent = headerElement.closest('.item-aba-has-sub');
    if (itemParent) {
        const estaAberto = itemParent.classList.contains('aberto');
        
        document.querySelectorAll('.item-aba-has-sub.aberto').forEach(el => {
            if (el !== itemParent) el.classList.remove('aberto');
        });

        itemParent.classList.toggle('aberto', !estaAberto);
    }
}

function fecharDropdowns() {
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
            e.preventDefault();
            e.stopPropagation();
            
            mainDropdown.classList.toggle('aberto');
        });
    }

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.dropdown-item-main')) {
            fecharDropdowns();
        }
    });
});