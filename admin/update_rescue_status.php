<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/auth.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

csrf_check();

$id = (int) ($_POST['id'] ?? 0);
$status = $_POST['status'] ?? '';
$note = trim($_POST['status_note'] ?? '');
$redirectQs = $_POST['redirect_qs'] ?? '';

if ($id > 0 && in_array($status, ['waiting', 'rescued'], true)) {
    $stmt = $pdo->prepare('UPDATE rescue_requests SET status = ?, status_note = ? WHERE id = ?');
    $stmt->execute([$status, $note ?: null, $id]);
}

redirect('index.php' . ($redirectQs ? '?' . $redirectQs : '') . '#rescue');
