<?php
// admin/salvar_categoria.php — cria uma aba/categoria nova (somente admin logado, com token CSRF)
session_start();
require_once __DIR__ . '/conexao.php';

exigir_admin(true);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['sucesso' => false, 'erro' => 'Método não permitido.'], 405);
}
csrf_exigir(true);

$dados     = json_decode(file_get_contents('php://input'), true) ?: [];
$aba       = mb_substr(trim((string)($dados['aba'] ?? '')), 0, 100);
$categoria = mb_substr(trim((string)($dados['categoria'] ?? '')), 0, 100);

if ($aba === '' || $categoria === '') {
    json_out(['sucesso' => false, 'erro' => 'Informe o nome da Aba e da Categoria.']);
}

try {
    // Mantém o comportamento atual: registro base que fixa a aba/categoria no sistema
    $stmt = $pdo->prepare(
        "INSERT INTO produtos (name, category, aba, price, estoque, unidade_venda, img) VALUES (?, ?, ?, 0.00, 0, 'unidade', '')"
    );
    $stmt->execute(['[Nova Categoria] - ' . $categoria, $categoria, $aba]);
    json_out(['sucesso' => true, 'mensagem' => 'Aba/Categoria cadastrada com sucesso!']);
} catch (Throwable $e) {
    registrar_erro('salvar_categoria', $e);
    json_out(['sucesso' => false, 'erro' => 'Erro ao salvar. Tente novamente.'], 500);
}
