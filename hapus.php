<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../index.php');
    exit;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT image FROM products WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch();

    if ($row) {
        $pdo->prepare('DELETE FROM products WHERE id = :id')->execute(['id' => $id]);
        if (!empty($row['image'])) {
            $file = __DIR__ . '/../assets/uploads/' . basename((string) $row['image']);
            if (is_file($file)) {
                unlink($file);
            }
        }
    }
}

header('Location: dashboard.php');
exit;