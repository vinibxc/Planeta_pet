// =======================================================
// CATÁLOGO DE PRODUTOS PLANETA PET
// =======================================================

// --- VARIÁVEIS GLOBAIS ---
const numeroWhatsApp = "5573982560240";
let categoriaAtual = 'PaginaInicial'; // Define a aba inicial como a nova página inicial

// A variável agora começa vazia e pode ser alterada (let em vez de const)
let products = [];

// Função que vai ao PHP buscar os produtos
function carregarProdutosDoBanco() {
    fetch('api_produtos.php')
        .then(resposta => {
            if (!resposta.ok) throw new Error('Erro ao ligar ao servidor');
            return resposta.json();
        })
        .then(dados => {
            products = dados; // Preenche a lista com os dados do MySQL

            // Só executa estas funções DEPOIS de os dados chegarem
            renderProducts();
            iniciarMostruarioAleatorio();
        })
        .catch(erro => {
            console.error('Falha ao carregar o catálogo:', erro);
            document.getElementById('catalog').innerHTML = '<p style="text-align:center;">Erro ao carregar os produtos. Tente recarregar a página.</p>';
        });
}

// Inicializa a página puxando os dados do MySQL
carregarProdutosDoBanco();


// --- FUNÇÃO DO MENU DE ABAS ---
function filtrarCategoria(categoriaEscolhida, botaoClicado) {
    categoriaAtual = categoriaEscolhida;

    // Remove a classe 'ativo' de todos os botões do menu
    const botoes = document.querySelectorAll('.btn-categoria');
    botoes.forEach(btn => btn.classList.remove('ativo'));

    // Adiciona a classe 'ativo' apenas ao botão clicado
    if (botaoClicado) {
        botaoClicado.classList.add('ativo');
    }

    // Limpa a barra de pesquisa ao mudar de aba (opcional, mas recomendado)
    const barraPesquisa = document.getElementById('search-bar');
    if (barraPesquisa && categoriaEscolhida !== 'Todas') {
        barraPesquisa.value = "";
    }

    const textoBusca = barraPesquisa ? barraPesquisa.value : "";
    renderProducts(textoBusca);
}

// --- FUNÇÃO PRINCIPAL DE RENDERIZAÇÃO DOS PRODUTOS ---
function renderProducts(filterText = "") {
    const catalogContainer = document.getElementById('catalog');
    const carouselContainer = document.getElementById('carousel');
    const carouselSection = document.querySelector('.carousel-section');
    const mostruarioInfinito = document.querySelector('.mostruario-section');

    // Nova div no HTML para os destaques da página inicial
    const destaquesContainer = document.getElementById('produtos-destaque');

    // Controle de visibilidade das seções principais
    const secaoHome = document.getElementById('secao-home'); // Envolve o carrossel e destaques no HTML
    const secaoCatalogo = document.getElementById('secao-catalogo'); // Envolve o catalogContainer no HTML

    if (!catalogContainer) return;

    catalogContainer.innerHTML = "";
    if (carouselContainer) carouselContainer.innerHTML = "";
    if (destaquesContainer) destaquesContainer.innerHTML = "";

    // 1. LÓGICA DA PÁGINA INICIAL
    if (categoriaAtual === 'PaginaInicial' && filterText === "") {
        // Mostra a Home, oculta o catálogo geral
        if (secaoHome) secaoHome.style.display = 'block';
        if (secaoCatalogo) secaoCatalogo.style.display = 'none';
        if (carouselSection) carouselSection.style.display = 'block';
        if (mostruarioInfinito) mostruarioInfinito.style.display = 'block';

        // Renderiza apenas os produtos marcados como destaque (highlight: true)
        const produtosDestaque = products.filter(p => p.highlight === true);

        if (destaquesContainer && produtosDestaque.length > 0) {
            produtosDestaque.forEach(product => {
                destaquesContainer.innerHTML += criarCardProduto(product);
            });
        }
        return; // Para a execução aqui, não renderiza o resto do catálogo
    }

    // 2. LÓGICA DO CATÁLOGO E ABAS (Se não for a página inicial ou se houver pesquisa)

    // Oculta a Home e mostra o catálogo
    if (secaoHome) secaoHome.style.display = 'none';
    if (secaoCatalogo) secaoCatalogo.style.display = 'block';
    if (carouselSection) carouselSection.style.display = 'none';
    if (mostruarioInfinito) mostruarioInfinito.style.display = 'none';

    // Filtra os produtos pela Aba e pela Pesquisa
    let produtosVisiveis = products.filter(product => {
        const abaDoProduto = product.aba || 'Rações';
        const bateComAba = (categoriaAtual === 'Todas') || (abaDoProduto === categoriaAtual);
        const bateComPesquisa = product.name.toLowerCase().includes(filterText.toLowerCase());

        return bateComAba && bateComPesquisa;
    });

    // Ordem das marcas
    const marcasOrdem = [
        "Xerife", "Foster", "Destak", "Gran Plus", "Quatree", "Quali day", "Billy Dog & Cat", "Nature",
        "Alcanis", "Ammy dog", "Pitty", "Vittamax", "Quartz", "Faisca", "Snow", "Garf",
        "Whiskas", "Receita especial", "Evolute", "Bone", "Para donos", "Medicamentos", "Inseticidas",
        "Sementes", "Ração para aves", "Acessórios para aves", "Acessórios", "Casas e camas", "Comedor", "Brinquedos",
        "Coleiras e guias", "Enforcador de metal", "Shampoos", "Anti-xixi/coco", "Produtos de limpeza", "Perfumes"
    ];

    // Renderiza os blocos na tela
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

    // Mensagem caso a aba não tenha produtos ou a pesquisa falhe
    if (catalogContainer.innerHTML === "") {
        catalogContainer.innerHTML = "<p style='text-align:center; padding: 20px; font-size: 18px; color: #666;'>Nenhum produto encontrado nesta secção.</p>";
    }
}

// Função auxiliar para gerar o HTML do card do produto (evita repetição de código)
function criarCardProduto(product) {
    const imagemOriginal = product.image || product.img || 'default.png';
    const imgPath = (imagemOriginal.startsWith('http://') || imagemOriginal.startsWith('https://'))
        ? imagemOriginal
        : `img/${imagemOriginal}`;

    const nomeSeguro = product.name.replace(/'/g, "\\'");

    // --- Lógica de Estoque ---
    const estoque = parseInt(product.estoque) || 0;
    const unidade = product.unidade_venda || 'un';

    let badgeEstoque = '';
    let btnWhatsApp = '';
    let opacidadeCard = '';

    if (estoque > 0) {
        badgeEstoque = `<div style="color: #2e8b57; font-size: 13px; margin: 5px 0; font-weight: bold; text-align: center;">📦 ${estoque} ${unidade}. disponíveis</div>`;
        const mensagemTexto = `Olá! Vi no site e gostaria de saber se o produto "${product.name}" ainda está disponível.`;
        const linkWhatsapp = `https://wa.me/${numeroWhatsApp}?text=${encodeURIComponent(mensagemTexto)}`;
        btnWhatsApp = `<a href="${linkWhatsapp}" target="_blank" class="btn-whatsapp-produto">WhatsApp</a>`;
    } else {
        badgeEstoque = `<div style="color: #e74c3c; font-size: 13px; margin: 5px 0; font-weight: bold; text-align: center;">❌ Em falta</div>`;
        opacidadeCard = 'opacity: 0.65;';
        const mensagemTexto = `Olá! Vi no site que o produto "${product.name}" está em falta. Têm previsão de chegada?`;
        const linkWhatsapp = `https://wa.me/${numeroWhatsApp}?text=${encodeURIComponent(mensagemTexto)}`;
        btnWhatsApp = `<a href="${linkWhatsapp}" target="_blank" class="btn-whatsapp-produto" style="background: #7f8c8d;">Avise-me</a>`;
    }

    return `
        <div class="product-card" style="${opacidadeCard}" onclick="abrirModalProduto('${imgPath}', '${nomeSeguro}', ${product.price}, ${estoque})">
            <img src="${imgPath}" alt="${product.name}" loading="lazy" onerror="this.onerror=null; this.src='img/Logo.png'">
            <div class="product-title">${product.name}</div>
            ${badgeEstoque}
            <div class="rodape-produto" onclick="event.stopPropagation()">
                <div class="product-price">R$ ${product.price.toFixed(2).replace('.', ',')}</div>
                ${btnWhatsApp}
            </div>
        </div>
    `;
}

// =======================================================
// BASE DE DADOS DOS PRODUTOS (Oculto)
// =======================================================
/*const products = [
...
];*/

// =======================================================
// CONFIGURAÇÕES DO WHATSAPP DA LOJA
// =======================================================

const msgPadrao = encodeURIComponent("Olá! Vim pelo site da Planeta Pet e gostaria de saber mais sobre os produtos.");
const btnFixo = document.getElementById('wa-btn');
if (btnFixo) {
    btnFixo.href = `https://wa.me/${numeroWhatsApp}?text=${msgPadrao}`;
}

// =======================================================
// LÓGICA DO CARROSSEL INFINITO E MODAL
// =======================================================

function iniciarMostruarioAleatorio() {
    const track = document.getElementById('mostruario-track');
    if (!track || typeof products === 'undefined') return;

    let itensAleatorios = [...products].sort(() => Math.random() - 0.5);
    itensAleatorios = [...itensAleatorios, ...itensAleatorios];

    track.innerHTML = itensAleatorios.map(product => {
        const imagemOriginal = product.image || product.img || 'default.png';
        const imgPath = (imagemOriginal.startsWith('http://') || imagemOriginal.startsWith('https://'))
            ? imagemOriginal
            : `img/${imagemOriginal}`;

        const nomeSeguro = product.name.replace(/'/g, "\\'");

        const estoque = parseInt(product.estoque) || 0;
        const opacidade = estoque > 0 ? '' : 'opacity: 0.65;';
        const avisoFalta = estoque > 0 ? '' : '<div style="color: #e74c3c; font-size: 11px; font-weight:bold; margin-top:3px; text-align:center;">❌ Em falta</div>';

        // Adicionado draggable="false" na tag <img> para evitar que o navegador tente arrastar a foto
        return `
            <div class="mostruario-card" style="${opacidade}" onclick="abrirModalProduto('${imgPath}', '${nomeSeguro}', ${product.price}, ${estoque})">
                <img src="${imgPath}" loading="lazy" alt="${product.name}" onerror="this.onerror=null; this.src='img/Logo.png'" draggable="false">
                <h4>${product.name}</h4>
                <p style="margin-bottom: 2px;">R$ ${product.price.toFixed(2).replace('.', ',')}</p>
                ${avisoFalta}
            </div>
        `;
    }).join('');

    // --- Lógica de Arrastar e Pausar Animação ---
    let isDown = false;
    let startX;
    let scrollLeft;

    // Pausa a animação automática ao passar o rato
    track.addEventListener('mouseenter', () => {
        track.style.animationPlayState = 'paused';
    });

    track.addEventListener('mousedown', (e) => {
        isDown = true;
        track.classList.add('active');
        track.style.animationPlayState = 'paused'; // Garante que para ao clicar
        startX = e.pageX - track.offsetLeft;
        scrollLeft = track.scrollLeft;
    });

    track.addEventListener('mouseleave', () => {
        isDown = false;
        track.classList.remove('active');
        track.style.animationPlayState = 'running'; // Retoma a animação ao tirar o rato
    });

    track.addEventListener('mouseup', () => {
        isDown = false;
        track.classList.remove('active');
        track.style.animationPlayState = 'running'; // Retoma a animação ao soltar o clique
    });

    track.addEventListener('mousemove', (e) => {
        if (!isDown) return;
        e.preventDefault();
        const x = e.pageX - track.offsetLeft;
        const walk = (x - startX) * 2; // Velocidade do arrastamento
        track.scrollLeft = scrollLeft - walk;
    });

    // Suporte para dispositivos tácteis (Telemóveis e Tablets)
    track.addEventListener('touchstart', (e) => {
        isDown = true;
        track.style.animationPlayState = 'paused'; // Pausa a animação ao tocar
        startX = e.touches[0].pageX - track.offsetLeft;
        scrollLeft = track.scrollLeft;
    });

    track.addEventListener('touchend', () => {
        isDown = false;
        track.style.animationPlayState = 'running'; // Retoma ao soltar o dedo
    });

    track.addEventListener('touchmove', (e) => {
        if (!isDown) return;
        const x = e.touches[0].pageX - track.offsetLeft;
        const walk = (x - startX) * 2;
        track.scrollLeft = scrollLeft - walk;
    });
}

document.addEventListener('DOMContentLoaded', () => {
    iniciarMostruarioAleatorio();
});

function abrirModalProduto(imagem, nome, preco, estoque = 1) {
    document.getElementById('modal-img').src = imagem;
    document.getElementById('modal-titulo').innerText = nome;
    document.getElementById('modal-preco').innerText = 'R$ ' + preco.toFixed(2).replace('.', ',');

    const modalEstoque = document.getElementById('modal-estoque');
    const modalBotao = document.getElementById('modal-whatsapp');
    const textoBotao = document.getElementById('modal-texto-botao');
    let textoMensagem = '';

    if (estoque > 0) {
        if (modalEstoque) {
            modalEstoque.innerHTML = `📦 ${estoque} un. disponíveis`;
            modalEstoque.style.color = '#2e8b57';
        }
        textoMensagem = encodeURIComponent(`Olá Planeta Pet! Tenho interesse no produto: ${nome}`);

        // Estilo do botão normal (Comprar / Verde)
        if (modalBotao) modalBotao.style.background = "#25d366";
        if (textoBotao) textoBotao.innerText = "Comprar";
    } else {
        if (modalEstoque) {
            modalEstoque.innerHTML = `❌ Em falta`;
            modalEstoque.style.color = '#e74c3c';
        }
        textoMensagem = encodeURIComponent(`Olá! Vi no site que o produto "${nome}" está em falta. Têm previsão de chegada?`);

        // Estilo do botão de falta de stock (Avise-me / Cinzento)
        if (modalBotao) modalBotao.style.background = "#7f8c8d";
        if (textoBotao) textoBotao.innerText = "Avise-me";
    }

    if (modalBotao) {
        modalBotao.href = `https://wa.me/${numeroWhatsApp}?text=${textoMensagem}`;
    }

    document.getElementById('produto-modal').classList.add('ativo');
}
function fecharModalProduto() {
    document.getElementById('produto-modal').classList.remove('ativo');
}

const barraPesquisa = document.getElementById('search-bar');
if (barraPesquisa) {
    barraPesquisa.addEventListener('input', (e) => {
        // Se o usuário começar a digitar na Página Inicial, muda automaticamente para 'Todas' para procurar no catálogo todo
        if (categoriaAtual === 'PaginaInicial' && e.target.value !== "") {
            categoriaAtual = 'Todas';
        }
        renderProducts(e.target.value);
    });
}

// Inicializa a página
renderProducts();