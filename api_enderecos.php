<?php
// api_enderecos.php — endereços do cliente logado (ignora cliente_id enviado pelo navegador)
require_once __DIR__ . '/admin/conexao.php';
header('Content-Type: application/json; charset=utf-8');

$acao  = $_GET['acao'] ?? '';
$dados = json_decode(file_get_contents('php://input'), true);
if (!is_array($dados)) {
    $dados = [];
}

try {
    $clienteId = exigir_cliente_json();

    if ($acao === 'listar') {
        $stmt = $pdo->prepare("SELECT * FROM enderecos WHERE cliente_id = ? ORDER BY id DESC");
        $stmt->execute([$clienteId]);
        json_out(['sucesso' => true, 'enderecos' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_out(['sucesso' => false, 'erro' => 'Método não permitido.'], 405);
    }

    if ($acao === 'cadastrar') {
        $cep         = so_digitos($dados['cep'] ?? '');
        $rua         = mb_substr(trim($dados['rua'] ?? ''), 0, 150);
        $numero      = mb_substr(trim($dados['numero'] ?? ''), 0, 20);
        $complemento = mb_substr(trim($dados['complemento'] ?? ''), 0, 100);
        $bairro      = mb_substr(trim($dados['bairro'] ?? ''), 0, 100);
        $cidade      = mb_substr(trim($dados['cidade'] ?? ''), 0, 100);
        $estado      = strtoupper(trim($dados['estado'] ?? ''));

        if ($rua === '' || $numero === '' || $bairro === '' || $cidade === '' || !preg_match('/^[A-Z]{2}$/', $estado)) {
            json_out(['sucesso' => false, 'erro' => 'Preencha todos os campos obrigatórios do endereço.']);
        }
        if ($cep !== '' && strlen($cep) !== 8) {
            json_out(['sucesso' => false, 'erro' => 'CEP inválido.']);
        }

        $stmt = $pdo->prepare(
            "INSERT INTO enderecos (cliente_id, cep, rua, numero, complemento, bairro, cidade, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$clienteId, $cep, $rua, $numero, $complemento, $bairro, $cidade, $estado]);

        json_out(['sucesso' => true, 'mensagem' => 'Endereço cadastrado com sucesso!', 'id' => (int)$pdo->lastInsertId()]);
    }

    if ($acao === 'excluir') {
        $id = (int)($dados['id'] ?? 0);
        if ($id <= 0) {
            json_out(['sucesso' => false, 'erro' => 'Endereço inválido.']);
        }
        // O AND cliente_id garante que só apaga endereço do próprio cliente
        $stmt = $pdo->prepare("DELETE FROM enderecos WHERE id = ? AND cliente_id = ?");
        $stmt->execute([$id, $clienteId]);
        if ($stmt->rowCount() === 0) {
            json_out(['sucesso' => false, 'erro' => 'Endereço não encontrado.']);
        }
        json_out(['sucesso' => true, 'mensagem' => 'Endereço removido.']);
    }

    json_out(['sucesso' => false, 'erro' => 'Ação inválida.'], 400);
} catch (Throwable $e) {
    registrar_erro('enderecos', $e);
    json_out(['sucesso' => false, 'erro' => 'Erro no servidor. Tente novamente.'], 500);
}