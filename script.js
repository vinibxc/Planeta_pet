// =======================================================
// CATÁLOGO DE PRODUTOS PLANETA PET
// =======================================================

// --- VARIÁVEIS GLOBAIS ---
const numeroWhatsApp = "5571999999999";
let categoriaAtual = 'Todas'; // Define a aba inicial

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

    // Mantém a pesquisa se o utilizador já tiver digitado algo
    const textoBusca = document.getElementById('search-bar') ? document.getElementById('search-bar').value : "";
    renderProducts(textoBusca);
}

// --- FUNÇÃO PRINCIPAL DE RENDERIZAÇÃO DOS PRODUTOS ---
function renderProducts(filterText = "") {
    const catalogContainer = document.getElementById('catalog');
    const carouselContainer = document.getElementById('carousel');
    const carouselSection = document.querySelector('.carousel-section');
    const mostruarioInfinito = document.querySelector('.mostruario-section');

    if (!catalogContainer || !carouselContainer) return;

    catalogContainer.innerHTML = "";
    carouselContainer.innerHTML = "";
    let hasHighlights = false;

    // 1. Filtra os produtos pela Aba e pela Pesquisa
    let produtosVisiveis = products.filter(product => {
        // Inteligência: Se o produto não tiver a propriedade 'aba' definida, assume que é 'Rações'
        const abaDoProduto = product.aba || 'Rações';

        const bateComAba = (categoriaAtual === 'Todas') || (abaDoProduto === categoriaAtual);
        const bateComPesquisa = product.name.toLowerCase().includes(filterText.toLowerCase());

        return bateComAba && bateComPesquisa;
    });

    // 2. Ordem das marcas (Títulos que separam as rações/produtos)
    const marcasOrdem = [
        "Xerife", "Foster", "Destak", "Gran Plus", "Quatree", "Billy Dog & Cat", "Nature",
        "Alcanis", "Ammy dog", "Pitty", "Vittamax", "Quartz", "Faisca", "Snow", "Garf",
        "Whiskas", "Receita especial", "Evolute", "Cafés e Doces", "Medicamentos", "Acessórios"
    ];

    // 3. Renderiza os blocos na tela
    marcasOrdem.forEach(marca => {
        const produtosDaMarca = produtosVisiveis.filter(p => p.category === marca);

        if (produtosDaMarca.length > 0) {
            const catBlock = document.createElement('div');
            catBlock.className = 'category-block';

            // Renderiza o título da marca/secção
            catBlock.innerHTML = `<h3 class="category-title">${marca}</h3>`;

            const grid = document.createElement('div');
            grid.className = 'products-grid';

            produtosDaMarca.forEach(product => {
                const imagemOriginal = product.image || product.img || 'default.png';
                const imgPath = (imagemOriginal.startsWith('http://') || imagemOriginal.startsWith('https://'))
                    ? imagemOriginal
                    : `img/${imagemOriginal}`;

                const nomeSeguro = product.name.replace(/'/g, "\\'");
                const mensagemTexto = `Olá vim pelo site, gostaria de saber se este produto ${product.name} ainda está disponivel`;
                const linkWhatsapp = `https://wa.me/${numeroWhatsApp}?text=${encodeURIComponent(mensagemTexto)}`;

                const cardHTML = `
                    <div class="product-card" onclick="abrirModalProduto('${imgPath}', '${nomeSeguro}', ${product.price})">
                        <img src="${imgPath}" alt="${product.name}" onerror="this.onerror=null; this.src='img/Logo.png'">
                        <div class="product-title">${product.name}</div>
                        <div class="rodape-produto" onclick="event.stopPropagation()">
                            <div class="product-price">R$ ${product.price.toFixed(2).replace('.', ',')}</div>
                            <a href="${linkWhatsapp}" target="_blank" class="btn-whatsapp-produto">WhatsApp</a>
                        </div>
                    </div>
                `;

                grid.innerHTML += cardHTML;

                // Adiciona ao carrossel de destaques se for a Página Inicial e não houver filtro
                if (product.highlight && filterText === "" && categoriaAtual === 'Todas') {
                    carouselContainer.innerHTML += cardHTML;
                    hasHighlights = true;
                }
            });

            catBlock.appendChild(grid);
            catalogContainer.appendChild(catBlock);
        }
    });

    // Controla a visibilidade dos carrosséis: só aparecem na "Página Inicial" e sem pesquisa ativa
    if (categoriaAtual === 'Todas' && filterText === "") {
        if (carouselSection) carouselSection.style.display = hasHighlights ? 'block' : 'none';
        if (mostruarioInfinito) mostruarioInfinito.style.display = 'block';
    } else {
        if (carouselSection) carouselSection.style.display = 'none';
        if (mostruarioInfinito) mostruarioInfinito.style.display = 'none';
    }

    // Mensagem caso a aba não tenha produtos ou a pesquisa falhe
    if (catalogContainer.innerHTML === "") {
        catalogContainer.innerHTML = "<p style='text-align:center; padding: 20px; font-size: 18px; color: #666;'>Nenhum produto encontrado nesta secção.</p>";
    }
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
    { name: "Gran plus choice (sabor frango e carne) 20kg", category: "Gran Plus", price: 128.00, img: "https://granplus.com.br/_next/image?url=https%3A%2F%2Fbrfsawebsitespet.blob.core.windows.net%2Fgran-plus%2F1746467164573.png%3Fsv%3D2024-08-04%26se%3D2026-09-27T12%253A12%253A11Z%26sr%3Db%26sp%3Dr%26sig%3DQ%252FU73bRWLgMcZQeBQRTNxnsDp5zaYdMeI2PWjQb7NK4%253D&w=384&q=75", highlight: false },
    { name: "Gran plus choice (sabor frango e carne) 15kg", category: "Gran Plus", price: 150.00, img: "https://granplus.com.br/_next/image?url=https%3A%2F%2Fbrfsawebsitespet.blob.core.windows.net%2Fgran-plus%2F1746467164573.png%3Fsv%3D2024-08-04%26se%3D2026-09-27T12%253A12%253A11Z%26sr%3Db%26sp%3Dr%26sig%3DQ%252FU73bRWLgMcZQeBQRTNxnsDp5zaYdMeI2PWjQb7NK4%253D&w=384&q=75", highlight: false },
    { name: "Gran plus gourmet mini adulto (sabor ovelha e arroz) 15kg", category: "Gran Plus", price: 225.00, img: "https://granplus.com.br/_next/image?url=https%3A%2F%2Fbrfsawebsitespet.blob.core.windows.net%2Fgran-plus%2F1739385293850.png%3Fsv%3D2024-08-04%26se%3D2026-09-27T12%253A29%253A38Z%26sr%3Db%26sp%3Dr%26sig%3DxHKg3p607K5K8iaRJoTzqU2Cl4CnWBC%252Bgxyzyz5DfXI%253D&w=384&q=75", highlight: false },
    { name: "Gran plus mini adulto (sabor carne e arroz) 15kg", category: "Gran Plus", price: 165.00, img: "https://granplus.com.br/_next/image?url=https%3A%2F%2Fbrfsawebsitespet.blob.core.windows.net%2Fgran-plus%2F1739546109440.png%3Fsv%3D2024-08-04%26se%3D2026-09-27T12%253A36%253A48Z%26sr%3Db%26sp%3Dr%26sig%3D3qE3ueuIZTSL3gEt50b%252FXw0PhYdUDbe%252BRZjXs814qWk%253D&w=384&q=75", highlight: false },
    { name: "Gran plus mini adulto (sabor frango e arroz) 3kg", category: "Gran Plus", price: 88.00, img: "https://granplus.com.br/_next/image?url=https%3A%2F%2Fbrfsawebsitespet.blob.core.windows.net%2Fgran-plus%2F1739547294915.png%3Fsv%3D2024-08-04%26se%3D2026-09-27T12%253A37%253A12Z%26sr%3Db%26sp%3Dr%26sig%3D7om7eWidgg6FGgcT5SSKFXAoHyz0TCvZehE4ytUHxXk%253D&w=384&q=75", highlight: false },
    { name: "Gran plus filhotes (sabor carne e arroz) 15kg", category: "Gran Plus", price: 175.00, img: "https://www.granplus.com.br/_next/image?url=https%3A%2F%2Fbrfsawebsitespet.blob.core.windows.net%2Fgran-plus%2F1739547639387.png%3Fsv%3D2024-08-04%26se%3D2026-09-27T12%253A48%253A59Z%26sr%3Db%26sp%3Dr%26sig%3DcGApRXuYPiK6qTHgIw0wxWryizsG%252F1sl%252FLQiE4A0Ias%253D&w=384&q=75", highlight: false },
    { name: "Gran plus filhotes (sabor carne e arroz) 3kg", category: "Gran Plus", price: 88.00, img: "https://www.granplus.com.br/_next/image?url=https%3A%2F%2Fbrfsawebsitespet.blob.core.windows.net%2Fgran-plus%2F1739547639387.png%3Fsv%3D2024-08-04%26se%3D2026-09-27T12%253A48%253A59Z%26sr%3Db%26sp%3Dr%26sig%3DcGApRXuYPiK6qTHgIw0wxWryizsG%252F1sl%252FLQiE4A0Ias%253D&w=384&q=75", highlight: false },
    { name: "Gran plus gato (sabor salmão e arroz) 10kg", category: "Gran Plus", price: 190.00, img: "https://www.granplus.com.br/_next/image?url=https%3A%2F%2Fbrfsawebsitespet.blob.core.windows.net%2Fgran-plus%2F1739555749007.png%3Fsv%3D2024-08-04%26se%3D2026-09-27T12%253A52%253A42Z%26sr%3Db%26sp%3Dr%26sig%3D%252Ftqq%252BBkMUWdCPr19eYV24vQJjqYk3uPauCaDjDBgbRQ%253D&w=384&q=75", highlight: false },
    { name: "Gran plus gato castrado (sabor frango e arroz) 3kg", category: "Gran Plus", price: 88.00, img: "https://www.granplus.com.br/_next/image?url=https%3A%2F%2Fbrfsawebsitespet.blob.core.windows.net%2Fgran-plus%2F1738850874484.png%3Fsv%3D2024-08-04%26se%3D2026-09-27T12%253A51%253A57Z%26sr%3Db%26sp%3Dr%26sig%3DGKne1oc4oJmvuWUgOt0cVzGafY6KbLX0UjvMVC0WpXs%253D&w=384&q=75", highlight: false },
    { name: "Gran plus gato filhotes (sabor frango e arroz) 3kg", category: "Gran Plus", price: 88.00, img: "https://www.granplus.com.br/_next/image?url=https%3A%2F%2Fbrfsawebsitespet.blob.core.windows.net%2Fgran-plus%2F1739560430286.png%3Fsv%3D2024-08-04%26se%3D2026-09-27T12%253A50%253A53Z%26sr%3Db%26sp%3Dr%26sig%3DN1RTuaBD%252F%252BZlcKUO0repgDQoYXCpDFXyuok%252F%252FruV7Q4%253D&w=384&q=75", highlight: false },

    // ---------------------------------------------------
    // MARCA: QUATREE
    // ---------------------------------------------------
    { name: "Quatree select raças pequenas (sabor frango, arroz e batata doce) 20kg", category: "Quatree", price: 220.00, img: "https://static.wixstatic.com/media/cb1d30_92d3c21ce57d45c6bb8e42bb601ed79e~mv2.png/v1/fill/w_267,h_267,al_c,q_85,usm_0.66_1.00_0.01,enc_avif,quality_auto/cb1d30_92d3c21ce57d45c6bb8e42bb601ed79e~mv2.png", highlight: false },
    { name: "Quatree select raças pequenas (sabor frango, arroz e batata doce) 10kg", category: "Quatree", price: 117.00, img: "https://static.wixstatic.com/media/cb1d30_92d3c21ce57d45c6bb8e42bb601ed79e~mv2.png/v1/fill/w_267,h_267,al_c,q_85,usm_0.66_1.00_0.01,enc_avif,quality_auto/cb1d30_92d3c21ce57d45c6bb8e42bb601ed79e~mv2.png", highlight: false },
    { name: "Quatree select raças medias e grandes (sabor frango, arroz e batata doce) 20kg", category: "Quatree", price: 200.00, img: "https://static.wixstatic.com/media/cb1d30_9eebe0e9006d49eeabdeb7cd72ab7719~mv2.png/v1/fill/w_267,h_267,al_c,q_85,usm_0.66_1.00_0.01,enc_avif,quality_auto/cb1d30_9eebe0e9006d49eeabdeb7cd72ab7719~mv2.png", highlight: false },
    { name: "Quatree select filhotes (sabor frango, arroz e batata doce) 20kg", category: "Quatree", price: 220.00, img: "https://static.wixstatic.com/media/cb1d30_8abae5ccc9d646789c6c0aa45e7ed46c~mv2.png/v1/fill/w_267,h_267,al_c,q_85,usm_0.66_1.00_0.01,enc_avif,quality_auto/cb1d30_8abae5ccc9d646789c6c0aa45e7ed46c~mv2.png", highlight: false },
    { name: "Quatree supreme raças pequenas (sabor frango, batata doce, brocolis e maçã) 15kg", category: "Quatree", price: 230.00, img: "https://static.wixstatic.com/media/cb1d30_40e1d4c7e7af4da2b26f4f5ff7e21e17~mv2.png/v1/fill/w_285,h_285,al_c,q_85,usm_0.66_1.00_0.01,enc_avif,quality_auto/PACK_0000s_0011_QSelect_Caes_Filhotes_RP.png", highlight: false },
    { name: "Quatree supreme raças pequenas (sabor frango, batata doce, brocolis e maçã) 2,5kg", category: "Quatree", price: 62.00, img: "https://static.wixstatic.com/media/cb1d30_40e1d4c7e7af4da2b26f4f5ff7e21e17~mv2.png/v1/fill/w_285,h_285,al_c,q_85,usm_0.66_1.00_0.01,enc_avif,quality_auto/PACK_0000s_0011_QSelect_Caes_Filhotes_RP.png", highlight: false },
    { name: "Quatree supreme raças medias e grandes (sabor frango, batata doce, brocolis e maçã) 15kg", category: "Quatree", price: 230.00, img: "https://static.wixstatic.com/media/cb1d30_ab8a87ed8dc44cb890eb5f40d19e17b0~mv2.png/v1/fill/w_285,h_285,al_c,q_85,usm_0.66_1.00_0.01,enc_avif,quality_auto/PACK_0000s_0011_QSelect_Caes_Filhotes_RP.png", highlight: false },
    { name: "Quatree gourmet raças medias e grandes (sabor mix de carne) 15kg", category: "Quatree", price: 145.00, img: "https://static.wixstatic.com/media/cb1d30_98d7b06ba0394369ad7b17928ebbdc2e~mv2.png/v1/fill/w_285,h_285,al_c,q_85,usm_0.66_1.00_0.01,enc_avif,quality_auto/PACK_0000s_0011_QSelect_Caes_Filhotes_RP.png", highlight: false },
    { name: "Quatree supreme filhotes raças medias e grandes (sabor frango, batata doce, brocolis e maçã) 15kg", category: "Quatree", price: 263.00, img: "https://static.wixstatic.com/media/cb1d30_3938e91f13844464a6dcd031af5355b5~mv2.png/v1/fill/w_285,h_285,al_c,q_85,usm_0.66_1.00_0.01,enc_avif,quality_auto/PACK_0000s_0011_QSelect_Caes_Filhotes_RP.png", highlight: false },
    { name: "Quatree gourmet filhotes raças medias e grandes (sabor carne e leite) 15kg", category: "Quatree", price: 175.00, img: "https://static.wixstatic.com/media/cb1d30_9d6a55267894403bb402d9861eccbb60~mv2.png/v1/fill/w_285,h_285,al_c,q_85,usm_0.66_1.00_0.01,enc_avif,quality_auto/PACK_0000s_0011_QSelect_Caes_Filhotes_RP.png", highlight: false },
    { name: "Quatree gourmet raças pequenas (sabor mix de carne) 10kg", category: "Quatree", price: 115.00, img: "https://static.wixstatic.com/media/cb1d30_3c73ab6ff8284e18ab07190e53e871b9~mv2.png/v1/fill/w_285,h_285,al_c,q_85,usm_0.66_1.00_0.01,enc_avif,quality_auto/PACK_0000s_0011_QSelect_Caes_Filhotes_RP.png", highlight: false },
    { name: "Quatree supreme filhotes raças medias e grandes (sabor frango, batata doce, brocolis e maçã) 2,5kg", category: "Quatree", price: 65.00, img: "https://static.wixstatic.com/media/cb1d30_3938e91f13844464a6dcd031af5355b5~mv2.png/v1/fill/w_285,h_285,al_c,q_85,usm_0.66_1.00_0.01,enc_avif,quality_auto/PACK_0000s_0011_QSelect_Caes_Filhotes_RP.png", highlight: false },
    { name: "Quatree supreme cão senior +7 raças pequenas 2,5kg", category: "Quatree", price: 68.00, img: "https://static.wixstatic.com/media/cb1d30_bbba0c9046e4431d9a7e3a753bd8bb00~mv2.png/v1/fill/w_285,h_285,al_c,q_85,usm_0.66_1.00_0.01,enc_avif,quality_auto/PACK_0000s_0011_QSelect_Caes_Filhotes_RP.png", highlight: false },
    { name: "Quatree supreme natural gato (sabor salmão, batata doce, brocolis e maçã) 2,5kg", category: "Quatree", price: 70.00, img: "https://static.wixstatic.com/media/cb1d30_b4ab2992eb9c40b09a405ec0fa3bd7de~mv2.png/v1/fill/w_285,h_285,al_c,q_85,usm_0.66_1.00_0.01,enc_avif,quality_auto/PACK_0000s_0011_QSelect_Caes_Filhotes_RP.png", highlight: false },
    { name: "Quatree supreme natural gato (sabor frango, batata doce, brocolis e maçã) 1kg", category: "Quatree", price: 20.00, img: "https://static.wixstatic.com/media/cb1d30_b4ab2992eb9c40b09a405ec0fa3bd7de~mv2.png/v1/fill/w_285,h_285,al_c,q_85,usm_0.66_1.00_0.01,enc_avif,quality_auto/PACK_0000s_0011_QSelect_Caes_Filhotes_RP.png", highlight: false },

    // ---------------------------------------------------
    // MARCA: BILLY DOG & BILLY CAT
    // ---------------------------------------------------
    { name: "Billy dog (sabor carne e batata doce) 15kg", category: "Billy Dog & Cat", price: 103.00, img: "https://painel-nutridani.codiehost.com.br/uploads/133524968764092954.png", highlight: false },
    { name: "Billy dog (sabor carne e batata doce) 10kg", category: "Billy Dog & Cat", price: 75.00, img: "https://painel-nutridani.codiehost.com.br/uploads/133524968764092954.png", highlight: false },
    { name: "Billy dog raças pequenas (sabor carne e batata doce) 15kg", category: "Billy Dog & Cat", price: 140.00, img: "https://painel-nutridani.codiehost.com.br/uploads/133524985386020576.png", highlight: false },
    { name: "Billy cat select castrados (sabor frango e salmão) 15kg", category: "Billy Dog & Cat", price: 200.00, img: "https://painel-nutridani.codiehost.com.br/uploads/133564751659877165.png", highlight: false },
    { name: "Billy cat select castrados (sabor frango e salmão) 10kg", category: "Billy Dog & Cat", price: 75.00, img: "https://painel-nutridani.codiehost.com.br/uploads/133564751659877165.png", highlight: false },
    { name: "Billy cat select filhotes (sabor carne, frango e leite) 15kg", category: "Billy Dog & Cat", price: 160.00, img: "https://painel-nutridani.codiehost.com.br/uploads/133564742795056044.png", highlight: false },
    { name: "Billy cat select filhotes (sabor carne, frango e leite) 10kg", category: "Billy Dog & Cat", price: 75.00, img: "https://painel-nutridani.codiehost.com.br/uploads/133564742795056044.png", highlight: false },

    // ---------------------------------------------------
    // MARCA: NATURE
    // ---------------------------------------------------
    { name: "Nature raças pequenas e medias (sabor frango e peixe) 15kg", category: "Nature", price: 225.00, img: "https://alinutri.ind.br/wp-content/uploads/2023/09/NATURE_FORM_AD_RP_M.png", highlight: false },
    { name: "Nature pro light raças grandes 15kg", category: "Nature", price: 269.00, img: "https://alinutri.ind.br/wp-content/uploads/2023/08/NATURE_FORM_PRO_CAES_LIGHT_RG.png", highlight: false },
    { name: "Nature filhotes pro raças grandes 15kg", category: "Nature", price: 256.00, img: "https://alinutri.ind.br/wp-content/uploads/2023/08/NATURE_FORM_PRO_CAES_FL_RG.png", highlight: false },
    { name: "Nature filhotes formula raças pequenas e medias 15kg", category: "Nature", price: 225.00, img: "https://alinutri.ind.br/wp-content/uploads/2023/09/NATURE_FORM_FL_RP_M.png", highlight: false },
    { name: "Nature filhotes pro raças pequenas e medias 2,5kg", category: "Nature", price: 77.00, img: "https://alinutri.ind.br/wp-content/uploads/2023/08/NATURE_FORM_PRO_CAES_FL_RP_M.png", highlight: false },
    { name: "Nature formula hipoalergenico 10kg", category: "Nature", price: 370.00, img: "https://alinutri.ind.br/wp-content/uploads/2023/08/NATURE_FORM_PRO_HIPO_CAES_AD_RG.png", highlight: false },
    { name: "Nature formula pro raças pequenas e medias 2,5kg", category: "Nature", price: 77.00, img: "https://alinutri.ind.br/wp-content/uploads/2023/08/NATURE_FORM_PRO_CAES_AD_RP_M.png", highlight: false },
    { name: "Nature formula gato (sabor peixe) 10kg", category: "Nature", price: 165.00, img: "https://alinutri.ind.br/wp-content/uploads/2023/09/NATURE_FORM_PRO_GATOS_AD.png", highlight: false },
    { name: "Nature formula gato castrado (sabor peixe) 10kg", category: "Nature", price: 180.00, img: "https://alinutri.ind.br/wp-content/uploads/2023/09/NATURE_FORM_PRO_GATOS_AD_CASTRADOS.png", highlight: false },

    // ---------------------------------------------------
    // MARCA: ALCANIS
    // ---------------------------------------------------
    { name: "Alcanis raças grandes 15kg", category: "Alcanis", price: 175.00, img: "Alcanis adulto.png", highlight: false },
    { name: "Alcanis filhotes 15kg", category: "Alcanis", price: 185.00, img: "Alcanis filhotes.png", highlight: false },

    // ---------------------------------------------------
    // MARCA: AMMY DOG
    // ---------------------------------------------------
    { name: "Ammy dog raças grandes 15kg", category: "Ammy dog", price: 118.00, img: "https://alinutri.ind.br/wp-content/uploads/2026/01/MODELO-SITE-PRODUTO-39.png", highlight: false },
    { name: "Ammy dog raças pequenas e medias 15kg", category: "Ammy dog", price: 130.00, img: "https://alinutri.ind.br/wp-content/uploads/2026/01/MODELO-SITE-PRODUTO-40.png", highlight: false },
    { name: "Ammy dog raças pequenas e medias 10kg", category: "Ammy dog", price: 82.00, img: "https://alinutri.ind.br/wp-content/uploads/2026/01/MODELO-SITE-PRODUTO-40.png", highlight: false },
    { name: "Ammy dog protein BCAA 15kg", category: "Ammy dog", price: 130.00, img: "https://alinutri.ind.br/wp-content/uploads/2026/01/MODELO-SITE-PRODUTO-38.png", highlight: false },
    { name: "Ammy dog protein BCAA 10kg", category: "Ammy dog", price: 82.00, img: "https://alinutri.ind.br/wp-content/uploads/2026/01/MODELO-SITE-PRODUTO-38.png", highlight: false },
    { name: "Ammy dog filhotes (sabor carne e leite) 15kg", category: "Ammy dog", price: 147.00, img: "https://alinutri.ind.br/wp-content/uploads/2026/01/MODELO-SITE-PRODUTO-41.png", highlight: false },
    { name: "Ammy dog filhotes (sabor carne e leite) 10kg", category: "Ammy dog", price: 100.00, img: "https://alinutri.ind.br/wp-content/uploads/2026/01/MODELO-SITE-PRODUTO-41.png", highlight: false },

    // ---------------------------------------------------
    // MARCA: PITTY
    // ---------------------------------------------------
    { name: "Pitty (sabor carne) 15kg", category: "Pitty", price: 88.00, img: "Pitty.png", highlight: false },

    // ---------------------------------------------------
    // MARCA: VITTAMAX
    // ---------------------------------------------------
    { name: "Vittamax classic pro (sabor carne) 15kg", category: "Vittamax", price: 137.00, img: "https://matsudapet.com.br/uploads/produtos/3596324042025153617.png?v=0.3", highlight: false },
    { name: "Vittamax raças pequenas (sabor carne) 15kg", category: "Vittamax", price: 178.00, img: "https://matsudapet.com.br/uploads/produtos/3425524042025153054.png?v=0.3", highlight: false },
    { name: "Vittamax gold 15kg", category: "Vittamax", price: 164.00, img: "https://matsudapet.com.br/uploads/produtos/3222524042025154423.png?v=0.3", highlight: false },
    { name: "Vittamax natural (sabor carnes, frutas e cereais) 15kg", category: "Vittamax", price: 189.00, img: "https://matsudapet.com.br/uploads/produtos/6898224042025163716.png?v=0.3", highlight: false },
    { name: "Vittamax (sabor arroz e frango) 15kg", category: "Vittamax", price: 140.00, img: "https://matsudapet.com.br/uploads/produtos/6370324042025152332.png?v=0.3", highlight: false },
    { name: "Vittamax filhotes 15kg", category: "Vittamax", price: 172.00, img: "https://matsudapet.com.br/uploads/produtos/4357624042025154044.png?v=0.3", highlight: false },
    { name: "Vittamax gato (sabor peixe) 25kg", category: "Vittamax", price: 299.00, img: "https://matsudapet.com.br/uploads/produtos/4388430042025155759.png?v=0.3", highlight: false },
    { name: "Vittamax gato (sabor peixe) 10kg", category: "Vittamax", price: 140.00, img: "https://matsudapet.com.br/uploads/produtos/4388430042025155759.png?v=0.3", highlight: false },
    { name: "Vittamax gato castrado gold (sabor salmão) 25kg", category: "Vittamax", price: 310.00, img: "https://matsudapet.com.br/uploads/produtos/3590902052025100626.png?v=0.3", highlight: false },

    // ---------------------------------------------------
    // MARCA: QUARTZ
    // ---------------------------------------------------
    { name: "Quartz para cães de alta performance (sabor carne, frango e batata doce) 15kg", category: "Quartz", price: 180.00, img: "Quartz.png", highlight: false },

    // ---------------------------------------------------
    // MARCA: FAISCA
    // ---------------------------------------------------
    { name: "Faisca (sabor carne) 15kg", category: "Faisca", price: 70.00, img: "Faisca.png", highlight: false },
    { name: "Faisca (sabor carne) 7kg", category: "Faisca", price: 35.00, img: "Faisca.png", highlight: false },

    // ---------------------------------------------------
    // MARCA: SNOW (DOG & CAT)
    // ---------------------------------------------------
    { name: "Snow dog power raças medias e grandes (sabor frango, banana e amendoim) 15kg", category: "Snow", price: 178.00, img: "https://brazilianpetfoods.com.br/wp-content/uploads/2025/08/DENTE-DE-LEAO.png", highlight: false },
    { name: "Snow dog raças pequenas e minis (sabor cordeiro e hortelã) 15kg", category: "Snow", price: 140.00, img: "Snow_dog_raças_pequenas_e_minis.png", highlight: false },
    { name: "Snow cat (sabores do mar) 25kg", category: "Snow", price: 245.00, img: "Snow_cat_sabores_do_mar.png", highlight: false },
    { name: "Snow cat (sabor peixe) 25kg", category: "Snow", price: 249.00, img: "Snow_cat_sabor_peixe.png", highlight: false },
    { name: "Snow cat (sabor peixe) 10kg", category: "Snow", price: 100.00, img: "Snow_cat_sabor_peixe.png", highlight: false },

    // ---------------------------------------------------
    // MARCA: GARF
    // ---------------------------------------------------
    { name: "Garf mix 25kg", category: "Garf", price: 299.00, img: "https://s.criacaostatic.cc/nutrivitaw4gvappr/uploads/2022/07/garf-adultos-mix-805x1024.png", highlight: false },
    { name: "Garf mix 10kg", category: "Garf", price: 80.00, img: "https://s.criacaostatic.cc/nutrivitaw4gvappr/uploads/2022/07/garf-adultos-mix-805x1024.png", highlight: false },

    // ---------------------------------------------------
    // MARCA: WHISKAS
    // ---------------------------------------------------
    { name: "Whiskas (sabor peixe) 15kg", category: "Whiskas", price: 180.00, img: "Whiskas.png", highlight: false },
    { name: "Whiskas filhotes (sabor carne) 10kg", category: "Whiskas", price: 194.00, img: "Whiskas filhotes.png", highlight: false },
    { name: "Whiskas (sabor carne) 900g", category: "Whiskas", price: 19.99, img: "Whiskas sabor carne.png", highlight: false },

    // ---------------------------------------------------
    // MARCA: RECEITA ESPECIAL
    // ---------------------------------------------------
    { name: "Receita especial raças grandes 15kg", category: "Receita especial", price: 194.00, img: "https://alinutri.ind.br/wp-content/uploads/2023/08/RECEITA-AD-RG-MOCKUP-DIREITA.png", highlight: false },
    { name: "Receita especial raças pequenas e medias 15kg", category: "Receita especial", price: 194.00, img: "https://alinutri.ind.br/wp-content/uploads/2023/08/RECEITA-AD-RPM-MOCKUP-DIREITA.png", highlight: false },
    { name: "Receita especial filhotes 15kg", category: "Receita especial", price: 194.00, img: "https://alinutri.ind.br/wp-content/uploads/2023/08/RECEITA-FIL-MOCKUP-DIREITA.png", highlight: false },
    { name: "Receita especial gato 1kg", category: "Receita especial", price: 15.00, img: "https://alinutri.ind.br/wp-content/uploads/2024/01/receita-especial-adultos-carne-frango-e-peixe.png", highlight: false },
    { name: "Receita especial gato castrado 1kg", category: "Receita especial", price: 20.00, img: "https://alinutri.ind.br/wp-content/uploads/2024/01/receita-especial-castrados-salmao.png", highlight: false },

    // ---------------------------------------------------
    // MARCA: EVOLUTE
    // ---------------------------------------------------
    { name: "Evolute raças pequenas e medias 15kg", category: "Evolute", price: 172.90, img: "https://alinutri.ind.br/wp-content/uploads/2023/09/2.png", highlight: false },
    { name: "Evolute raças grandes 1kg", category: "Evolute", price: 14.00, img: "https://alinutri.ind.br/wp-content/uploads/2023/09/evolute-site.png", highlight: false },
    { name: "Evolute filhotes 1kg", category: "Evolute", price: 14.00, img: "https://alinutri.ind.br/wp-content/uploads/2023/09/1.png", highlight: false },

    // =======================================================
    // NOVOS PRODUTOS (EXEMPLO DE COMO ADICIONAR COM A PROPRIEDADE 'aba')
    // =======================================================
    {
        name: "Café Torrado Especial",
        category: "Cafés e Doces",
        price: 65.00,
        img: "cafe.png",
        highlight: false,
        aba: "Produtos para Humanos" // <-- Adicione a aba nos novos produtos!
    },
    {
        name: "Coador de pano",
        category: "Cafés e Doces",
        price: 15.00,
        img: "coador.png",
        highlight: false,
        aba: "Produtos para Humanos" // <-- Adicione a aba nos novos produtos!
    }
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
                <img src="${imgPath}" alt="${product.name}" onerror="this.src='img/Logo.png'">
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
        renderProducts(e.target.value);
    });
}

// Inicializa a página
renderProducts();