<?php
session_start();
require_once __DIR__ . '/helpers.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
csrf_exigir();

// Pasta de imagens do site (uma pasta acima de /admin)
$imgDir = realpath(__DIR__ . '/../img');
$arquivoAtual = $imgDir ? $imgDir . '/banner_atual.txt' : null;

const EXT_BANNER = ['jpg', 'jpeg', 'png', 'webp'];
const EXT_MARCA  = ['jpg', 'jpeg', 'png'];
const TAMANHO_MAX_BANNER = 2 * 1024 * 1024;

function voltarEditor(array $params)
{
    header("Location: editor_estoque.php?" . http_build_query($params));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    voltarEditor(['erro' => 'metodo']);
}
if (!$imgDir || !is_dir($imgDir) || !is_writable($imgDir)) {
    voltarEditor(['erro' => 'pasta_img']);
}

$acao = $_POST['acao'] ?? '';
$tipo = $_POST['tipo'] ?? '';

// 1. ENVIAR / SUBSTITUIR IMAGEM
if ($acao === 'upload') {
    if (!isset($_FILES['nova_imagem'])) {
        voltarEditor(['erro' => 'sem_arquivo']);
    }
    $file = $_FILES['nova_imagem'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $erroPhp = in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? 'tamanho' : 'upload';
        voltarEditor(['erro' => $erroPhp]);
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if ($ext === 'jpeg') {
        $ext = 'jpg';
    }

    if (@getimagesize($file['tmp_name']) === false) {
        voltarEditor(['erro' => 'nao_imagem']);
    }

    // BANNER
    if ($tipo === 'banner') {
        if (!in_array($ext, EXT_BANNER, true)) {
            voltarEditor(['erro' => 'formato']);
        }
        if ($file['size'] > TAMANHO_MAX_BANNER) {
            voltarEditor(['erro' => 'tamanho']);
        }

        $novoNome = 'banner_' . time() . '.' . $ext;
        $destino  = $imgDir . '/' . $novoNome;

        if (!move_uploaded_file($file['tmp_name'], $destino)) {
            voltarEditor(['erro' => 'upload']);
        }
        chmod($destino, 0644);

        foreach (glob($imgDir . '/banner_*.*') as $antigo) {
            $e = strtolower(pathinfo($antigo, PATHINFO_EXTENSION));
            if ($antigo !== $destino && in_array($e, EXT_BANNER, true)) {
                @unlink($antigo);
            }
        }

        file_put_contents($arquivoAtual, $novoNome);
        voltarEditor(['sucesso' => 'banner_marcas']);
    }

    // MARCAS
    if ($tipo === 'marca1' || $tipo === 'marca2') {
        if (!in_array($ext, EXT_MARCA, true)) {
            voltarEditor(['erro' => 'formato']);
        }
        $nomeMarca = ($tipo === 'marca1') ? 'marca1.png' : 'marca2.png';
        $destino   = $imgDir . '/' . $nomeMarca;

        if (!move_uploaded_file($file['tmp_name'], $destino)) {
            voltarEditor(['erro' => 'upload']);
        }
        chmod($destino, 0644);
        voltarEditor(['sucesso' => 'banner_marcas']);
    }

    voltarEditor(['erro' => 'tipo']);
}

// 2. EXCLUIR MARCA
if ($acao === 'excluir') {
    $alvo = $_POST['alvo'] ?? '';
    if (in_array($alvo, ['marca1.png', 'marca2.png'], true)) {
        $caminho = $imgDir . '/' . $alvo;
        if (is_file($caminho)) {
            unlink($caminho);
        }
        voltarEditor(['sucesso' => 'banner_marcas']);
    }
    voltarEditor(['erro' => 'alvo']);
}

voltarEditor(['erro' => 'acao']);