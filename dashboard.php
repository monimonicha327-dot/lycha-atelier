<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../index.php');
    exit;
}

$totalProduk   = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$totalKategori = (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();

$products = $pdo->query(
    'SELECT p.id, p.name, p.price, p.stock, p.image, c.name AS category_name
     FROM products p
     INNER JOIN categories c ON p.category_id = c.id
     ORDER BY p.created_at DESC'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard UMKM</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<header class="topbar">
    <div class="wrap flex">
        <h1>Lycha.Atelier</h1>
        <nav>
            <a href="../index.php">Katalog</a>
            <a href="kategori.php">Kelola Kategori</a>
            <a href="tambah.php">+ Tambah Produk</a>
            <a href="../auth/logout.php">Logout (<?= htmlspecialchars((string) $_SESSION['username'], ENT_QUOTES, 'UTF-8') ?>)</a>
        </nav>
    </div>
</header>

<main class="wrap">
    <div class="stats">
        <div class="stat"><span>Total Produk</span><strong><?= $totalProduk ?></strong></div>
        <div class="stat"><span>Total Kategori</span><strong><?= $totalKategori ?></strong></div>
    </div>

    <div class="table-box">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Foto</th>
                    <th>Produk</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($products) === 0): ?>
                    <tr><td colspan="7">Belum ada produk.</td></tr>
                <?php else: ?>
                    <?php foreach ($products as $i => $item): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td>
                                <?php if (!empty($item['image']) && is_file(__DIR__ . '/../assets/uploads/' . $item['image'])): ?>
                                    <img class="thumb" src="../assets/uploads/<?= htmlspecialchars($item['image'], ENT_QUOTES, 'UTF-8') ?>" alt="">
                                <?php else: ?>-<?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($item['category_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>Rp <?= number_format((float) $item['price'], 0, ',', '.') ?></td>
                            <td><?= (int) $item['stock'] ?></td>
                            <td>
                                <a href="edit.php?id=<?= (int) $item['id'] ?>">Edit</a> |
                                <a href="hapus.php?id=<?= (int) $item['id'] ?>" onclick="return confirm('Hapus produk ini?')">Hapus</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>
</body>
</html>