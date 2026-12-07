<?php
// admin/salvar_produto.php — cadastra ou edita um produto (formulário comum ou AJAX)
session_start();
require_once __DIR__ . '/conexao.php';

$isAjax = (($_POST['ajax'] ?? '') === '1');

/** Responde com erro: JSON se for AJAX, página simples caso contrário. */
function falhar_salvar(string $msg, bool $ajax, int $status): void
{
    if ($ajax) {
        json_out(['sucesso' => false, 'erro' => $msg], $status);
    }
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><title>Erro</title></head><body>';
    echo '<p>' . escapar($msg) . '</p>';
    echo '<p><a href="javascript:history.back()">Voltar</a></p>';
    echo '</body></html>';
    exit;
}

if (!isset($_SESSION['admin_id'])) {
    if ($isAjax) {
        json_out(['sucesso' => false, 'erro' => 'Sessão expirada. Faça login novamente.'], 403);
    }
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: editor_estoque.php');
    exit;
}

csrf_exigir($isAjax);

// ---------- Leitura e limpeza dos dados ----------
$id            = (int)($_POST['id'] ?? 0);
$name          = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 150);
$category      = mb_substr(trim((string)($_POST['category'] ?? '')), 0, 100);
$aba           = mb_substr(trim((string)($_POST['aba'] ?? '')), 0, 100);

$precoTexto    = str_replace(',', '.', (string)($_POST['price'] ?? '0'));
$price         = is_numeric($precoTexto) ? round((float)$precoTexto, 2) : -1.0;

$highlight     = ((int)($_POST['highlight'] ?? 0)) === 1 ? 1 : 0;
$descontoTexto = str_replace(',', '.', (string)($_POST['desconto'] ?? '0'));
$desconto      = ($highlight === 1 && is_numeric($descontoTexto)) ? round((float)$descontoTexto, 2) : 0.0;

$estoque       = (int)($_POST['estoque'] ?? 0);
$unidade_venda = mb_substr(trim((string)($_POST['unidade_venda'] ?? '')), 0, 20);

$codigo_barras = mb_substr(trim((string)($_POST['codigo_barras'] ?? '')), 0, 14);
if ($codigo_barras === '') {
    $codigo_barras = 'SEM GTIN';
}
$ncm   = mb_substr(trim((string)($_POST['ncm'] ?? '')), 0, 10);
$cest  = mb_substr(trim((string)($_POST['cest'] ?? '')), 0, 10);

$origem = (int)($_POST['origem_mercadoria'] ?? 0);
if (!in_array($origem, [0, 1, 2], true)) {
    $origem = 0;
}

$peso_quantidade = mb_substr(trim((string)($_POST['peso_quantidade'] ?? '')), 0, 100);
$sabor           = mb_substr(trim((string)($_POST['sabor'] ?? '')), 0, 100);
$indicacoes      = mb_substr(trim((string)($_POST['indicacoes'] ?? '')), 0, 255);
$caracteristicas = mb_substr(trim((string)($_POST['caracteristicas'] ?? '')), 0, 5000);

// ---------- Validação ----------
if ($name === '' || $category === '' || $aba === '') {
    falhar_salvar('Preencha nome, aba e categoria.', $isAjax, 422);
}
if ($price < 0) {
    falhar_salvar('Informe um preço válido.', $isAjax, 422);
}
if ($desconto < 0 || $desconto > $price) {
    falhar_salvar('O desconto não pode ser negativo nem maior que o preço.', $isAjax, 422);
}
if ($estoque < 0 || $estoque > 999999) {
    falhar_salvar('Informe um estoque válido (zero ou mais).', $isAjax, 422);
}

// ---------- Gravação ----------
$extensoesImagem = ['jpg', 'png', 'webp', 'gif'];
$arquivosCriados = []; // caminhos gravados nesta requisição (apagados se algo falhar)

try {
    $pdo->beginTransaction();

    // Capa
    $novaCapa = false;
    if (isset($_FILES['img']) && $_FILES['img']['error'] !== UPLOAD_ERR_NO_FILE) {
        $ext = validar_imagem_upload($_FILES['img'], $extensoesImagem);
        if ($ext === null) {
            throw new RuntimeException('A imagem de capa não é válida (use JPG, PNG, WebP ou GIF, até 5 MB).');
        }
        $nomeCapa    = nome_arquivo_seguro('p_', $ext);
        $destinoCapa = PASTA_IMG . '/' . $nomeCapa;
        if (!move_uploaded_file($_FILES['img']['tmp_name'], $destinoCapa)) {
            throw new RuntimeException('Não foi possível salvar a imagem de capa.');
        }
        @chmod($destinoCapa, 0644);
        $arquivosCriados[] = $destinoCapa;
        $novaCapa = $nomeCapa;
    }

    if ($id > 0) {
        // Edição
        $existe = $pdo->prepare("SELECT COUNT(*) FROM produtos WHERE id = ?");
        $existe->execute([$id]);
        if ((int)$existe->fetchColumn() === 0) {
            throw new RuntimeException('Produto não encontrado.');
        }

        $params = [$name, $category, $aba, $price, $desconto, $estoque, $unidade_venda,
                   $highlight, $codigo_barras, $ncm, $cest, $origem];
        $sql = "UPDATE produtos SET name = ?, category = ?, aba = ?, price = ?, desconto = ?, estoque = ?, "
             . "unidade_venda = ?, highlight = ?, codigo_barras = ?, ncm = ?, cest = ?, origem_mercadoria = ?";
        if ($novaCapa !== false) {
            $sql .= ", img = ?";
            $params[] = $novaCapa;
        }
        $sql .= " WHERE id = ?";
        $params[] = $id;

        $pdo->prepare($sql)->execute($params);
        $produto_id = $id;
    } else {
        // Cadastro
        $pdo->prepare(
            "INSERT INTO produtos (name, category, aba, price, desconto, estoque, unidade_venda, highlight, "
            . "codigo_barras, ncm, cest, origem_mercadoria, img) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        )->execute([$name, $category, $aba, $price, $desconto, $estoque, $unidade_venda, $highlight,
                    $codigo_barras, $ncm, $cest, $origem, $novaCapa !== false ? $novaCapa : '']);
        $produto_id = (int)$pdo->lastInsertId();
    }

    // Detalhes técnicos (uma linha por produto)
    $detExiste = $pdo->prepare("SELECT id FROM detalhes_produtos WHERE produto_id = ?");
    $detExiste->execute([$produto_id]);
    if ($detExiste->fetch()) {
        $pdo->prepare(
            "UPDATE detalhes_produtos SET peso_quantidade = ?, sabor = ?, indicacoes = ?, caracteristicas = ? "
            . "WHERE produto_id = ?"
        )->execute([$peso_quantidade, $sabor, $indicacoes, $caracteristicas, $produto_id]);
    } else {
        $pdo->prepare(
            "INSERT INTO detalhes_produtos (produto_id, peso_quantidade, sabor, indicacoes, caracteristicas) "
            . "VALUES (?, ?, ?, ?, ?)"
        )->execute([$produto_id, $peso_quantidade, $sabor, $indicacoes, $caracteristicas]);
    }

    // Galeria (fotos inválidas são ignoradas, as válidas são gravadas)
    if (isset($_FILES['galeria_fotos']) && is_array($_FILES['galeria_fotos']['name'])) {
        $g = $_FILES['galeria_fotos'];
        foreach ($g['name'] as $i => $nomeOriginal) {
            $arquivo = [
                'name'     => $nomeOriginal,
                'tmp_name' => $g['tmp_name'][$i],
                'error'    => $g['error'][$i],
                'size'     => $g['size'][$i],
            ];
            $ext = validar_imagem_upload($arquivo, $extensoesImagem);
            if ($ext === null) {
                continue;
            }
            $nomeGal    = nome_arquivo_seguro('gal_', $ext);
            $destinoGal = PASTA_IMG . '/' . $nomeGal;
            if (move_uploaded_file($arquivo['tmp_name'], $destinoGal)) {
                @chmod($destinoGal, 0644);
                $arquivosCriados[] = $destinoGal;
                $pdo->prepare("INSERT INTO produto_imagens (produto_id, imagem) VALUES (?, ?)")
                    ->execute([$produto_id, $nomeGal]);
            }
        }
    }

    $pdo->commit();

    if ($isAjax) {
        // Dados que o editor usa para atualizar a linha na tela sem recarregar
        $stImg = $pdo->prepare("SELECT img FROM produtos WHERE id = ?");
        $stImg->execute([$produto_id]);
        $imgBanco = (string)$stImg->fetchColumn();
        if ($imgBanco === '') {
            $stGal = $pdo->prepare("SELECT imagem FROM produto_imagens WHERE produto_id = ? ORDER BY id ASC LIMIT 1");
            $stGal->execute([$produto_id]);
            $imgBanco = (string)$stGal->fetchColumn();
        }
        $caminhoImg = ($imgBanco !== '') ? '../img/' . basename($imgBanco) : '../img/Logo.png';

        json_out([
            'sucesso' => true,
            'produto' => [
                'id'                => $produto_id,
                'name'              => $name,
                'category'          => $category,
                'aba'               => $aba,
                'price'             => $price,
                'desconto'          => $desconto,
                'estoque'           => $estoque,
                'unidade_venda'     => $unidade_venda,
                'highlight'         => $highlight,
                'caminhoImg'        => $caminhoImg,
                'peso_quantidade'   => $peso_quantidade,
                'sabor'             => $sabor,
                'indicacoes'        => $indicacoes,
                'caracteristicas'   => $caracteristicas,
                'ncm'               => $ncm,
                'cest'              => $cest,
                'origem_mercadoria' => $origem,
            ],
        ]);
    }

    header('Location: editor_estoque.php?sucesso=produto_salvo');
    exit;

} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    foreach ($arquivosCriados as $arq) {
        @unlink($arq);
    }
    falhar_salvar($e->getMessage(), $isAjax, 422);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    foreach ($arquivosCriados as $arq) {
        @unlink($arq);
    }
    registrar_erro('salvar_produto', $e);
    falhar_salvar('Não foi possível salvar o produto. Tente novamente.', $isAjax, 500);
}