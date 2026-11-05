<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    // 1. Enviar ou substituir imagem (banner, marca1 ou marca2)
    if ($acao === 'upload' && isset($_FILES['nova_imagem']) && $_FILES['nova_imagem']['error'] === UPLOAD_ERR_OK) {
        $tipo = $_POST['tipo'] ?? ''; // 'banner', 'marca1' ou 'marca2'
        $ext = strtolower(pathinfo($_FILES['nova_imagem']['name'], PATHINFO_EXTENSION));
        $permitidas = ['jpg', 'jpeg', 'png', 'webp'];

        if (in_array($ext, $permitidas)) {
            $nomeArquivo = '';
            if ($tipo === 'banner') {
                $nomeArquivo = 'banner.jpg'; // ou mantemos a extensão original, mas no index.html está como banner.jpg/png
            } elseif ($tipo === 'marca1') {
                $nomeArquivo = 'marca1.png';
            } elseif ($tipo === 'marca2') {
                $nomeArquivo = 'marca2.png';
            }

            if (!empty($nomeArquivo)) {
                $destino = "../img/" . $nomeArquivo;
                
                // Se for o banner, aceitamos a extensão enviada ou padronizamos. Vamos manter o nome exato enviado ou fixo:
                if ($tipo === 'banner') {
                    $nomeArquivo = 'banner.' . $ext;
                    $destino = "../img/" . $nomeArquivo;
                    // Opcional: atualizar no index.html se necessário, ou padronizar para banner.jpg. 
                    // Vamos salvar como o nome exato que o index.html usa:
                }

                if (move_uploaded_file($_FILES['nova_imagem']['tmp_name'], "../img/" . $nomeArquivo)) {
                    chmod("../img/" . $nomeArquivo, 0644);
                }
            }
        }
    }

    // 2. Excluir imagem
    if ($acao === 'excluir') {
        $alvo = $_POST['alvo'] ?? '';
        if (in_array($alvo, ['marca1.png', 'marca2.png', 'banner.jpg', 'banner.png'])) {
            $caminho = "../img/" . $alvo;
            if (file_exists($caminho)) {
                unlink($caminho); // Remove o arquivo
            }
        }
    }
}

header("Location: editor_estoque.php?sucesso=banner_marcas");
exit;