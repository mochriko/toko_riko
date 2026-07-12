<?php
require 'config.php';
header('Content-Type: application/json');
action:
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
if ($action === 'add') {
    $pid = (int)($_POST['product_id'] ?? 0);
    $qty = max(1,(int)($_POST['quantity'] ?? 1));
    if (!$pid) { echo json_encode(['error'=>'missing product']); exit; }
    // fetch product
    $stmt = $pdo->prepare('SELECT id,price,stock FROM products WHERE id=?');
    $stmt->execute([$pid]);
    $p = $stmt->fetch();
    if (!$p) { echo json_encode(['error'=>'product not found']); exit; }
    if ($qty > $p['stock']) { echo json_encode(['error'=>'not enough stock']); exit; }
    if (!isset($_SESSION['cart'][$pid])) $_SESSION['cart'][$pid] = 0;
    $_SESSION['cart'][$pid] += $qty;
    echo json_encode(['success'=>true,'cart'=>$_SESSION['cart']]);
    exit;
}
if ($action === 'remove') {
    $pid = (int)($_POST['product_id'] ?? 0);
    if (isset($_SESSION['cart'][$pid])) unset($_SESSION['cart'][$pid]);
    echo json_encode(['success'=>true,'cart'=>$_SESSION['cart']]);
    exit;
}
if ($action === 'update') {
    $pid = (int)($_POST['product_id'] ?? 0);
    $qty = max(0,(int)($_POST['quantity'] ?? 0));
    if (!$pid) { echo json_encode(['error'=>'missing product']); exit; }
    $stmt = $pdo->prepare('SELECT id,stock FROM products WHERE id=?');
    $stmt->execute([$pid]);
    $p = $stmt->fetch();
    if (!$p) { echo json_encode(['error'=>'product not found']); exit; }
    if ($qty > $p['stock']) { echo json_encode(['error'=>'not enough stock']); exit; }
    if ($qty <= 0) {
        if (isset($_SESSION['cart'][$pid])) unset($_SESSION['cart'][$pid]);
    } else {
        $_SESSION['cart'][$pid] = $qty;
    }
    echo json_encode(['success'=>true,'cart'=>$_SESSION['cart']]);
    exit;
}
if ($action === 'list') {
    $cart = [];
    $total = 0;
    foreach ($_SESSION['cart'] as $pid=>$qty) {
        $stmt = $pdo->prepare('SELECT id,name,price FROM products WHERE id=?');
        $stmt->execute([$pid]);
        $p = $stmt->fetch();
        if ($p) {
            $p['quantity'] = $qty;
            $p['subtotal'] = $p['price'] * $qty;
            $total += $p['subtotal'];
            $cart[] = $p;
        }
    }
    echo json_encode(['cart'=>$cart,'total'=>$total]);
    exit;
}
if ($action === 'checkout') {
    $user = $_SESSION['user'] ?? null;
    if (!$user) { echo json_encode(['error'=>'login required']); exit; }
    // compute total
    $total = 0;
    foreach ($_SESSION['cart'] as $pid=>$qty) {
        $stmt = $pdo->prepare('SELECT id,price,stock FROM products WHERE id=?');
        $stmt->execute([$pid]);
        $p = $stmt->fetch();
        if (!$p) { echo json_encode(['error'=>'product missing']); exit; }
        if ($qty > $p['stock']) { echo json_encode(['error'=>'insufficient stock for product '.$pid]); exit; }
        $total += $p['price'] * $qty;
    }
    // create transaction
    $stmt = $pdo->prepare('INSERT INTO transactions (user_id,total) VALUES (?,?)');
    $stmt->execute([$user['id'],$total]);
    $txid = $pdo->lastInsertId();
    // create items and reduce stock
    foreach ($_SESSION['cart'] as $pid=>$qty) {
        $stmt = $pdo->prepare('SELECT price,stock FROM products WHERE id=?');
        $stmt->execute([$pid]);
        $p = $stmt->fetch();
        $price = $p['price'];
        $stmt = $pdo->prepare('INSERT INTO transaction_items (transaction_id,product_id,quantity,price) VALUES (?,?,?,?)');
        $stmt->execute([$txid,$pid,$qty,$price]);
        // reduce stock and increase sold
        $stmt = $pdo->prepare('UPDATE products SET stock = stock - ?, sold = sold + ? WHERE id=?');
        $stmt->execute([$qty,$qty,$pid]);
    }
    // clear cart
    $_SESSION['cart'] = [];
    echo json_encode(['success'=>true,'transaction_id'=>$txid]);
    exit;
}
http_response_code(400);
echo json_encode(['error'=>'Invalid action']);
?>
