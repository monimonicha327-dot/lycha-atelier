<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

if (($_SESSION['role'] ?? '') === 'admin') {
    header('Location: dashboard.php');
    exit;
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT) ?: 0;
    $qty       = filter_input(INPUT_POST, 'qty', FILTER_VALIDATE_INT) ?: 1;

    if ($productId > 0 && $qty > 0) {
        $stmt = $pdo->prepare('SELECT id, name, stock FROM products WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $productId]);
        $prod = $stmt->fetch();

        if ($prod && (int) $prod['stock'] > 0) {
            $qtySaatIni = (int) ($_SESSION['cart'][$productId] ?? 0);
            $qtyBaru    = min($qtySaatIni + $qty, (int) $prod['stock']);
            $_SESSION['cart'][$productId] = $qtyBaru;
            $success = 'Produk "' . $prod['name'] . '" masuk ke keranjang.';
        } else {
            $error = 'Produk tidak ditemukan atau stok habis.';
        }
    }
}

if (isset($_GET['hapus'])) {
    $delId = filter_input(INPUT_GET, 'hapus', FILTER_VALIDATE_INT) ?: 0;
    unset($_SESSION['cart'][$delId]);
    header('Location: keranjang.php');
    exit;
}

if (isset($_GET['kosongkan'])) {
    $_SESSION['cart'] = [];
    header('Location: keranjang.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    if (empty($_SESSION['cart'])) {
        $error = 'Keranjang masih kosong.';
    } else {
        try {
            $pdo->beginTransaction();

            $cekStok = $pdo->prepare('SELECT id, name, stock FROM products WHERE id = :id FOR UPDATE');
            $updStok = $pdo->prepare(
                'UPDATE products
                 SET stock = stock - :qty_kurang
                 WHERE id = :id AND stock >= :qty_cek'
            );

            foreach ($_SESSION['cart'] as $pid => $qty) {
                $pid = (int) $pid;
                $qty = (int) $qty;
                if ($qty <= 0) {
                    continue;
                }

                $cekStok->execute(['id' => $pid]);
                $row = $cekStok->fetch();

                if (!$row || (int) $row['stock'] < $qty) {
                    throw new RuntimeException('Stok produk "' . ($row['name'] ?? 'tidak diketahui') . '" tidak mencukupi.');
                }

                $updStok->execute([
                    'qty_kurang' => $qty,
                    'id'         => $pid,
                    'qty_cek'    => $qty,
                ]);
            }

            $pdo->commit();
            $_SESSION['cart'] = [];
            $success = 'Pesanan berhasil! Stok produk sudah diperbarui.';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e->getMessage();
        }
    }
}

$cartItems = [];
$totalBayar = 0.0;

if (!empty($_SESSION['cart'])) {
    $ids = array_map('intval', array_keys($_SESSION['cart']));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT id, name, price, stock, image FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $rows = $stmt->fetchAll();

    foreach ($rows as $row) {
        $pid = (int) $row['id'];
        $qty = (int) ($_SESSION['cart'][$pid] ?? 0);
        if ($qty <= 0) {
            continue;
        }
        $subtotal = (float) $row['price'] * $qty;
        $totalBayar += $subtotal;
        $cartItems[] = [
            'id'       => $pid,
            'name'     => $row['name'],
            'price'    => (float) $row['price'],
            'stock'    => (int) $row['stock'],
            'qty'      => $qty,
            'subtotal' => $subtotal,
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja — Lycha.Atelier</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<header class="topbar">
    <div class="wrap flex">
        <h1>Lycha.Atelier</h1>
        <nav>
            <a href="../index.php">Katalog</a>
            <a href="../auth/logout.php">Logout (<?= htmlspecialchars((string) ($_SESSION['username'] ?? ''), ENT_QUOTES, 'UTF-8') ?>)</a>
        </nav>
    </div>
</header>

<main class="wrap">
    <?php if ($error !== ''): ?><p class="alert err"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <?php if ($success !== ''): ?><p class="alert ok"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

    <?php if (empty($cartItems)): ?>
        <div class="empty">
            <p>Keranjang belanja kamu masih kosong.</p>
            <p style="margin-top: 0.75rem;"><a href="../index.php" class="btn-light">Lihat Katalog</a></p>
        </div>
    <?php else: ?>
        <div class="table-box">
            <table>
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Harga</th>
                        <th>Jumlah</th>
                        <th>Subtotal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cartItems as $item): ?>
                        <tr>
                            <td><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>Rp <?= number_format($item['price'], 0, ',', '.') ?></td>
                            <td><?= $item['qty'] ?></td>
                            <td>Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></td>
                            <td>
                                <a href="keranjang.php?hapus=<?= $item['id'] ?>" onclick="return confirm('Hapus item ini?')">Hapus</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="box" style="margin-top: 1.5rem; max-width: 100%; align-items: flex-end;">
            <p style="font-size: 1.15rem; font-weight: 700; color: var(--ink);">
                Total Bayar: Rp <?= number_format($totalBayar, 0, ',', '.') ?>
            </p>
            <div style="display: flex; gap: 0.75rem; flex-wrap: wrap; margin-top: 0.5rem;">
                <a href="keranjang.php?kosongkan=1" class="btn-light" onclick="return confirm('Kosongkan keranjang?')">Kosongkan</a>
                <form method="post">
                    <button type="submit" name="checkout" value="1">Checkout Sekarang</button>
                </form>
            </div>
        </div>
    <?php endif; ?>
</main>
</body>
</html>