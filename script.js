// =======================================================
// CATÁLOGO DE PRODUTOS PLANETA PET
// =======================================================

// --- VARIÁVEIS GLOBAIS ---
const numeroWhatsApp = "5573982560240";
let categoriaAtual = 'PaginaInicial'; // Define a aba inicial como a nova página inicial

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
        "Whiskas", "Receita especial", "Evolute", "Cafés e Doces", "Medicamentos", "Inseticidas",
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
    const mensagemTexto = `Olá vim pelo site, gostaria de saber se este produto ${product.name} ainda está disponivel`;
    const linkWhatsapp = `https://wa.me/${numeroWhatsApp}?text=${encodeURIComponent(mensagemTexto)}`;

    return `
        <div class="product-card" onclick="abrirModalProduto('${imgPath}', '${nomeSeguro}', ${product.price})">
            <img src="${imgPath}" alt="${product.name}" loading="lazy" onerror="this.onerror=null; this.src='img/Logo.png'">
            <div class="product-title">${product.name}</div>
            <div class="rodape-produto" onclick="event.stopPropagation()">
                <div class="product-price">R$ ${product.price.toFixed(2).replace('.', ',')}</div>
                <a href="${linkWhatsapp}" target="_blank" class="btn-whatsapp-produto">WhatsApp</a>
            </div>
        </div>
    `;
}
// =======================================================
// BASE DE DADOS DOS PRODUTOS
// =======================================================
const products = [

    // ---------------------------------------------------
    // MARCA: XERIFE (Como não tem 'aba', o sistema assume automaticamente 'Rações')
    // ---------------------------------------------------
    { name: "Xerife original (sabor carne) 25kg", category: "Xerife", price: 150.00, img: "Xerife original.png", highlight: false },
    { name: "Xerife original (sabor carne) 15kg", category: "Xerife", price: 103.00, img: "Xerife original.png", highlight: false },
    { name: "Xerife original (sabor carne) 7kg", category: "Xerife", price: 48.00, img: "Xerife original.png", highlight: false },
    { name: "Xerife protein (sabor carne e frango) 25kg", category: "Xerife", price: 179.00, img: "Xerife protein.png", highlight: false },
    { name: "Xerife filhotes (sabor frango) 25kg", category: "Xerife", price: 225.00, img: "Xerife filhotes.png", highlight: false },
    { name: "Xerife filhotes (sabor frango) 7kg", category: "Xerife", price: 65.00, img: "Xerife filhotes.png", highlight: false },
    { name: "Xerife filhotes (sabor frango) 3kg", category: "Xerife", price: 34.99, img: "Xerife filhotes.png", highlight: false },

    // ---------------------------------------------------
    // MARCA: FOSTER
    // ---------------------------------------------------
    { name: "Foster original (sabor carne) 25kg", category: "Foster", price: 192.00, img: "Foster original.png", highlight: false },
    { name: "Foster original (sabor carne) 15kg", category: "Foster", price: 125.00, img: "Foster original.png", highlight: false },
    { name: "Foster original (sabor carne) 7kg", category: "Foster", price: 58.00, img: "Foster original.png", highlight: false },
    { name: "Foster one raças medias e grandes (sabor carne e arroz) 15kg", category: "Foster", price: 135.00, img: "Foster one.png", highlight: false },
    { name: "Foster gold (sabor frango e arroz) 15kg", category: "Foster", price: 176.00, img: "Foster gold.png", highlight: false },
    { name: "Foster one filhotes (sabor carne e leite) 20kg", category: "Foster", price: 209.00, img: "Foster filhotes.png", highlight: false },
    { name: "Foster one filhotes (sabor carne e leite) 10kg", category: "Foster", price: 100.00, img: "Foster filhotes.png", highlight: false },
    { name: "Foster up gato (sabor salmão e batata doce) 1kg", category: "Foster", price: 21.00, img: "Foster up.png", highlight: false },

    // ---------------------------------------------------
    // MARCA: DESTAK
    // ---------------------------------------------------
    { name: "Destak (sabor carne) 25kg", category: "Destak", price: 128.00, img: "Destak.png", highlight: false },
    { name: "Destak (sabor carne) 15kg", category: "Destak", price: 78.00, img: "Destak.png", highlight: false },

    // ---------------------------------------------------
    // MARCA: GRAN PLUS
    // ---------------------------------------------------
    { name: "Gran plus choice (sabor frango e carne) 20kg", category: "Gran Plus", price: 220.00, img: "Gran plus choice (sabor frango e carne).png", highlight: false },
    { name: "Gran plus choice (sabor frango e carne) 15kg", category: "Gran Plus", price: 150.00, img: "Gran plus choice (sabor frango e carne).png", highlight: false },
    { name: "Gran plus gourmet mini adulto (sabor ovelha e arroz) 15kg", category: "Gran Plus", price: 225.00, img: "Gran plus gourmet mini adulto (sabor ovelha e arroz) 15kg.png", highlight: false },
    { name: "Gran plus mini adulto (sabor carne e arroz) 15kg", category: "Gran Plus", price: 165.00, img: "Gran plus mini adulto (sabor carne e arroz) 15kg.png", highlight: false },
    { name: "Gran plus mini adulto (sabor frango e arroz) 3kg", category: "Gran Plus", price: 88.00, img: "Gran plus mini adulto (sabor frango e arroz) 3kg.png", highlight: false },
    { name: "Gran plus filhotes (sabor carne e arroz) 15kg", category: "Gran Plus", price: 175.00, img: "Gran plus filhotes (sabor carne e arroz).png", highlight: false },
    { name: "Gran plus filhotes (sabor carne e arroz) 3kg", category: "Gran Plus", price: 88.00, img: "Gran plus filhotes (sabor carne e arroz).png", highlight: false },
    { name: "Gran plus gato (sabor salmão e arroz) 10kg", category: "Gran Plus", price: 190.00, img: "Gran plus gato (sabor salmão e arroz) 10kg.png", highlight: false },
    { name: "Gran plus gato castrado (sabor frango e arroz) 3kg", category: "Gran Plus", price: 88.00, img: "Gran plus gato castrado (sabor frango e arroz) 3kg.png", highlight: false },
    { name: "Gran plus gato filhotes (sabor frango e arroz) 3kg", category: "Gran Plus", price: 88.00, img: "Gran plus gato filhotes (sabor frango e arroz) 3kg.png", highlight: false },

    // ---------------------------------------------------
    // MARCA: QUATREE
    // ---------------------------------------------------
    { name: "Quatree select raças pequenas (sabor frango, arroz e batata doce) 20kg", category: "Quatree", price: 220.00, img: "Quatree select racas pequenas (sabor frango, arroz e batata doce).png", highlight: false },
    { name: "Quatree select raças pequenas (sabor frango, arroz e batata doce) 10kg", category: "Quatree", price: 117.00, img: "Quatree select racas pequenas (sabor frango, arroz e batata doce).png", highlight: false },
    { name: "Quatree select raças medias e grandes (sabor frango, arroz e batata doce) 20kg", category: "Quatree", price: 200.00, img: "Quatree select racas medias e grandes (sabor frango, arroz e batata doce).png", highlight: false },
    { name: "Quatree select filhotes (sabor frango, arroz e batata doce) 20kg", category: "Quatree", price: 220.00, img: "Quatree select filhotes (sabor frango, arroz e batata doce).png", highlight: false },
    { name: "Quatree supreme raças pequenas (sabor frango, batata doce, brocolis e maçã) 15kg", category: "Quatree", price: 230.00, img: "Quatree supreme racas pequenas (sabor frango, batata doce, brocolis e maca).png", highlight: false },
    { name: "Quatree supreme raças pequenas (sabor frango, batata doce, brocolis e maçã) 2,5kg", category: "Quatree", price: 62.00, img: "Quatree supreme racas pequenas (sabor frango, batata doce, brocolis e maca).png", highlight: false },
    { name: "Quatree supreme raças medias e grandes (sabor frango, batata doce, brocolis e maçã) 15kg", category: "Quatree", price: 230.00, img: "Quatree supreme racas medias e grandes (sabor frango, batata doce, brocolis e maca).png", highlight: false },
    { name: "Quatree gourmet raças medias e grandes (sabor mix de carne) 15kg", category: "Quatree", price: 145.00, img: "Quatree gourmet racas medias e grandes (sabor mix de carne).png", highlight: false },
    { name: "Quatree supreme filhotes raças medias e grandes (sabor frango, batata doce, brocolis e maçã) 15kg", category: "Quatree", price: 263.00, img: "Quatree supreme filhotes racas medias e grandes (sabor frango, batata doce, brocolis e maca).png", highlight: false },
    { name: "Quatree gourmet filhotes raças medias e grandes (sabor carne e leite) 15kg", category: "Quatree", price: 175.00, img: "Quatree gourmet filhotes racas medias e grandes (sabor carne e leite).png", highlight: false },
    { name: "Quatree gourmet raças pequenas (sabor mix de carne) 10kg", category: "Quatree", price: 115.00, img: "Quatree gourmet racas pequenas (sabor mix de carne).png", highlight: false },
    { name: "Quatree supreme filhotes raças medias e grandes (sabor frango, batata doce, brocolis e maçã) 2,5kg", category: "Quatree", price: 65.00, img: "Quatree supreme filhotes racas medias e grandes (sabor frango, batata doce, brocolis e maca).png", highlight: false },
    { name: "Quatree supreme cão senior +7 raças pequenas 2,5kg", category: "Quatree", price: 68.00, img: "Quatree supreme cao senior +7 racas pequenas.png", highlight: false },
    { name: "Quatree supreme natural gato castrado (sabor salmão, batata doce, brocolis e maçã) 2,5kg", category: "Quatree", price: 70.00, img: "Quatree supreme natural gato castrado (sabor salmao, batata doce, brocolis e maca).png", highlight: false },
    { name: "Quatree supreme natural gato castrado (sabor frango, batata doce, brocolis e maçã) 1kg", category: "Quatree", price: 20.00, img: "Quatree supreme natural gato castrado (sabor frango, batata doce, brocolis e maca).png", highlight: false },
    // ---------------------------------------------------
    // MARCA: QUATREE
    // ---------------------------------------------------
    { name: "Quali day pro life sênior raças pequenas 2,5kg", category: "Quali day", price: 70.00, img: "Quali day pro life sênior raças pequenas.png", highlight: false },


    // ---------------------------------------------------
    // MARCA: BILLY DOG & BILLY CAT
    // ---------------------------------------------------
    { name: "Billy dog (sabor carne e batata doce)25kg", category: "Billy Dog & Cat", price: 200.00, img: "Billy dog (sabor carne e batata doce).png", highlight: false },
    { name: "Billy dog (sabor carne e batata doce) 15kg", category: "Billy Dog & Cat", price: 103.00, img: "Billy dog (sabor carne e batata doce).png", highlight: false },
    { name: "Billy dog (sabor carne e batata doce) 10kg", category: "Billy Dog & Cat", price: 75.00, img: "Billy dog (sabor carne e batata doce).png", highlight: false },
    { name: "Billy dog raças pequenas (sabor carne e batata doce) 15kg", category: "Billy Dog & Cat", price: 140.00, img: "Billy dog raças pequenas (sabor carne e batata doce).png", highlight: false },
    { name: "Billy cat select castrados (sabor frango e salmão) 15kg", category: "Billy Dog & Cat", price: 200.00, img: "Billy cat select castrados (sabor frango e salmão).png", highlight: false },
    { name: "Billy cat select filhotes (sabor carne, frango e leite) 15kg", category: "Billy Dog & Cat", price: 160.00, img: "Billy cat select filhotes (sabor carne, frango e leite).png", highlight: false },

    // ---------------------------------------------------
    // MARCA: NATURE
    // ---------------------------------------------------
    { name: "Nature raças pequenas e medias (sabor frango e peixe) 15kg", category: "Nature", price: 225.00, img: "Nature raças pequenas e medias (sabor frango e peixe).png", highlight: false },
    { name: "Nature pro light raças grandes 15kg", category: "Nature", price: 269.00, img: "Nature pro light raças grandes.png", highlight: false },
    { name: "Nature filhotes pro raças grandes 15kg", category: "Nature", price: 256.00, img: "Nature filhotes pro raças grandes.png", highlight: false },
    { name: "Nature filhotes formula raças pequenas e medias 15kg", category: "Nature", price: 225.00, img: "Nature filhotes formula raças pequenas e medias.png", highlight: false },
    { name: "Nature filhotes pro raças pequenas e medias 2,5kg", category: "Nature", price: 77.00, img: "Nature filhotes pro raças pequenas e medias.png", highlight: false },
    //{ name: "Nature formula pro hipoalergenico 10kg", category: "Nature", price: 370.00, img: "Nature formula hipoalergenico.png", highlight: false },
    { name: "Nature formula pro raças pequenas e medias 2,5kg", category: "Nature", price: 77.00, img: "Nature formula pro raças pequenas e medias.png", highlight: false },
    { name: "Nature formula gato (sabor peixe) 10kg", category: "Nature", price: 165.00, img: "Nature formula gato (sabor peixe).png", highlight: false },
    { name: "Nature formula gato castrado (sabor peixe) 10kg", category: "Nature", price: 180.00, img: "Nature formula gato castrado (sabor peixe).png", highlight: false },

    // ---------------------------------------------------
    // MARCA: ALCANIS
    // ---------------------------------------------------
    { name: "Alcanis raças grandes 15kg", category: "Alcanis", price: 175.00, img: "Alcanis raças grandes.png", highlight: false },
    { name: "Alcanis filhotes 15kg", category: "Alcanis", price: 185.00, img: "Alcanis filhotes.png", highlight: false },

    // ---------------------------------------------------
    // MARCA: AMMY DOG
    // ---------------------------------------------------
    { name: "Ammy dog raças grandes 15kg", category: "Ammy dog", price: 118.00, img: "Ammy dog racas grandes.png", highlight: false },
    { name: "Ammy dog raças pequenas e medias 15kg", category: "Ammy dog", price: 130.00, img: "Ammy dog racas pequenas e medias.png", highlight: false },
    { name: "Ammy dog raças pequenas e medias 10kg", category: "Ammy dog", price: 82.00, img: "Ammy dog racas pequenas e medias.png", highlight: false },
    { name: "Ammy dog protein BCAA 15kg", category: "Ammy dog", price: 130.00, img: "Ammy dog protein BCAA.png", highlight: false },
    { name: "Ammy dog protein BCAA 10kg", category: "Ammy dog", price: 82.00, img: "Ammy dog protein BCAA.png", highlight: false },
    { name: "Ammy dog filhotes (sabor carne e leite) 15kg", category: "Ammy dog", price: 147.00, img: "Ammy dog filhotes (sabor carne e leite).png", highlight: false },
    { name: "Ammy dog filhotes (sabor carne e leite) 10kg", category: "Ammy dog", price: 100.00, img: "Ammy dog filhotes (sabor carne e leite).png", highlight: false },

    // ---------------------------------------------------
    // MARCA: PITTY
    // ---------------------------------------------------
    { name: "Pitty (sabor carne) 15kg", category: "Pitty", price: 88.00, img: "Pitty (sabor carne).png", highlight: false },

    // ---------------------------------------------------
    // MARCA: VITTAMAX
    // ---------------------------------------------------
    { name: "Vittamax classic pro (sabor carne) 15kg", category: "Vittamax", price: 137.00, img: "Vittamax classic pro (sabor carne).png", highlight: false },
    { name: "Vittamax filhotes raças pequenas (sabor arroz e frango) 1kg", category: "Vittamax", price: 17.50, img: "Vittamax filhote racas pequenas (sabor arroz e frango).png", highlight: false },
    { name: "Vittamax raças pequenas (sabor carne) 15kg", category: "Vittamax", price: 178.00, img: "Vittamax racas pequenas (sabor carne).png", highlight: false },
    { name: "Vittamax raças pequenas (sabor arroz e frango) 2,5kg", category: "Vittamax", price: 39.00, img: "Vittamax racas pequenas (sabor carne).png", highlight: false },
    { name: "Vittamax raças pequenas (sabor arroz e frango) 1kg", category: "Vittamax", price: 17.00, img: "Vittamax racas pequenas (sabor carne).png", highlight: false },
    { name: "Vittamax gold 15kg", category: "Vittamax", price: 164.00, img: "Vittamax gold.png", highlight: false },
    { name: "Vittamax gold 1kg", category: "Vittamax", price: 15.40, img: "Vittamax gold.png", highlight: false },
    { name: "Vittamax natural (sabor carnes, frutas e cereais) 15kg", category: "Vittamax", price: 189.00, img: "Vittamax natural (sabor carnes, frutas e cereais).png", highlight: false },
    { name: "Vittamax natural (sabor carnes, frutas e cereais) 2,5kg", category: "Vittamax", price: 45.00, img: "Vittamax natural (sabor carnes, frutas e cereais).png", highlight: false },
    { name: "Vittamax natural (sabor carnes, frutas e cereais) 1kg", category: "Vittamax", price: 18.40, img: "Vittamax natural racas pequenas (sabor carnes, frutas e cereais).png", highlight: false },
    { name: "Vittamax natural filhotes (sabor carnes, frutas e cereais) 1kg", category: "Vittamax", price: 19.50, img: "Vittamax natural filhotes (sabor carnes, frutas e cereais).png", highlight: false },
    { name: "Vittamax raças medias e grandes (sabor arroz e frango) 15kg", category: "Vittamax", price: 140.00, img: "Vittamax racas medias e grandes (sabor arroz e frango).png", highlight: false },
    { name: "Vittamax filhotes 15kg", category: "Vittamax", price: 172.00, img: "Vittamax filhotes.png", highlight: false },
    { name: "Vittamax filhotes 2,3kg", category: "Vittamax", price: 39.00, img: "Vittamax filhotes.png", highlight: false },
    { name: "Vittamax filhotes 1kg", category: "Vittamax", price: 17.25, img: "Vittamax filhotes.png", highlight: false },
    { name: "Vittamax gato (sabor peixe) 25kg", category: "Vittamax", price: 299.00, img: "Vittamax gato (sabor peixe).png", highlight: false },
    { name: "Vittamax gato (sabor peixe) 10kg", category: "Vittamax", price: 140.00, img: "Vittamax gato (sabor peixe).png", highlight: false },
    { name: "Vittamax gato mix 1kg", category: "Vittamax", price: 17.00, img: "Vittamax gato mix.png", highlight: false },
    { name: "Vittamax gato peixe 1kg", category: "Vittamax", price: 17.00, img: "Vittamax gato peixe.png", highlight: false },
    { name: "Vittamax gato natural 1kg", category: "Vittamax", price: 21.00, img: "Vittamax gato natural.png", highlight: false },
    { name: "Vittamax gato castrado gold (sabor salmão) 25kg", category: "Vittamax", price: 310.00, img: "Vittamax gato castrado gold (sabor salmão).png", highlight: false },
    { name: "Vittamax gato castrado gold (sabor salmão) 1kg", category: "Vittamax", price: 21.15, img: "Vittamax gato castrado gold (sabor salmão).png", highlight: false },

    // ---------------------------------------------------
    // MARCA: QUARTZ
    // ---------------------------------------------------
    { name: "Quartz para cães de alta performance (sabor carne, frango e batata doce) 15kg", category: "Quartz", price: 180.00, img: "Quartz para cães de alta performance (sabor carne, frango e batata doce).png", highlight: false },

    // ---------------------------------------------------
    // MARCA: FAISCA
    // ---------------------------------------------------
    { name: "Faisca (sabor carne) 15kg", category: "Faisca", price: 70.00, img: "Faisca (sabor carne).png", highlight: false },
    { name: "Faisca (sabor carne) 7kg", category: "Faisca", price: 35.00, img: "Faisca (sabor carne).png", highlight: false },

    // ---------------------------------------------------
    // MARCA: SNOW (DOG & CAT)
    // ---------------------------------------------------
    { name: "Snow dog power raças medias e grandes (sabor frango, banana e amendoim) 15kg", category: "Snow", price: 200.00, img: "Snow dog power raças medias e grandes (sabor frango, banana e amendoim).png", highlight: false },
    { name: "Snow dog raças pequenas e minis (sabor cordeiro e hortelã) 15kg", category: "Snow", price: 149.00, img: "Snow dog raças pequenas e minis (sabor cordeiro e hortelã).png", highlight: false },
    { name: "Snow cat (sabores do mar) 25kg", category: "Snow", price: 245.00, img: "Snow cat (sabores do mar).png", highlight: false },
    { name: "Snow cat (sabor peixe) 25kg", category: "Snow", price: 249.00, img: "Snow cat (sabor peixe).png", highlight: false },
    { name: "Snow cat (sabor peixe) 10kg", category: "Snow", price: 105.00, img: "Snow cat (sabor peixe).png", highlight: false },

    // ---------------------------------------------------
    // MARCA: GARF6
    // ---------------------------------------------------
    { name: "Garf mix 25kg", category: "Garf", price: 200.00, img: "Garf mix.png", highlight: false },
    { name: "Garf mix 10kg", category: "Garf", price: 80.00, img: "Garf mix.png", highlight: false },

    // ---------------------------------------------------
    // MARCA: WHISKAS
    // ---------------------------------------------------
    { name: "Whiskas (sabor peixe) 15kg", category: "Whiskas", price: 180.00, img: "Whiskas (sabor peixe).png", highlight: false },
    { name: "Whiskas filhotes (sabor carne) 10kg", category: "Whiskas", price: 194.00, img: "Whiskas filhotes (sabor carne).png", highlight: false },
    { name: "Whiskas (sabor carne) 900g", category: "Whiskas", price: 19.99, img: "Whiskas (sabor carne).png", highlight: false },

    // ---------------------------------------------------
    // MARCA: RECEITA ESPECIAL
    // ---------------------------------------------------
    { name: "Receita especial raças grandes 15kg", category: "Receita especial", price: 194.00, img: "Receita especial raças grandes.png", highlight: false },
    { name: "Receita especial raças pequenas e medias 15kg", category: "Receita especial", price: 194.00, img: "Receita especial raças pequenas e medias.png", highlight: false },
    { name: "Receita especial filhotes 15kg", category: "Receita especial", price: 194.00, img: "Receita especial filhotes.png", highlight: false },
    { name: "Receita especial gato 1kg", category: "Receita especial", price: 15.00, img: "Receita especial gato.png", highlight: false },
    { name: "Receita especial gato castrado 1kg", category: "Receita especial", price: 20.00, img: "Receita especial gato castrado.png", highlight: false },

    // ---------------------------------------------------
    // MARCA: EVOLUTE
    // ---------------------------------------------------
    { name: "Evolute raças pequenas e medias 15kg", category: "Evolute", price: 172.90, img: "Evolute racas pequenas e medias.png", highlight: false },
    { name: "Evolute raças grandes 1kg", category: "Evolute", price: 14.00, img: "Evolute racas grande.png", highlight: false },
    { name: "Evolute filhotes 1kg", category: "Evolute", price: 14.00, img: "Evolute filhotes.png", highlight: false },

    // =======================================================
    // PRODUTOS PARA AVES (ABA: Produtos para Aves)
    // =======================================================
    { name: "Milho (L)", category: "Sementes", price: 2.50, img: "Milho.png", highlight: false, aba: "Produtos para Aves" },
    { name: "Milho moido (L)", category: "Sementes", price: 2.50, img: "Milho moido.png", highlight: false, aba: "Produtos para Aves" },
    { name: "Semente de girassol (kg)", category: "Sementes", price: 10.00, img: "Semente de girassol.png", highlight: false, aba: "Produtos para Aves" },
    { name: "Semente de girassol gigante (kg)", category: "Sementes", price: 16.00, img: "Semente de girassol.png", highlight: false, aba: "Produtos para Aves" },
    { name: "Semente para papagio (kg)", category: "Sementes", price: 16.00, img: "Semente para papagio.png", highlight: false, aba: "Produtos para Aves" },
    { name: "Semente para calopsita (kg)", category: "Sementes", price: 12.00, img: "Semente para calopsita.png", highlight: false, aba: "Produtos para Aves" },
    { name: "Semente para coleiro (kg)", category: "Sementes", price: 10.50, img: "Semente para coleiro.png", highlight: false, aba: "Produtos para Aves" },
    { name: "Semente para canario (kg)", category: "Sementes", price: 11.99, img: "Semente para canario.png", highlight: false, aba: "Produtos para Aves" },
    { name: "Painco mileto (kg)", category: "Sementes", price: 29.99, img: "Painco mileto.png", highlight: false, aba: "Produtos para Aves" },
    { name: "Alimento completo para passaros Coleiro", category: "Sementes", price: 21.99, img: "Alimento completo para passaros Coleiro.png", highlight: false, aba: "Produtos para Aves" },
    //Ração para aves
    { name: "Pintovita 25kg", category: "Ração para aves", price: 11.99, img: "Pintovita.png", highlight: false, aba: "Produtos para Aves" },
    { name: "Pintovita 10kg", category: "Ração para aves", price: 11.99, img: "Pintovita.png", highlight: false, aba: "Produtos para Aves" },
    { name: "Pintovita 5kg", category: "Ração para aves", price: 11.99, img: "Pintovita.png", highlight: false, aba: "Produtos para Aves" },
    //Acessórios para aves
    { name: "Banheira com gancho", category: "Acessórios para aves", price: 5.00, img: "Banheira com gancho.png", highlight: false, aba: "Produtos para Aves" },
    { name: "Comedouro 1 furo com gancho", category: "Acessórios para aves", price: 4.50, img: "Comedouro 1 furo com gancho.png", highlight: false, aba: "Produtos para Aves" },
    { name: "Comedouro 2 furos com gancho", category: "Acessórios para aves", price: 7.99, img: "Comedouro 2 furos com gancho.png", highlight: false, aba: "Produtos para Aves" },
    { name: "Porta vitamina pequeno", category: "Acessórios para aves", price: 3.50, img: "Porta vitamina pequeno.png", highlight: false, aba: "Produtos para Aves" },
    { name: "Porta vitamina medio", category: "Acessórios para aves", price: 4.50, img: "Porta vitamina pequeno.png", highlight: false, aba: "Produtos para Aves" },
    { name: "Porta vitamina grande", category: "Acessórios para aves", price: 4.50, img: "Porta vitamina pequeno.png", highlight: false, aba: "Produtos para Aves" },
    { name: "Bebedouro reto", category: "Acessórios para aves", price: 4.00, img: "Bebedouro reto.png", highlight: false, aba: "Produtos para Aves" },
    { name: "Bebedouro tubular caçula palito", category: "Acessórios para aves", price: 4.00, img: "Bebedouro tubular cacula palito.png", highlight: false, aba: "Produtos para Aves" },

    // =======================================================
    // MEDICAMENTOS E INSETICIDAS (ABA: Medicamentos Pets)
    // =======================================================
    { name: "Chemitril para cães 150mg", category: "Medicamentos", price: 79.90, img: "Chemitril para cães 150mg.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Chemitril para gatos", category: "Medicamentos", price: 20.00, img: "Chemitril para gatos.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Chemitril 50mg", category: "Medicamentos", price: 59.90, img: "Chemitril 50mg.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Biodex", category: "Medicamentos", price: 24.99, img: "Biodex.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Dipirona 25% pradodog", category: "Medicamentos", price: 19.90, img: "Dipirona.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Mercepton oral", category: "Medicamentos", price: 29.99, img: "Mercepton oral.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Antitóxico oral", category: "Medicamentos", price: 20.00, img: "Antitóxico oral.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Calminex pomada", category: "Medicamentos", price: 30.00, img: "Calminex pomada.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Ganadol pomada", category: "Medicamentos", price: 59.90, img: "Ganadol pomada.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Cikadol pomada", category: "Medicamentos", price: 69.90, img: "Cikadol pomada.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Unguento 50g", category: "Medicamentos", price: 26.00, img: "Unguento 50g.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Capstar cães 57mg", category: "Medicamentos", price: 30.00, img: "Capstar cães 57mg.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Capstar cães e gatos 11,4mg", category: "Medicamentos", price: 20.00, img: "Capstar cães e gatos 11,4mg.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Metilvet cães e gatos 5mg", category: "Medicamentos", price: 50.00, img: "Metilvet cães e gatos 5mg.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Ketofen 5mg", category: "Medicamentos", price: 34.99, img: "Ketofen 5mg.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Ketofen 20mg", category: "Medicamentos", price: 59.99, img: "Ketofen 20mg.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Celesporin 150mg", category: "Medicamentos", price: 80.99, img: "Celesporin 150mg.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Doxitrat 80mg", category: "Medicamentos", price: 39.99, img: "Doxitrat 80mg.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Gaviz V omeprazol 20mg", category: "Medicamentos", price: 5.99, img: "Gaviz V omeprazol 20mg.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Calmavet 30ml", category: "Medicamentos", price: 49.90, img: "Calmavet 30ml.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Otodermin 20ml", category: "Medicamentos", price: 41.00, img: "Otodermin 20ml.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Otovet 20ml", category: "Medicamentos", price: 47.60, img: "Otovet 20ml.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Colírio 20ml", category: "Medicamentos", price: 24.99, img: "Colirio.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Colírio 15ml", category: "Medicamentos", price: 0.00, img: "Colirio.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Inibidex", category: "Medicamentos", price: 10.00, img: "Inibidex.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Tussedan 100ml", category: "Medicamentos", price: 60.00, img: "Tussedan 100ml.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Tossicanis 90ml", category: "Medicamentos", price: 49.90, img: "Tossicanis 90ml.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Toss-pet 90ml", category: "Medicamentos", price: 39.90, img: "Toss-pet 90ml.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Probvet 14g", category: "Medicamentos", price: 24.99, img: "Probvet 14g.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Matacura sabonete", category: "Medicamentos", price: 15.00, img: "Matacura sabonete.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Matabicheiras forte SV", category: "Medicamentos", price: 15.90, img: "Matabicheiras forte SV.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Indubras prata", category: "Medicamentos", price: 19.90, img: "Indubras prata.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Terracam", category: "Medicamentos", price: 0.00, img: "Terracam.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Otovet 100ml", category: "Medicamentos", price: 29.90, img: "Otovet 100ml.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Kit otovet", category: "Medicamentos", price: 65.85, img: "Kit otovet.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Mectimax 3mg", category: "Medicamentos", price: 0.00, img: "Mectimax 3mg.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Carrapatox 20ml", category: "Medicamentos", price: 10.00, img: "Carrapatox 20ml.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Butox 20ml", category: "Medicamentos", price: 7.99, img: "Butox 20ml.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Sarniran 100ml", category: "Medicamentos", price: 39.99, img: "Sarniran 100ml.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Frontline para cães de 1~10kg", category: "Medicamentos", price: 40.00, img: "Frontline para cães de 1~10kg.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Sabonete coconut 80g", category: "Medicamentos", price: 8.00, img: "Sabonete coconut 80g.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Sabonete tiuran 80g", category: "Medicamentos", price: 39.99, img: "Sabonete tiuran 80g.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Shampoo e condicionador clorexidina 500ml", category: "Medicamentos", price: 28.00, img: "Shampoo e condicionador clorexidina 500ml.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Shampoo e condicionador 6 em 1 500ml", category: "Medicamentos", price: 25.00, img: "Shampoo e condicionador 6 em 1 500ml.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Ultra lac", category: "Medicamentos", price: 160.00, img: "Ultra lac.png", highlight: true, aba: "Medicamentos Pets" },
    { name: "Bombadog", category: "Medicamentos", price: 120.00, img: "Bombadog.png", highlight: true, aba: "Medicamentos Pets" },
    { name: "Bombadog gold", category: "Medicamentos", price: 160.00, img: "Bombadog gold.png", highlight: true, aba: "Medicamentos Pets" },
    { name: "Calciofarm mix 120 ml", category: "Medicamentos", price: 40.00, img: "Calciofarm mix 120 ml.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Calciofarm mix 30 ml", category: "Medicamentos", price: 21.00, img: "Calciofarm mix 30 ml.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Glicopan pet 125ml", category: "Medicamentos", price: 76.00, img: "Glicopan pet 125ml.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Glicopan pet 30ml", category: "Medicamentos", price: 76.00, img: "Glicopan pet 30ml.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Hemolitan 60ml", category: "Medicamentos", price: 69.90, img: "Hemolitan 60ml.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Hemolitan 30ml", category: "Medicamentos", price: 59.00, img: "Hemolitan 30ml.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Linovit Raças pequenas", category: "Medicamentos", price: 20.00, img: "Linovit Raças pequenas.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Vitagold potenciado", category: "Medicamentos", price: 40.00, img: "Vitagold potenciado.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Sana.gogo suplemento para aves 20ml", category: "Medicamentos", price: 16.99, img: "Sana.gogo suplemento para aves 20ml.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Monovin A 20ml", category: "Medicamentos", price: 40.00, img: "Monovin A 20ml.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Arvopet", category: "Medicamentos", price: 10.00, img: "Arvopet.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Thuya avicula simões", category: "Medicamentos", price: 8.40, img: "Thuya avicula simões.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Thuya avicula naturrich", category: "Medicamentos", price: 8.50, img: "Thuya avicula naturrich.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Mosquito", category: "Medicamentos", price: 12.00, img: "Mosquito.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Defenza fluralaner 45mg 2~4,5kg", category: "Medicamentos", price: 58.00, img: "Defenza fluralaner 45mg 2~4,5kg.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Defenza fluralaner 100mg 4,5~10kg", category: "Medicamentos", price: 60.00, img: "Defenza fluralaner 100mg 4,5~10kg.png", highlight: true, aba: "Medicamentos Pets" },
    { name: "Defenza fluralaner 200mg 10~20kg", category: "Medicamentos", price: 68.00, img: "Defenza fluralaner 200mg 10~20kg.png", highlight: true, aba: "Medicamentos Pets" },
    { name: "Defenza fluralaner 400mg 20~40kg", category: "Medicamentos", price: 94.00, img: "Defenza fluralaner 400mg 20~40kg.png", highlight: true, aba: "Medicamentos Pets" },
    { name: "Defenza fluralaner 560mg 40~56kg", category: "Medicamentos", price: 105.00, img: "Defenza fluralaner 560mg 40~56kg.png", highlight: true, aba: "Medicamentos Pets" },
    { name: "Nexgard spectra 30,1-60kg", category: "Medicamentos", price: 149.90, img: "Nexgard spectra 30,1-60kg.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Nexgard spectra 3,6-7,5kg", category: "Medicamentos", price: 70.00, img: "Nexgard spectra 3,6-7,5kg.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Nexgard spectra 2-3,5kg", category: "Medicamentos", price: 85.90, img: "Nexgard spectra 2-3,5kg.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Nexgard afoxolaneer 25,1-50kg", category: "Medicamentos", price: 119.00, img: "Nexgard afoxolaneer 25,1-50kg.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Simparic 10mg", category: "Medicamentos", price: 100.00, img: "Simparic 10mg.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Simparic 20mg", category: "Medicamentos", price: 110.00, img: "Simparic 20mg.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Simparic 40mg", category: "Medicamentos", price: 130.00, img: "Simparic 40mg.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Vermex plus", category: "Medicamentos", price: 23.00, img: "Vermex plus.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Vermex", category: "Medicamentos", price: 23.00, img: "Vermex.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Chemital puppy 20ml", category: "Medicamentos", price: 35.00, img: "Chemital puppy 20ml.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Chemital plus", category: "Medicamentos", price: 25.00, img: "Chemital plus.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Mectimax 12mg", category: "Medicamentos", price: 35.99, img: "Mectimax 12mg.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Canex composto para cães de 10kg", category: "Medicamentos", price: 10.50, img: "Canex composto para cães de 10kg.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Vermivet composto", category: "Medicamentos", price: 30.00, img: "Vermivet composto.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Vermiver filhote 20ml", category: "Medicamentos", price: 65.00, img: "Vermiver filhote 20ml.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Natu verm comprimido", category: "Medicamentos", price: 10.00, img: "Natu verm comprimido.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Natu verm plus 4cp/10kg", category: "Medicamentos", price: 17.00, img: "Natu verm plus 4cp10kg.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Natu verm plus 2cp/25kg", category: "Medicamentos", price: 20.00, img: "Natu verm plus 2cp25kg.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Avitrin VR", category: "Medicamentos", price: 29.90, img: "Avitrin VR.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Avitrin reprodução", category: "Medicamentos", price: 35.00, img: "Avitrin reprodução.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Avitrin Canto", category: "Medicamentos", price: 28.00, img: "Avitrin Canto.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Avitrin PS", category: "Medicamentos", price: 30.00, img: "Avitrin PS.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Coccidex aarão", category: "Medicamentos", price: 5.00, img: "Coccidex aarão.png", highlight: false, aba: "Medicamentos Pets" },

    { name: "Thornado", category: "Inseticidas", price: 6.99, img: "Thornado.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Kellmat 25g", category: "Inseticidas", price: 5.00, img: "Kellmat 25g.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Kelldrin 30ml", category: "Inseticidas", price: 14.99, img: "Kelldrin 30ml.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Poderos 25g", category: "Inseticidas", price: 5.00, img: "Poderos 25g.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Iscanill 50g", category: "Inseticidas", price: 5.00, img: "Iscanill 50g.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Rodilon Pellets isca raticida", category: "Inseticidas", price: 5.30, img: "Rodilon Pellets isca raticida.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "Cola rato", category: "Inseticidas", price: 6.00, img: "Cola rato.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "TalfonTop 100g", category: "Inseticidas", price: 5.00, img: "TalfonTop 100g.png", highlight: false, aba: "Medicamentos Pets" },
    { name: "TalfonTop 1kg", category: "Inseticidas", price: 36.00, img: "TalfonTop 1kg.png", highlight: false, aba: "Medicamentos Pets" },

    // =======================================================
    // ACESSÓRIOS PARA PETS (ABA: Acessórios para Pets)
    // =======================================================
    { name: "Escova para pelos", category: "Acessórios", price: 30.00, img: "Escova para pelos.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Escova de plastico para pelos", category: "Acessórios", price: 20.00, img: "Escova de plastico para pelos.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Desembolo para pelos", category: "Acessórios", price: 39.00, img: "Desembolo para pelos.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Cortador de unhas", category: "Acessórios", price: 20.00, img: "Cortador de unhas.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Rasqueadeira cabo de madeira para pelos", category: "Acessórios", price: 21.99, img: "Rasqueadeira cabo de madeira para pelos.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Pente para grooming", category: "Acessórios", price: 14.99, img: "Pente para grooming.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Borboleta na vara para gato", category: "Acessórios", price: 30.00, img: "Borboleta na vara para gato.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Kit mamadeira", category: "Acessórios", price: 19.90, img: "Kit mamadeira.png", highlight: false, aba: "Acessórios para Pets" },

    { name: "Casa transportadora N1", category: "Casas e camas", price: 19.99, img: "Casa transportadora.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Casa transportadora N2", category: "Casas e camas", price: 29.99, img: "Casa transportadora.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Casa transportadora N3", category: "Casas e camas", price: 39.99, img: "Casa transportadora.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Casa transportadora N4", category: "Casas e camas", price: 49.99, img: "Casa transportadora.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Casinha N1", category: "Casas e camas", price: 39.90, img: "Casinha.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Casinha N2", category: "Casas e camas", price: 49.90, img: "Casinha.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Casinha N4", category: "Casas e camas", price: 199.90, img: "Casinha.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Cama aviper tamanho 1", category: "Casas e camas", price: 29.00, img: "Cama aviper tamanho.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Cama aviper tamanho 4", category: "Casas e camas", price: 65.00, img: "Cama aviper tamanho.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Cama aviper tamanho 5", category: "Casas e camas", price: 82.00, img: "Cama aviper tamanho.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Cama Fofucho's pet azul (g)", category: "Casas e camas", price: 135.00, img: "Cama Fofucho's pet azul.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Cama Fofucho's pet vermelha (m)", category: "Casas e camas", price: 99.00, img: "Cama Fofucho's pet vermelha.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Cama Fofucho's pet roza (p)", category: "Casas e camas", price: 95.00, img: "Cama Fofucho's pet roza.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Cama dogs bed tamanho 2", category: "Casas e camas", price: 39.90, img: "Cama dogs bed tamanho 2.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Cama Pró Canine tamanho 2", category: "Casas e camas", price: 39.90, img: "Cama Pró Canine tamanho 2.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Cama colchão Fofucho's pet (m)", category: "Casas e camas", price: 85.00, img: "Cama colchão Fofucho's pet (m).png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Cama colchão Fofucho's pet (g)", category: "Casas e camas", price: 120.00, img: "Cama colchão Fofucho's pet (m).png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Cama colchão Chickâo (m)", category: "Casas e camas", price: 89.99, img: "Cama colchão Chickâo (m).png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Cama colchão Chickâo (p)", category: "Casas e camas", price: 49.90, img: "Cama colchão Chickâo (m).png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Casinha de tecido transportadora quadrada", category: "Casas e camas", price: 149.00, img: "Casinha de tecido transportadora quadrada.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Casinha de tecido transportadora arredondada (p)", category: "Casas e camas", price: 99.00, img: "Casinha de tecido transportadora arredondada.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Casinha de tecido transportadora arredondada (m)", category: "Casas e camas", price: 135.00, img: "Casinha de tecido transportadora arredondada.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Bolsa de tecido transportadora arredondada (p)", category: "Casas e camas", price: 99.00, img: "Bolsa de tecido transportadora arredondada.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Bolsa de tecido transportadora arredondada (m)", category: "Casas e camas", price: 129.00, img: "Bolsa de tecido transportadora arredondada.png", highlight: false, aba: "Acessórios para Pets" },

    { name: "Comedor duplo", category: "Comedor", price: 20.00, img: "Comedor duplo.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Comedor duplo (G)", category: "Comedor", price: 30.00, img: "Comedor duplo (G).png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Comedor duplo com suporte para garrafa dagua", category: "Comedor", price: 22.00, img: "Comedor duplo com suporte para garrafa dagua.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Comedor duplo formato de sapo", category: "Comedor", price: 25.00, img: "Comedor duplo formato de sapo.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Comedor suspenso duplo", category: "Comedor", price: 30.00, img: "Comedor suspenso duplo.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Comedor em formato de cachorro", category: "Comedor", price: 34.99, img: "Comedor em formato de cachorro.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Comedor de plastico com valeta d'agua(m)", category: "Comedor", price: 9.99, img: "Comedor de plastico com valeta d'agua.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Comedor de plastico com valeta d'agua (p)", category: "Comedor", price: 7.99, img: "Comedor de plastico com valeta d'agua.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Comedor de plastico transparente com valeta d'agua (p)", category: "Comedor", price: 7.00, img: "Comedor de plastico transparente com valeta d'agua.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Comedor de plastico com valeta d'agua (g)", category: "Comedor", price: 11.99, img: "Comedor de plastico com valeta d'agua.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Comedor de plastico (gg)", category: "Comedor", price: 40.00, img: "Comedor de plastico (gg).png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Comedor de metal (p)", category: "Comedor", price: 19.90, img: "Comedor de metal.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Comedor de metal (m)", category: "Comedor", price: 45.00, img: "Comedor de metal.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Comedor de metal com valeta d'agua (m)", category: "Comedor", price: 47.00, img: "Comedor de metal com valeta d'agua.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Comedor de metal com valeta d'agua (g)", category: "Comedor", price: 58.00, img: "Comedor de metal com valeta d'agua.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Comedor de aluminiu (m)", category: "Comedor", price: 35.00, img: "Comedor de aluminiu.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Comedor suspenso duplo para gatos", category: "Comedor", price: 15.00, img: "Comedor suspenso duplo para gatos.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Comedor suspenso para gatos", category: "Comedor", price: 15.00, img: "Comedor suspenso para gatos.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Comedor suspenso para cães", category: "Comedor", price: 15.00, img: "Comedor suspenso para caes.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Bebedouro para cães com pelos longos (bigodes)", category: "Comedor", price: 15.00, img: "Bebedouro para cães com pelos longos (bigodes).png", highlight: false, aba: "Acessórios para Pets" },

    { name: "Galinha de borracha (p)", category: "Brinquedos", price: 5.99, img: "Galinha de borracha.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Galinha de borracha (m)", category: "Brinquedos", price: 11.99, img: "Galinha de borracha.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Galinha de borracha (g)", category: "Brinquedos", price: 19.99, img: "Galinha de borracha.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Chinelo de pano", category: "Brinquedos", price: 20.00, img: "Chinelo de pano.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Pelucia de garrafa", category: "Brinquedos", price: 49.90, img: "Pelucia de garrafa.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Cabo de guerra com bolinhas", category: "Brinquedos", price: 69.90, img: "Cabo de guerra com bolinhas.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Pneu de brinquedo (G)", category: "Brinquedos", price: 40.00, img: "Pneu de brinquedo.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Pneu de brinquedo (M)", category: "Brinquedos", price: 34.99, img: "Pneu de brinquedo.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Cenoura de borracha", category: "Brinquedos", price: 20.00, img: "Cenoura de borracha.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Milho de borracha", category: "Brinquedos", price: 20.00, img: "Milho de borracha.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Botão patinha", category: "Brinquedos", price: 24.90, img: "Botão patinha.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Bolinha em formato de osso de borracha", category: "Brinquedos", price: 10.00, img: "Bolinha em formato de osso de borracha.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Brinquedos de morder de borracha (diversos formatos)", category: "Brinquedos", price: 12.00, img: "Brinquedos de morder de borracha (diversos formatos).png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Chapeu de cangaceiro", category: "Brinquedos", price: 30.00, img: "Chapeu de cangaceiro.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Bolinha ninho", category: "Brinquedos", price: 20.00, img: "Bolinha ninho.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Mordedor de borracha", category: "Brinquedos", price: 10.00, img: "Mordedor de borracha.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Pelucia peixe", category: "Brinquedos", price: 38.90, img: "Pelucia peixe.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Bola de borracha com pontas 2D pet", category: "Brinquedos", price: 40.00, img: "Bola de borracha com pontas 2D pet.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Base de carpete com bola fixada na mola", category: "Brinquedos", price: 29.90, img: "Base de carpete com bola fixada na mola.png", highlight: false, aba: "Acessórios para Pets" },

    { name: "Peitoral + guia N0", category: "Coleiras e guias", price: 11.00, img: "Peitoral + guia.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Peitoral + guia N0 de setin", category: "Coleiras e guias", price: 20.00, img: "Peitoral + guia de setin.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Peitoral + guia N2", category: "Coleiras e guias", price: 14.00, img: "Peitoral + guia.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Peitoral + guia de setin N2", category: "Coleiras e guias", price: 25.00, img: "Peitoral + guia de setin.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Peitoral + guia N3", category: "Coleiras e guias", price: 15.00, img: "Peitoral + guia.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Peitoral + guia N3 de setin", category: "Coleiras e guias", price: 23.00, img: "Peitoral + guia de setin.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Peitoral + guia N4", category: "Coleiras e guias", price: 20.00, img: "Peitoral + guia.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Peitoral + guia N5", category: "Coleiras e guias", price: 22.00, img: "Peitoral + guia.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Focinheira", category: "Coleiras e guias", price: 29.90, img: "Focinheira.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Focinheira de metal", category: "Coleiras e guias", price: 29.90, img: "Focinheira de metal.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Coleira para gato com pingente", category: "Coleiras e guias", price: 15.00, img: "Coleira para gato com pingente.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Coleira com pingente em formato de osso personalizavel (m)", category: "Coleiras e guias", price: 20.00, img: "Coleira com pingente em formato de osso personalizavel.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Coleira com pingente em formato de osso personalizavel (p)", category: "Coleiras e guias", price: 9.00, img: "Coleira com pingente em formato de osso personalizavel.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Coleira de couro com pingente redondo personalizavel", category: "Coleiras e guias", price: 12.00, img: "Coleira de couro com pingente redondo personalizavel.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Coleira pra gato com strass (gato)", category: "Coleiras e guias", price: 20.00, img: "Coleira pra gato com strass (gato).png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Coleira com guia", category: "Coleiras e guias", price: 15.00, img: "Coleira com guia.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Coleira de plastico", category: "Coleiras e guias", price: 18.00, img: "Coleira de plastico.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Fucinheira de metal", category: "Coleiras e guias", price: 40.00, img: "Fucinheira de metal.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Peitoral confortavel (p)", category: "Coleiras e guias", price: 19.90, img: "Peitoral confortavel.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Peitoral confortavel (m)", category: "Coleiras e guias", price: 19.90, img: "Peitoral confortavel.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Coleira de nylon chata (m)", category: "Coleiras e guias", price: 15.00, img: "Coleira de nylon chata.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Coleira de nylon chata (p)", category: "Coleiras e guias", price: 11.00, img: "Coleira de nylon chata.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Coleira de nylon chata (g)", category: "Coleiras e guias", price: 18.00, img: "Coleira de nylon chata.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Coleira nylon chato reforçado listrada", category: "Coleiras e guias", price: 35.00, img: "Coleira nylon chato reforçado listrada.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Coleira de couro (p)", category: "Coleiras e guias", price: 18.00, img: "Coleira de couro.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Coleira de couro (g)", category: "Coleiras e guias", price: 30.00, img: "Coleira de couro.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Cinto", category: "Coleiras e guias", price: 20.00, img: "Cinto.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Guia + peitoral nailon", category: "Coleiras e guias", price: 22.00, img: "Guia + peitoral nailon.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Guia retratil 3m", category: "Coleiras e guias", price: 39.90, img: "Guia retratil 3m.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Guia de silicone Neopro", category: "Coleiras e guias", price: 25.00, img: "Guia de silicone Neopro.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Guia mãos livres", category: "Coleiras e guias", price: 53.90, img: "Guia maos livres.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Guia de nylon chata (G)", category: "Coleiras e guias", price: 20.00, img: "Guia de nylon chata.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Guia de nylon chata (p)", category: "Coleiras e guias", price: 12.00, img: "Guia de nylon chata.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Guia nylon com estofado", category: "Coleiras e guias", price: 35.00, img: "Guia nylon com estofado.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Guia de nylon", category: "Coleiras e guias", price: 28.00, img: "Guia de nylon.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Guia mais peitoral de setin Casa de patas", category: "Coleiras e guias", price: 35.00, img: "Guia mais peitoral de setin Casa de patas.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Guia mais peitoral de nylon chato (m)", category: "Coleiras e guias", price: 32.00, img: "Guia mais peitoral de nylon chato.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Guia mais peitoral de nylon chato (g)", category: "Coleiras e guias", price: 32.00, img: "Guia mais peitoral de nylon chato.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Guia meia corrente meia nylon 16mmx35cm (m)", category: "Coleiras e guias", price: 35.00, img: "Guia meia corrente meia nylon 16mmx35cm.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Guia meia corrente meia nylon 16mmx60cm (g)", category: "Coleiras e guias", price: 40.00, img: "Guia meia corrente meia nylon 16mmx60cm.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Guia mais peitoral de nylon chato (M)", category: "Coleiras e guias", price: 35.00, img: "Guia mais peitoral de nylon chato.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Guia mais peitoral de nylon chato (g)", category: "Coleiras e guias", price: 40.00, img: "Guia mais peitoral de nylon chato.png", highlight: false, aba: "Acessórios para Pets" },

    { name: "Enforcador triplo chato 3,0x70", category: "Enforcador de metal", price: 49.00, img: "Enforcador triplo chato.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Enforcador triplo chato 2,5x50", category: "Enforcador de metal", price: 40.00, img: "Enforcador triplo chato.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Enforcador triplo chato 2,5x45", category: "Enforcador de metal", price: 33.00, img: "Enforcador triplo chato.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Enforcador triplo chato 2,5x40", category: "Enforcador de metal", price: 32.00, img: "Enforcador triplo chato.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Enforcador triplo chato 2,5x30", category: "Enforcador de metal", price: 26.00, img: "Enforcador triplo chato.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Enforcador triplo chato 2,0x20", category: "Enforcador de metal", price: 18.00, img: "Enforcador triplo chato.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Enforcador duplo chato 3,0x80", category: "Enforcador de metal", price: 38.00, img: "Enforcador duplo chato.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Enforcador duplo chato 2,5x45", category: "Enforcador de metal", price: 32.00, img: "Enforcador duplo chato.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Enforcador duplo chato 2,5x60", category: "Enforcador de metal", price: 30.00, img: "Enforcador duplo chato.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Enforcador duplo chato 2,5x70", category: "Enforcador de metal", price: 30.00, img: "Enforcador duplo chato.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Enforcador duplo chato 2,5x50", category: "Enforcador de metal", price: 22.00, img: "Enforcador duplo chato.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Enforcador único elo reto 3,5x50", category: "Enforcador de metal", price: 35.00, img: "Enforcador único elo reto.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Enforcador único elo reto 4,0x70", category: "Enforcador de metal", price: 30.00, img: "Enforcador único elo reto.png", highlight: false, aba: "Acessórios para Pets" },
    { name: "Enforcador único elo reto 2,0x40", category: "Enforcador de metal", price: 15.00, img: "Enforcador único elo reto.png", highlight: false, aba: "Acessórios para Pets" },

    // =======================================================
    // HIGIENE ANIMAL (ABA: Higiene)
    // =======================================================
    { name: "Shampoo neutro procão 500ml", category: "Shampoos", price: 18.00, img: "Shampoo neutro procao 500ml.png", highlight: false, aba: "Higiene" },
    { name: "Shampoo filhote procão 500ml", category: "Shampoos", price: 18.00, img: "Shampoo filhote procao 500ml.png", highlight: false, aba: "Higiene" },
    { name: "Shampoo Strawberry + marshmallow avipet 700ml", category: "Shampoos", price: 18.00, img: "Shampoo Strawberry + marshmallow avipet 700ml.png", highlight: false, aba: "Higiene" },
    { name: "Shampoo aloe vera avipet 700ml", category: "Shampoos", price: 18.00, img: "Shampoo aloe vera avipet 700ml.png", highlight: false, aba: "Higiene" },
    { name: "Shampoo sensitive skin avipet 700ml", category: "Shampoos", price: 18.00, img: "Shampoo sensitive skin avipet 700ml.png", highlight: false, aba: "Higiene" },
    { name: "Shampoo neutro natural avipet 700ml", category: "Shampoos", price: 18.00, img: "Shampoo neutro natural avipet 700ml.png", highlight: false, aba: "Higiene" },
    { name: "Shampoo filhotes puppies natural avipet 700ml", category: "Shampoos", price: 18.00, img: "Shampoo filhotes puppies natural avipet 700ml.png", highlight: false, aba: "Higiene" },
    { name: "Shampoo pró canine plus 2x1 coco 700ml", category: "Shampoos", price: 18.00, img: "Shampoo pro canine plus 2x1 coco 700ml.png", highlight: false, aba: "Higiene" },
    { name: "Shampoo neutro D-pantenol uau au 500ml", category: "Shampoos", price: 24.99, img: "Shampoo neutro D-pantenol uau au 500ml.png", highlight: false, aba: "Higiene" },
    { name: "Shampoo pelos caros D-pantenol uau au 500ml", category: "Shampoos", price: 24.99, img: "Shampoo pelos caros D-pantenol uau au 500ml.png", highlight: false, aba: "Higiene" },
    { name: "Shampoo dermoprotetor bem querer 300ml", category: "Shampoos", price: 69.90, img: "Shampoo dermoprotetor bem querer 300ml.png", highlight: false, aba: "Higiene" },

    { name: "Tapete higiênico gold pads para cães 60x60cm", category: "Anti-xixi/coco", price: 3.00, img: "Tapete higienico gold pads para caes 60x60cm.png", highlight: false, aba: "Higiene" },
    { name: "Tapete higiênico pro max 60x55cm", category: "Anti-xixi/coco", price: 12.00, img: "Tapete higienico pro max 60x55cm.png", highlight: false, aba: "Higiene" },
    { name: "Areia para gatos Avipet grãos tradicionais 4kg", category: "Anti-xixi/coco", price: 8.00, img: "Areia para gatos Avipet grãos tradicionais.png", highlight: false, aba: "Higiene" },
    { name: "Areia para gatos Avipet grãos finos perfumados 4kg", category: "Anti-xixi/coco", price: 8.00, img: "Areia para gatos Avipet grãos finos perfumados.png", highlight: false, aba: "Higiene" },
    { name: "Areia para gatos Avipet grãos medios 4kg", category: "Anti-xixi/coco", price: 8.00, img: "Areia para gatos Avipet grãos medios.png", highlight: false, aba: "Higiene" },
    { name: "Areia para gatos 100% natural Docat original granulado 4kg", category: "Anti-xixi/coco", price: 8.00, img: "Areia para gatos natural Docat original granulado.png", highlight: false, aba: "Higiene" },
    { name: "Areia para gatos Carecat tradicional 4kg", category: "Anti-xixi/coco", price: 15.00, img: "Areia para gatos Carecat tradicional.png", highlight: false, aba: "Higiene" },
    { name: "Areia para gatos Carecat perfumada 4kg", category: "Anti-xixi/coco", price: 15.00, img: "Areia para gatos Carecat perfumada.png", highlight: false, aba: "Higiene" },
    { name: "Kit higienico para gatos", category: "Anti-xixi/coco", price: 18.00, img: "Kit higienico para gatos.png", highlight: false, aba: "Higiene" },
    { name: "Escova de dentes", category: "Anti-xixi/coco", price: 5.00, img: "Escova de dentes.png", highlight: false, aba: "Higiene" },
    { name: "Escova de dentes dedal", category: "Anti-xixi/coco", price: 5.00, img: "Escova de dentes dedal.png", highlight: false, aba: "Higiene" },
    { name: "Kit cata caca", category: "Anti-xixi/coco", price: 15.00, img: "Kit cata caca.png", highlight: false, aba: "Higiene" },

    { name: "Limpador nautralizador de odores 2L uau au", category: "Produtos de limpeza", price: 3.00, img: "Limpador nautralizador de odores 2L uau au.png", highlight: false, aba: "Higiene" },
    { name: "Limpa pisos neutraliza odores", category: "Produtos de limpeza", price: 14.99, img: "Limpa pisos neutraliza odores.png", highlight: false, aba: "Higiene" },
    { name: "kit xixi pode e xixi não pode Avi pet 530ml", category: "Produtos de limpeza", price: 9.99, img: "kit xixi pode e xixi não pode Avi pet 530ml.png", highlight: false, aba: "Higiene" },

    { name: "Colônia baby bem querer 120ml", category: "Perfumes", price: 49.90, img: "Colonia baby bem querer.png", highlight: false, aba: "Higiene" },
    { name: "Colônia masculina good boy bem querer 120ml", category: "Perfumes", price: 49.90, img: "Colonia masculina good boy bem querer 120ml.png", highlight: false, aba: "Higiene" },
    { name: "Colônia masculina bad boy bem querer 120ml", category: "Perfumes", price: 49.90, img: "Colonia masculina bad boy bem querer 120ml.png", highlight: false, aba: "Higiene" },
    { name: "Colônia masculina lord bem querer 120ml", category: "Perfumes", price: 49.90, img: "Colonia masculina lord bem querer 120ml.png", highlight: false, aba: "Higiene" },
    { name: "Colônia feminina lady bem querer 120ml", category: "Perfumes", price: 49.90, img: "Colonia feminina lady bem querer 120ml.png", highlight: false, aba: "Higiene" },
    { name: "Colônia feminina princesa bem querer 120ml", category: "Perfumes", price: 49.90, img: "Colonia feminina princesa bem querer 120ml.png", highlight: false, aba: "Higiene" },
    { name: "Perfume tale Avi pet 120ml", category: "Perfumes", price: 16.00, img: "Perfume Avi pet 120ml.png", highlight: false, aba: "Higiene" },
    { name: "Perfume passion Avi pet 120ml", category: "Perfumes", price: 16.00, img: "Perfume Avi pet 120ml.png", highlight: false, aba: "Higiene" },
    { name: "Perfume rich Avi pet 120ml", category: "Perfumes", price: 16.00, img: "Perfume Avi pet 120ml.png", highlight: false, aba: "Higiene" },
    { name: "Perfume tale baby Avi pet 120ml", category: "Perfumes", price: 16.00, img: "Perfume Avi pet 120ml.png", highlight: false, aba: "Higiene" },
    { name: "Perfume legend Avi pet 120ml", category: "Perfumes", price: 16.00, img: "Perfume Avi pet 120ml.png", highlight: false, aba: "Higiene" },

    // =======================================================
    // PRODUTOS PARA HUMANOS (ABA: Produtos para Humanos)
    // =======================================================
    { name: "Café Torrado Especial", category: "Cafés e Doces", price: 65.00, img: "Cafe.png", highlight: false, aba: "Produtos para Humanos" },
    { name: "Coador de pano", category: "Cafés e Doces", price: 8.00, img: "Coador de pano.png", highlight: false, aba: "Produtos para Humanos" },
    { name: "Coador de pano (cabo de metal)", category: "Cafés e Doces", price: 10.00, img: "Coador de pano (cabo de metal).png", highlight: false, aba: "Produtos para Humanos" },

];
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

        return `
            <div class="mostruario-card" onclick="abrirModalProduto('${imgPath}', '${nomeSeguro}', ${product.price})">
                <img src="${imgPath}" loading="lazy" alt="${product.name}" onerror="this.src='img/Logo.png'">
                <h4>${product.name}</h4>
                <p>R$ ${product.price.toFixed(2).replace('.', ',')}</p>
            </div>
        `;
    }).join('');
}

document.addEventListener('DOMContentLoaded', () => {
    iniciarMostruarioAleatorio();
});

function abrirModalProduto(imagem, nome, preco) {
    document.getElementById('modal-img').src = imagem;
    document.getElementById('modal-titulo').innerText = nome;
    document.getElementById('modal-preco').innerText = 'R$ ' + preco.toFixed(2).replace('.', ',');

    const textoMensagem = encodeURIComponent(`Olá Planeta Pet! Tenho interesse no produto: ${nome}`);
    document.getElementById('modal-whatsapp').href = `https://wa.me/${numeroWhatsApp}?text=${textoMensagem}`;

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