<?php
require_once 'admin/conexao.php'; // Certifique-se de que o caminho da conexão está correto

header('Content-Type: application/json');

$acao = $_GET['acao'] ?? '';
$data = json_decode(file_get_contents('php://input'), true);

// ==========================================
// REGISTAR NOVO CLIENTE
// ==========================================
if ($acao === 'cadastrar') {
    $nome = $data['nome'] ?? '';
    $telefone = $data['telefone'] ?? '';
    $email = $data['email'] ?? '';
    $senha = $data['senha'] ?? '';

    if (!$nome || !$email || !$senha) {
        echo json_encode(['sucesso' => false, 'erro' => 'Preencha todos os campos obrigatórios.']);
        exit;
    }

    // Encripta a palavra-passe antes de a guardar
    $senha_hash = password_hash($senha, PASSWORD_DEFAULT);

    try {
        // Altera a query para inserir na coluna senha_hash
        $stmt = $pdo->prepare("INSERT INTO clientes (nome, email, senha_hash, telefone) VALUES (?, ?, ?, ?)");
        $stmt->execute([$nome, $email, $senha_hash, $telefone]);
        
        echo json_encode(['sucesso' => true, 'mensagem' => 'Conta criada com sucesso!']);
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) { // Erro de duplicado (e.g., e-mail já existe)
            echo json_encode(['sucesso' => false, 'erro' => 'Este e-mail já está registado.']);
        } else {
            echo json_encode(['sucesso' => false, 'erro' => 'Erro no servidor: ' . $e->getMessage()]);
        }
    }
}

// ==========================================
// LOGIN DE CLIENTE
// ==========================================
elseif ($acao === 'login') {
    $email = $data['email'] ?? '';
    $senha = $data['senha'] ?? '';

    if (!$email || !$senha) {
        echo json_encode(['sucesso' => false, 'erro' => 'Insira e-mail e palavra-passe.']);
        exit;
    }

    try {
        // Altera a query para selecionar a coluna senha_hash
        $stmt = $pdo->prepare("SELECT id, nome, email, telefone, senha_hash FROM clientes WHERE email = ?");
        $stmt->execute([$email]);
        $cliente = $stmt->fetch(PDO::FETCH_ASSOC);

        // Verifica se o cliente existe e se a senha inserida corresponde ao hash na base de dados
        if ($cliente && password_verify($senha, $cliente['senha_hash'])) {
            
            // Remove o hash por segurança antes de enviar os dados para o localStorage do JavaScript
            unset($cliente['senha_hash']); 
            
            echo json_encode(['sucesso' => true, 'cliente' => $cliente]);
        } else {
            echo json_encode(['sucesso' => false, 'erro' => 'E-mail ou palavra-passe incorretos.']);
        }
    } catch (PDOException $e) {
        echo json_encode(['sucesso' => false, 'erro' => 'Erro no servidor: ' . $e->getMessage()]);
    }
}
?>