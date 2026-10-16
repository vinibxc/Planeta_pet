<?php
require_once __DIR__ . '/admin/conexao.php';
header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET");
header("Access-Control-Allow-Headers: Content-Type");
//conexão pro localhost
/*$host = 'localhost';
$db   = 'planeta_pet';
$user = 'root';
$pass = '';*/
// conexão que o servidor usa
/*$host = '100.84.33.18';
$db   = 'planeta_pet';
$user = 'planeta_user';
$pass = 'SENHA_REMOVIDA'; */
try {
    $acao = $_GET['acao'] ?? '';
    $dados = json_decode(file_get_contents("php://input"), true);

    // 1. LISTAR ENDEREÇOS DE UM CLIENTE
    if ($acao === 'listar') {
        $cliente_id = $_GET['cliente_id'] ?? 0;
        
        $stmt = $pdo->prepare("SELECT * FROM enderecos WHERE cliente_id = ? ORDER BY id DESC");
        $stmt->execute([$cliente_id]);
        $enderecos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['sucesso' => true, 'enderecos' => $enderecos]);
        exit;
    }

    // 2. CADASTRAR NOVO ENDEREÇO
    if ($acao === 'cadastrar') {
        $cliente_id = $dados['cliente_id'] ?? 0;
        $cep = $dados['cep'] ?? '';
        $rua = $dados['rua'] ?? '';
        $numero = $dados['numero'] ?? '';
        $complemento = $dados['complemento'] ?? '';
        $bairro = $dados['bairro'] ?? '';
        $cidade = $dados['cidade'] ?? '';
        $estado = $dados['estado'] ?? '';

        if (!$cliente_id || empty($rua) || empty($numero) || empty($bairro) || empty($cidade) || empty($estado)) {
            echo json_encode(['sucesso' => false, 'erro' => 'Preencha todos os campos obrigatórios do endereço.']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO enderecos (cliente_id, cep, rua, numero, complemento, bairro, cidade, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$cliente_id, $cep, $rua, $numero, $complemento, $bairro, $cidade, $estado]);

        echo json_encode(['sucesso' => true, 'mensagem' => 'Endereço cadastrado com sucesso!', 'id' => $pdo->lastInsertId()]);
        exit;
    }
// 3. EXCLUIR ENDEREÇO
    if ($acao === 'excluir') {
        $id = $dados['id'] ?? 0;
        $cliente_id = $dados['cliente_id'] ?? 0;

        if (!$id || !$cliente_id) {
            echo json_encode(['sucesso' => false, 'erro' => 'Dados inválidos para exclusão.']);
            exit;
        }

        $stmt = $pdo->prepare("DELETE FROM enderecos WHERE id = ? AND cliente_id = ?");
        $stmt->execute([$id, $cliente_id]);

        echo json_encode(['sucesso' => true, 'mensagem' => 'Endereço removido.']);
        exit;
    }
} catch (PDOException $e) {
    echo json_encode(['sucesso' => false, 'erro' => 'Erro no servidor: ' . $e->getMessage()]);
}
?>