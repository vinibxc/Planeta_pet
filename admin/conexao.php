<?php
// /var/www/planeta_pet/admin/conexao.php

$host = 'localhost'; 
$db   = 'planeta_pet';
$user = 'root';
$pass = '';

/*$host = '100.84.33.18'; // O seu IP do Tailscale que já está a funcionar
$db   = 'planeta_pet';
$user = 'planeta_user';
$pass = 'SENHA_REMOVIDA';*/

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erro ao ligar à base de dados: " . $e->getMessage());
}
?>