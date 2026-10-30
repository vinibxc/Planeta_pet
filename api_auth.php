<?php
require_once 'admin/conexao.php'; // Certifique-se de que o caminho da conexão está correto

header('Content-Type: application/json');

$acao = $_GET['acao'] ?? '';
$data = json_decode(file_get_contents('php://input'), true);

// Função para higienizar números (remove caracteres não numéricos)
function sanitizarNumeros($valor) {
    return preg_replace('/[^0-9]/', '', $valor);
}

// Função para validação matemática de CPF no backend
function validarCPFServidor($cpf) {
    $cpf = sanitizarNumeros($cpf);
    if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
        return false;
    }
    for ($t = 9; $t < 11; $t++) {
        for ($d = 0, $c = 0; $c < $t; $c++) {
            $d += $cpf[$c] * (($t + 1) - $c);
        }
        $d = ((10 * $d) % 11) % 10;
        if ($cpf[$c] != $d) {
            return false;
        }
    }
    return true;
}

// ==========================================
// REGISTRAR NOVO CLIENTE
// ==========================================
if ($acao === 'cadastrar') {
    $nome = trim($data['nome'] ?? $_POST['nome'] ?? '');
    $telefone_bruto = trim($data['telefone'] ?? $_POST['telefone'] ?? '');
    $email = trim($data['email'] ?? $_POST['email'] ?? '');
    $senha = $data['senha'] ?? $_POST['senha'] ?? '';
    $cpf_bruto = trim($data['cpf'] ?? $_POST['cpf'] ?? '');

    $cpf = sanitizarNumeros($cpf_bruto);
    $telefone_limpo = sanitizarNumeros($telefone_bruto);

    // Validação de Preenchimento Obrigatório
    if (!$nome || !$email || !$senha || !$cpf || !$telefone_limpo) {
        echo json_encode(['sucesso' => false, 'erro' => 'Preencha todos os campos obrigatórios.']);
        exit;
    }

    // Validação de CPF
    if (!validarCPFServidor($cpf)) {
        echo json_encode(['sucesso' => false, 'erro' => 'CPF inválido. Verifique o número informado.']);
        exit;
    }

    // Validação de Estrutura de E-mail
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['sucesso' => false, 'erro' => 'Endereço de e-mail com formato inválido.']);
        exit;
    }

    // Validação de Celular (DDD de 2 dígitos + Celular de 9 dígitos iniciando em 9)
    if (!preg_match('/^[1-9]{2}9[0-9]{8}$/', $telefone_limpo)) {
        echo json_encode(['sucesso' => false, 'erro' => 'O telefone de celular deve conter DDD e 9 dígitos (ex: 73982560240).']);
        exit;
    }

    // Encripta a senha antes de guardar no banco
    $senha_hash = password_hash($senha, PASSWORD_DEFAULT);

    try {
        $stmt = $pdo->prepare("INSERT INTO clientes (nome, email, senha_hash, telefone, cpf) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$nome, $email, $senha_hash, $telefone_bruto, $cpf]);
        
        echo json_encode(['sucesso' => true, 'mensagem' => 'Conta criada com sucesso!']);
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) { // Erro de duplicado (e-mail ou CPF já registrado)
            echo json_encode(['sucesso' => false, 'erro' => 'Este e-mail ou CPF já está registado.']);
        } else {
            echo json_encode(['sucesso' => false, 'erro' => 'Erro no servidor: ' . $e->getMessage()]);
        }
    }
}

// ==========================================
// LOGIN DE CLIENTE
// ==========================================
elseif ($acao === 'login') {
    $email = trim($data['email'] ?? $_POST['email'] ?? '');
    $senha = $data['senha'] ?? $_POST['senha'] ?? '';

    if (!$email || !$senha) {
        echo json_encode(['sucesso' => false, 'erro' => 'Insira e-mail e palavra-passe.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT id, nome, email, telefone, cpf, senha_hash FROM clientes WHERE email = ?");
        $stmt->execute([$email]);
        $cliente = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($cliente && password_verify($senha, $cliente['senha_hash'])) {
            unset($cliente['senha_hash']); 
            echo json_encode(['sucesso' => true, 'cliente' => $cliente]);
        } else {
            echo json_encode(['sucesso' => false, 'erro' => 'E-mail ou palavra-passe incorretos.']);
        }
    } catch (PDOException $e) {
        echo json_encode(['sucesso' => false, 'erro' => 'Erro no servidor: ' . $e->getMessage()]);
    }
}

// ==========================================
// ATUALIZAR PERFIL DO CLIENTE
// ==========================================
elseif ($acao === 'atualizar_perfil') {
    $id = isset($data['id']) ? intval($data['id']) : (isset($_POST['id']) ? intval($_POST['id']) : 0);
    $nome = isset($data['nome']) ? trim($data['nome']) : (isset($_POST['nome']) ? trim($_POST['nome']) : '');
    $telefone_bruto = isset($data['telefone']) ? trim($data['telefone']) : (isset($_POST['telefone']) ? trim($_POST['telefone']) : '');
    $cpf_bruto = isset($data['cpf']) ? trim($data['cpf']) : (isset($_POST['cpf']) ? trim($_POST['cpf']) : '');

    $cpf = sanitizarNumeros($cpf_bruto);

    if ($id <= 0 || empty($nome) || empty($cpf)) {
        echo json_encode(['sucesso' => false, 'erro' => 'Dados inválidos. O Nome e o CPF são obrigatórios.']);
        exit;
    }

    if (!validarCPFServidor($cpf)) {
        echo json_encode(['sucesso' => false, 'erro' => 'CPF inválido.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("UPDATE clientes SET nome = :nome, telefone = :telefone, cpf = :cpf WHERE id = :id");
        $stmt->execute([
            ':nome' => $nome,
            ':telefone' => $telefone_bruto,
            ':cpf' => $cpf,
            ':id' => $id
        ]);

        echo json_encode(['sucesso' => true, 'mensagem' => 'Perfil atualizado com sucesso!']);
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            echo json_encode(['sucesso' => false, 'erro' => 'Este CPF já está sendo utilizado por outra conta.']);
        } else {
            echo json_encode(['sucesso' => false, 'erro' => 'Erro ao atualizar no banco de dados: ' . $e->getMessage()]);
        }
    }
}

// ==========================================
// REDEFINIR SENHA (VALIDAÇÃO VIA E-MAIL E CPF)
// ==========================================
elseif ($acao === 'recuperar') {
    // Agora esperamos e-mail, cpf e a nova senha
    $email = trim($data['email'] ?? $_POST['email'] ?? '');
    $cpf_bruto = trim($data['cpf'] ?? $_POST['cpf'] ?? '');
    $nova_senha = $data['nova_senha'] ?? $_POST['nova_senha'] ?? '';

    $cpf = sanitizarNumeros($cpf_bruto);

    if (!$email || !$cpf || !$nova_senha) {
        echo json_encode(['sucesso' => false, 'erro' => 'Todos os campos são obrigatórios.']);
        exit;
    }

    try {
        // 1. Verifica se existe um cliente com ESTE e-mail e ESTE CPF
        $stmt = $pdo->prepare("SELECT id FROM clientes WHERE email = ? AND cpf = ?");
        $stmt->execute([$email, $cpf]);
        $cliente = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$cliente) {
            // Se não bater, não revelamos qual dos dois está errado por segurança
            echo json_encode(['sucesso' => false, 'erro' => 'Os dados informados não conferem com nenhum registo em nosso sistema.']);
            exit;
        }

        // 2. Se os dados conferem, encriptamos a nova senha
        $novoHash = password_hash($nova_senha, PASSWORD_DEFAULT);

        // 3. Atualizamos no banco
        $stmtUpdate = $pdo->prepare("UPDATE clientes SET senha_hash = ? WHERE id = ?");
        $stmtUpdate->execute([$novoHash, $cliente['id']]);

        echo json_encode([
            'sucesso' => true, 
            'mensagem' => 'A sua palavra-passe foi alterada com sucesso! Já pode entrar com a nova senha.'
        ]);
    } catch (PDOException $e) {
        echo json_encode(['sucesso' => false, 'erro' => 'Erro no servidor: ' . $e->getMessage()]);
    }
}
?>