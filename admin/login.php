<?php
// /var/www/planeta_pet/admin/login.php
session_start();
require_once 'conexao.php';

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario']);
    $senha = $_POST['senha'];

    if (!empty($usuario) && !empty($senha)) {
        try {
            // Procurar o utilizador no banco de dados
            $stmt = $pdo->prepare("SELECT * FROM administradores WHERE usuario = :usuario");
            $stmt->execute(['usuario' => $usuario]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($admin) {
                $senhaBanco = $admin['senha'];
                $acessoPermitido = false;

                // 1. Verifica se usou password_hash padrão do PHP
                if (password_verify($senha, $senhaBanco)) {
                    $acessoPermitido = true;
                }
                // 2. Verifica se usou SHA-256 (compatibilidade com o modelo antigo)
                elseif ($senhaBanco === hash('sha256', $senha)) {
                    $acessoPermitido = true;
                }
                // 3. Verifica se está em texto plano (caso tenha cadastrado direto no banco)
                elseif ($senhaBanco === $senha) {
                    $acessoPermitido = true;
                }

                if ($acessoPermitido) {
                    $_SESSION['admin_id'] = $admin['id'];
                    $_SESSION['admin_nome'] = $admin['nome'] ?? $admin['usuario'];
                    
                    header("Location: index.php");
                    exit;
                } else {
                    $erro = "Utilizador ou palavra-passe incorretos!";
                }
            } else {
                $erro = "Utilizador ou palavra-passe incorretos!";
            }
        } catch (PDOException $e) {
            $erro = "Erro na base de dados: " . $e->getMessage();
        }
    } else {
        $erro = "Por favor, preencha todos os campos!";
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Planeta Pet - Login Administrativo</title>
    <link rel="icon" href="../img/Logo.png" type="image/png">   
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-container { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); width: 100%; max-width: 350px; }
        h2 { text-align: center; color: #1e521e; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="text"], input[type="password"] { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        button { width: 100%; padding: 10px; background: #2e8b57; color: white; border: none; border-radius: 4px; font-size: 16px; cursor: pointer; }
        button:hover { background: #1e521e; }
        .erro { color: red; text-align: center; margin-bottom: 15px; font-size: 14px; }
    </style>
</head>
<body>

<div class="login-container">
    <h2>Acesso Restrito</h2>
    
    <?php if (!empty($erro)): ?>
        <div class="erro"><?php echo $erro; ?></div>
    <?php endif; ?>

    <form action="login.php" method="POST">
        <div class="form-group">
            <label for="usuario">Utilizador:</label>
            <input type="text" id="usuario" name="usuario" required autocomplete="off">
        </div>
        <div class="form-group">
            <label for="senha">Palavra-passe:</label>
            <input type="password" id="senha" name="senha" required>
        </div>
        <button type="submit">Entrar</button>
    </form>
</div>

</body>
</html>