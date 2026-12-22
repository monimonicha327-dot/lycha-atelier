<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/koneksi.php';

if (isset($_SESSION['user_id'])) {
    $tujuan = (($_SESSION['role'] ?? '') === 'admin') ? '../pages/dashboard.php' : '../index.php';
    header('Location: ' . $tujuan);
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare('SELECT id, name, username, password, role FROM users WHERE username = :username LIMIT 1');
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']  = (int) $user['id'];
            $_SESSION['name']     = $user['name'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = $user['role'];

            $tujuan = ($user['role'] === 'admin') ? '../pages/dashboard.php' : '../index.php';
            header('Location: ' . $tujuan);
            exit;
        }
        $error = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - UMKM</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<main class="box">
    <h1>Login</h1>
    <?php if ($error !== ''): ?><p class="alert err"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

    <form method="post">
        <label>Username</label>
        <input type="text" name="username" required>

        <label>Password</label>
        <input type="password" name="password" required>

        <button type="submit">Masuk</button>
    </form>
    <p><a href="register.php">Belum punya akun? Register</a> | <a href="../index.php">Katalog</a></p>
</main>
</body>
</html>