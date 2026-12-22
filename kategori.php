<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $catName = trim($_POST['name'] ?? '');
    if ($catName === '') {
        $error = 'Nama kategori wajib diisi.';
    } else {
        try {
            $stmt = $pdo->prepare('INSERT INTO categories (name) VALUES (:name)');
            $stmt->execute(['name' => $catName]);
            $success = 'Kategori berhasil ditambahkan.';
        } catch (PDOException $e) {
            $error = 'Kategori sudah ada atau gagal disimpan.';
        }
    }
}

if (isset($_GET['hapus'])) {
    $delId = filter_input(INPUT_GET, 'hapus', FILTER_VALIDATE_INT) ?: 0;
    if ($delId > 0) {
        try {
            $del = $pdo->prepare('DELETE FROM categories WHERE id = :id');
            $del->execute(['id' => $delId]);
            $success = 'Kategori dihapus.';
        } catch (PDOException $e) {
            $error = 'Kategori tidak bisa dihapus karena masih dipakai produk.';
        }
    }
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kategori</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<header class="topbar">
    <div class="wrap flex">
        <h1>Kelola Kategori</h1>
        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a href="tambah.php">+ Tambah Produk</a>
            <a href="../index.php">Katalog</a>
            <a href="../auth/logout.php">Logout</a>
        </nav>
    </div>
</header>

<main class="wrap">
    <?php if ($error !== ''): ?><p class="alert err"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <?php if ($success !== ''): ?><p class="alert ok"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

    <form method="post" class="box" style="margin-bottom:1.5rem;">
        <label>Nama Kategori Baru</label>
        <input type="text" name="name" placeholder="Contoh: Minuman Dingin" required>
        <button type="submit" name="add_category" value="1">Tambah Kategori</button>
    </form>

    <div class="table-box">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Kategori</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $i => $c): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <a href="kategori.php?hapus=<?= (int) $c['id'] ?>" onclick="return confirm('Hapus kategori ini?')">Hapus</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>
</body>
</html>