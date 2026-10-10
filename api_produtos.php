<?php
header('Content-Type: application/json; charset=utf-8');

$host = 'localhost';
$db   = 'planeta_pet';
$user = 'root';
$pass = ''; 

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->query("SELECT name, category, price, img, highlight, aba, unidade_venda, estoque FROM produtos");
    $produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($produtos as &$produto) {
        $produto['price'] = (float)$produto['price'];
        $produto['highlight'] = (bool)$produto['highlight'];
        $produto['estoque'] = (int)$produto['estoque'];
    }

    echo json_encode($produtos);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Falha na conexão com a base de dados.']);
}
?>