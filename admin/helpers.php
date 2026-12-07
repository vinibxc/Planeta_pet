<?php
// admin/helpers.php — funções compartilhadas. Carregado por admin/conexao.php.

define('PASTA_RAIZ', dirname(__DIR__));
define('PASTA_IMG', PASTA_RAIZ . '/img');

/** Lê a configuração do arquivo privado. Ex.: cfg('db.senha') */
function cfg(string $caminho) {
    static $config = null;
    if ($config === null) {
        $arquivo = dirname(PASTA_RAIZ) . '/planeta_pet_private/config.php';
        if (!is_file($arquivo)) {
            throw new RuntimeException('Arquivo de configuração não encontrado.');
        }
        $config = require $arquivo;
    }
    $valor = $config;
    foreach (explode('.', $caminho) as $parte) {
        if (!is_array($valor) || !array_key_exists($parte, $valor)) {
            throw new RuntimeException('Configuração ausente: ' . $caminho);
        }
        $valor = $valor[$parte];
    }
    return $valor;
}

/** Registra o erro real no log do servidor (nunca mostrar ao visitante). */
function registrar_erro(string $contexto, Throwable $e): void {
    error_log('[planeta_pet][' . $contexto . '] ' . $e->getMessage());
}

/** Responde em JSON e encerra. */
function json_out(array $dados, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Sessão separada para os clientes (não mistura com a sessão do admin). */
function sessao_cliente(): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('planeta_cliente');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function cliente_logado(): ?int {
    sessao_cliente();
    return isset($_SESSION['cliente_id']) ? (int)$_SESSION['cliente_id'] : null;
}

function exigir_cliente_json(): int {
    $id = cliente_logado();
    if ($id === null) {
        json_out([
            'sucesso' => false,
            'erro' => 'Sessão expirada. Faça login novamente.',
            'redirecionar_login' => true,
        ], 401);
    }
    return $id;
}

function iniciar_sessao_cliente(int $clienteId): void {
    sessao_cliente();
    session_regenerate_id(true);
    $_SESSION['cliente_id'] = $clienteId;
}

/** Protege páginas do admin. Use exigir_admin(true) em respostas JSON. */
function exigir_admin(bool $json = false): void {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (!isset($_SESSION['admin_id'])) {
        if ($json) {
            json_out(['sucesso' => false, 'erro' => 'Não autorizado.'], 403);
        }
        header('Location: login.php');
        exit;
    }
}

/** Token CSRF da sessão do admin. Coloque no <meta name="csrf-token">. */
function csrf_token(): string {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Confere o token enviado no cabeçalho X-CSRF-Token ou no campo csrf_token. */
function csrf_exigir(bool $json = false): void {
    $enviado = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
    if ($enviado === '' || !hash_equals(csrf_token(), (string)$enviado)) {
        if ($json) {
            json_out(['sucesso' => false, 'erro' => 'Requisição inválida. Recarregue a página.'], 403);
        }
        http_response_code(403);
        exit('Requisição inválida. Recarregue a página e tente novamente.');
    }
}

function escapar($valor): string {
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

function so_digitos($valor): string {
    return preg_replace('/\D/', '', (string)$valor);
}

function validar_cpf(string $cpf): bool {
    $cpf = so_digitos($cpf);
    if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
        return false;
    }
    for ($t = 9; $t < 11; $t++) {
        $soma = 0;
        for ($c = 0; $c < $t; $c++) {
            $soma += $cpf[$c] * (($t + 1) - $c);
        }
        $digito = ((10 * $soma) % 11) % 10;
        if ((int)$cpf[$t] !== $digito) {
            return false;
        }
    }
    return true;
}

/** Celular: DDD (2 dígitos) + 9 + 8 dígitos. Ex.: 73982560240 */
function validar_celular(string $numero): bool {
    return (bool)preg_match('/^[1-9]{2}9\d{8}$/', $numero);
}

function nome_arquivo_seguro(string $prefixo, string $ext): string {
    return $prefixo . bin2hex(random_bytes(12)) . '.' . $ext;
}

/**
 * Valida um upload de imagem: extensão permitida, tamanho máximo e
 * conteúdo real (getimagesize). Retorna a extensão ou null.
 */
function validar_imagem_upload(array $arquivo, array $extensoes): ?string {
    if (($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    if (($arquivo['size'] ?? 0) > 5 * 1024 * 1024) {
        return null;
    }
    $ext = strtolower(pathinfo($arquivo['name'] ?? '', PATHINFO_EXTENSION));
    if ($ext === 'jpeg') {
        $ext = 'jpg';
    }
    if (!in_array($ext, $extensoes, true)) {
        return null;
    }
    $info = @getimagesize($arquivo['tmp_name'] ?? '');
    if ($info === false) {
        return null;
    }
    $mimes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    if (!isset($mimes[$info['mime']]) || $mimes[$info['mime']] !== $ext) {
        return null;
    }
    return $ext;
}

/** Apaga um arquivo da pasta img, aceitando só o nome (sem caminhos). */
function apagar_imagem(?string $nome): void {
    $nome = basename((string)$nome);
    if ($nome === '' || $nome === '.' || $nome === '..') {
        return;
    }
    $caminho = PASTA_IMG . '/' . $nome;
    if (is_file($caminho)) {
        @unlink($caminho);
    }
}