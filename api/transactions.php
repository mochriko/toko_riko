<?php
require 'config.php';
header('Content-Type: application/json');
$user = $_SESSION['user'] ?? null;
if (!$user) { http_response_code(401); echo json_encode(['error'=>'login required']); exit; }
$action = $_REQUEST['action'] ?? 'list';
if ($action === 'list') {
    if ($user['role'] === 'admin') {
        $stmt = $pdo->query('SELECT t.*, u.username FROM transactions t JOIN users u ON t.user_id = u.id ORDER BY t.created_at DESC');
    } else {
        $stmt = $pdo->prepare('SELECT t.*, u.username FROM transactions t JOIN users u ON t.user_id = u.id WHERE t.user_id=? ORDER BY t.created_at DESC');
        $stmt->execute([$user['id']]);
    }
    $transactions = $stmt->fetchAll();
    foreach ($transactions as &$tx) {
        $stmt2 = $pdo->prepare('SELECT ti.*, p.name FROM transaction_items ti JOIN products p ON ti.product_id = p.id WHERE ti.transaction_id = ?');
        $stmt2->execute([$tx['id']]);
        $tx['items'] = $stmt2->fetchAll();
    }
    echo json_encode(['transactions'=>$transactions]);
    exit;
}
if ($action === 'details') {
    $txid = (int)($_REQUEST['id'] ?? 0);
    $stmt = $pdo->prepare('SELECT t.*, u.username FROM transactions t JOIN users u ON t.user_id = u.id WHERE t.id=?');
    $stmt->execute([$txid]);
    $tx = $stmt->fetch();
    if (!$tx) { http_response_code(404); echo json_encode(['error'=>'not found']); exit; }
    if ($user['role'] !== 'admin' && $tx['user_id'] !== $user['id']) { http_response_code(403); echo json_encode(['error'=>'forbidden']); exit; }
    $stmt2 = $pdo->prepare('SELECT ti.*, p.name FROM transaction_items ti JOIN products p ON ti.product_id = p.id WHERE ti.transaction_id = ?');
    $stmt2->execute([$txid]);
    $tx['items'] = $stmt2->fetchAll();
    echo json_encode(['transaction'=>$tx]);
    exit;
}
if ($action === 'approve') {
    if ($user['role'] !== 'admin') { http_response_code(403); echo json_encode(['error'=>'admin only']); exit; }
    $txid = (int)($_POST['id'] ?? 0);
    if (!$txid) { http_response_code(400); echo json_encode(['error'=>'missing id']); exit; }
    $stmt = $pdo->prepare('UPDATE transactions SET status = ? WHERE id = ?');
    $stmt->execute(['approved', $txid]);
    echo json_encode(['success'=>true]);
    exit;
}
if ($action === 'reject') {
    if ($user['role'] !== 'admin') { http_response_code(403); echo json_encode(['error'=>'admin only']); exit; }
    $txid = (int)($_POST['id'] ?? 0);
    if (!$txid) { http_response_code(400); echo json_encode(['error'=>'missing id']); exit; }
    $stmt = $pdo->prepare('UPDATE transactions SET status = ? WHERE id = ?');
    $stmt->execute(['rejected', $txid]);
    echo json_encode(['success'=>true]);
    exit;
}
http_response_code(400);
echo json_encode(['error'=>'Invalid action']);
?>