<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/koneksi.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '' || $username === '' || $password === '') {
        $error = 'Semua field wajib diisi.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } else {
        $cek = $pdo->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
        $cek->execute(['username' => $username]);

        if ($cek->fetch()) {
            $error = 'Username sudah dipakai.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins  = $pdo->prepare(
                'INSERT INTO users (name, username, password, role) VALUES (:name, :username, :password, :role)'
            );
            $ins->execute([
                'name'     => $name,
                'username' => $username,
                'password' => $hash,
                'role'     => 'user',
            ]);
            $success = 'Akun berhasil dibuat. Silakan login.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - UMKM</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<main class="box">
    <h1>Daftar Akun</h1>
    <?php if ($error !== ''): ?><p class="alert err"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <?php if ($success !== ''): ?><p class="alert ok"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

    <form method="post">
        <label>Nama Lengkap</label>
        <input type="text" name="name" required>

        <label>Username</label>
        <input type="text" name="username" required>

        <label>Password (min. 6 karakter)</label>
        <input type="password" name="password" required>

        <button type="submit">Daftar</button>
    </form>
    <p><a href="login.php">Login</a> | <a href="../index.php">Katalog</a></p>
</main>
</body>
</html>