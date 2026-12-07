<?php
// api_auth.php — cadastro, login e sessão do cliente
require_once __DIR__ . '/admin/conexao.php';
header('Content-Type: application/json; charset=utf-8');

$acao  = $_GET['acao'] ?? '';
$dados = json_decode(file_get_contents('php://input'), true);
if (!is_array($dados)) {
    $dados = [];
}

if (!in_array($acao, ['eu', 'sair'], true) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['sucesso' => false, 'erro' => 'Método não permitido.'], 405);
}

function cliente_publico(array $c): array {
    return [
        'id'       => (int)$c['id'],
        'nome'     => $c['nome'],
        'email'    => $c['email'],
        'telefone' => $c['telefone'],
        'cpf'      => $c['cpf'],
    ];
}

try {
    switch ($acao) {

        // ---------- CADASTRO ----------
        case 'cadastrar':
            $nome     = trim($dados['nome'] ?? '');
            $email    = mb_strtolower(trim($dados['email'] ?? ''));
            $senha    = (string)($dados['senha'] ?? '');
            $cpf      = so_digitos($dados['cpf'] ?? '');
            $telefone = so_digitos($dados['telefone'] ?? '');

            if ($nome === '' || $email === '' || $senha === '' || $cpf === '' || $telefone === '') {
                json_out(['sucesso' => false, 'erro' => 'Preencha todos os campos obrigatórios.']);
            }
            if (mb_strlen($nome) > 100) {
                json_out(['sucesso' => false, 'erro' => 'Nome muito longo.']);
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) {
                json_out(['sucesso' => false, 'erro' => 'Endereço de e-mail inválido.']);
            }
            if (strlen($senha) < 8 || strlen($senha) > 72) {
                json_out(['sucesso' => false, 'erro' => 'A senha deve ter entre 8 e 72 caracteres.']);
            }
            if (!validar_cpf($cpf)) {
                json_out(['sucesso' => false, 'erro' => 'CPF inválido. Verifique o número informado.']);
            }
            if (!validar_celular($telefone)) {
                json_out(['sucesso' => false, 'erro' => 'Informe um celular com DDD (ex: 73982560240).']);
            }

            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO clientes (nome, email, senha_hash, telefone, cpf) VALUES (?, ?, ?, ?, ?)"
                );
                $stmt->execute([$nome, $email, password_hash($senha, PASSWORD_DEFAULT), $telefone, $cpf]);
                json_out(['sucesso' => true, 'mensagem' => 'Conta criada com sucesso!']);
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    // Mensagem neutra: não revela se o e-mail ou CPF já existe
                    json_out(['sucesso' => false, 'erro' => 'Não foi possível concluir o cadastro. Verifique os dados ou faça login se já tiver conta.']);
                }
                throw $e;
            }
            break;

        // ---------- LOGIN ----------
        case 'login':
            $email = mb_strtolower(trim($dados['email'] ?? ''));
            $senha = (string)($dados['senha'] ?? '');

            if ($email === '' || $senha === '') {
                json_out(['sucesso' => false, 'erro' => 'Insira e-mail e palavra-passe.']);
            }

            sessao_cliente();
            $tentativas = $_SESSION['tentativas_login'] ?? 0;
            if ($tentativas >= 5) {
                json_out(['sucesso' => false, 'erro' => 'Muitas tentativas. Aguarde alguns minutos.'], 429);
            }

            $stmt = $pdo->prepare("SELECT id, nome, email, telefone, cpf, senha_hash FROM clientes WHERE email = ?");
            $stmt->execute([$email]);
            $cliente = $stmt->fetch(PDO::FETCH_ASSOC);

            $ok = $cliente && !empty($cliente['senha_hash']) && password_verify($senha, $cliente['senha_hash']);
            if (!$ok) {
                usleep(800000);
                $_SESSION['tentativas_login'] = $tentativas + 1;
                json_out(['sucesso' => false, 'erro' => 'E-mail ou palavra-passe incorretos.']);
            }

            unset($_SESSION['tentativas_login']);
            iniciar_sessao_cliente((int)$cliente['id']);
            json_out(['sucesso' => true, 'cliente' => cliente_publico($cliente)]);
            break;

        // ---------- LOGIN COM GOOGLE ----------
        case 'google':
            $credential = (string)($dados['credential'] ?? '');
            if ($credential === '') {
                json_out(['sucesso' => false, 'erro' => 'Token do Google não recebido.']);
            }

            $autoload = __DIR__ . '/vendor/autoload.php';
            if (!is_file($autoload)) {
                throw new RuntimeException('Biblioteca do Google não instalada (vendor/).');
            }
            require_once $autoload;

            $client  = new Google\Client(['client_id' => cfg('google.client_id')]);
            $payload = $client->verifyIdToken($credential);

            if (!$payload || empty($payload['email_verified'])) {
                json_out(['sucesso' => false, 'erro' => 'Não foi possível validar sua conta Google.']);
            }

            $googleId = (string)$payload['sub'];
            $email    = mb_strtolower((string)$payload['email']);
            $nome     = trim((string)($payload['name'] ?? '')) ?: $email;

            $stmt = $pdo->prepare("SELECT id, nome, email, telefone, cpf, google_id FROM clientes WHERE google_id = ? OR email = ? LIMIT 1");
            $stmt->execute([$googleId, $email]);
            $cliente = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($cliente) {
                if (empty($cliente['google_id'])) {
                    $pdo->prepare("UPDATE clientes SET google_id = ? WHERE id = ?")->execute([$googleId, $cliente['id']]);
                }
            } else {
                $pdo->prepare("INSERT INTO clientes (nome, email, google_id) VALUES (?, ?, ?)")
                    ->execute([$nome, $email, $googleId]);
                $novoId = (int)$pdo->lastInsertId();
                $stmt = $pdo->prepare("SELECT id, nome, email, telefone, cpf, google_id FROM clientes WHERE id = ?");
                $stmt->execute([$novoId]);
                $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
            }

            iniciar_sessao_cliente((int)$cliente['id']);
            json_out(['sucesso' => true, 'cliente' => cliente_publico($cliente)]);
            break;

        // ---------- DADOS DA SESSÃO ATUAL ----------
        case 'eu':
            $id = cliente_logado();
            if ($id === null) {
                json_out(['sucesso' => true, 'logado' => false]);
            }
            $stmt = $pdo->prepare("SELECT id, nome, email, telefone, cpf FROM clientes WHERE id = ?");
            $stmt->execute([$id]);
            $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$cliente) {
                json_out(['sucesso' => true, 'logado' => false]);
            }
            json_out(['sucesso' => true, 'logado' => true, 'cliente' => cliente_publico($cliente)]);
            break;

        // ---------- SAIR ----------
        case 'sair':
            sessao_cliente();
            $_SESSION = [];
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => '/',
                'secure'   => !empty($_SERVER['HTTPS']),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_destroy();
            json_out(['sucesso' => true]);
            break;

        // ---------- ATUALIZAR PERFIL (sempre o cliente da sessão) ----------
        case 'atualizar_perfil':
            $id       = exigir_cliente_json();
            $nome     = trim($dados['nome'] ?? '');
            $telefone = so_digitos($dados['telefone'] ?? '');
            $cpf      = so_digitos($dados['cpf'] ?? '');

            if ($nome === '' || mb_strlen($nome) > 100) {
                json_out(['sucesso' => false, 'erro' => 'Informe um nome válido.']);
            }
            if (!validar_cpf($cpf)) {
                json_out(['sucesso' => false, 'erro' => 'CPF inválido.']);
            }
            if (!validar_celular($telefone)) {
                json_out(['sucesso' => false, 'erro' => 'Informe um celular com DDD (ex: 73982560240).']);
            }

            try {
                $stmt = $pdo->prepare("UPDATE clientes SET nome = ?, telefone = ?, cpf = ? WHERE id = ?");
                $stmt->execute([$nome, $telefone, $cpf, $id]);
                json_out(['sucesso' => true, 'mensagem' => 'Perfil atualizado com sucesso!']);
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    json_out(['sucesso' => false, 'erro' => 'Não foi possível salvar. Verifique o CPF informado.']);
                }
                throw $e;
            }
            break;

        // ---------- REDEFINIR SENHA ----------
        // Desativado: redefinir só com e-mail + CPF permitia tomar contas alheias.
        // Será substituído por link enviado ao e-mail.
        case 'recuperar':
            json_out([
                'sucesso' => false,
                'erro' => 'A redefinição de senha pelo site está indisponível no momento. Fale com a loja pelo WhatsApp para redefinir sua senha.',
            ]);
            break;

        default:
            json_out(['sucesso' => false, 'erro' => 'Ação inválida.'], 400);
    }
} catch (Throwable $e) {
    registrar_erro('api_auth:' . $acao, $e);
    json_out(['sucesso' => false, 'erro' => 'Erro no servidor. Tente novamente em instantes.'], 500);
}