<?php
// admin/login.php — acesso administrativo
session_set_cookie_params([
    'path'     => '/',
    'secure'   => !empty($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_start();
require_once __DIR__ . '/conexao.php';

if (isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario'] ?? '');
    $senha   = (string)($_POST['senha'] ?? '');
    $tentativas = $_SESSION['tentativas_admin'] ?? 0;

    if ($tentativas >= 5) {
        $erro = 'Muitas tentativas. Aguarde alguns minutos e tente novamente.';
    } elseif ($usuario === '' || $senha === '') {
        $erro = 'Preencha todos os campos.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id, nome, usuario, senha FROM administradores WHERE usuario = ?");
            $stmt->execute([$usuario]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            // Só aceita senha com hash. Senhas antigas em texto puro não entram mais.
            if ($admin && password_verify($senha, (string)$admin['senha'])) {
                session_regenerate_id(true);
                unset($_SESSION['tentativas_admin']);
                $_SESSION['admin_id']   = (int)$admin['id'];
                $_SESSION['admin_nome'] = $admin['nome'] ?: $admin['usuario'];
                header('Location: index.php');
                exit;
            }

            usleep(800000);
            $_SESSION['tentativas_admin'] = $tentativas + 1;
            $erro = 'Utilizador ou palavra-passe incorretos.';
        } catch (Throwable $e) {
            registrar_erro('login_admin', $e);
            $erro = 'Erro no servidor. Tente novamente.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="<?= escapar(csrf_token()) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Planeta Pet - Acesso Administrativo</title>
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

    <?php if ($erro !== ''): ?>
        <div class="erro"><?= escapar($erro) ?></div>
    <?php endif; ?>

    <form action="login.php" method="POST" autocomplete="off">
        <div class="form-group">
            <label for="usuario">Utilizador:</label>
            <input type="text" id="usuario" name="usuario" required>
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