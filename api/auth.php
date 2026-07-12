<?php
require 'config.php';
header('Content-Type: application/json');
$action = $_POST['action'] ?? $_GET['action'] ?? '';
if ($action === 'register') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    if (!$username || !$password) {
        echo json_encode(['success'=>false,'msg'=>'Username dan password wajib diisi']);
        exit;
    }
    $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        echo json_encode(['success'=>false,'msg'=>'Username sudah terpakai']);
        exit;
    }
    $stmt = $pdo->prepare('INSERT INTO users (username,password,role) VALUES (?,?,?)');
    $stmt->execute([$username, md5($password), 'customer']);
    $_SESSION['user'] = ['id'=>$pdo->lastInsertId(),'username'=>$username,'role'=>'customer'];
    echo json_encode(['success'=>true,'user'=>$_SESSION['user']]);
    exit;
}
if ($action === 'login') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    if (!$username || !$password) {
        echo json_encode(['success'=>false,'msg'=>'Missing credentials']);
        exit;
    }
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $u = $stmt->fetch();
    if ($u && $u['password'] === md5($password)) {
        $_SESSION['user'] = ['id'=>$u['id'],'username'=>$u['username'],'role'=>$u['role']];
        echo json_encode(['success'=>true,'user'=>$_SESSION['user']]);
    } else {
        echo json_encode(['success'=>false,'msg'=>'Invalid credentials']);
    }
    exit;
}
if ($action === 'logout') {
    session_destroy();
    echo json_encode(['success'=>true]);
    exit;
}
// current user
if ($action === 'me') {
    echo json_encode(['user'=>$_SESSION['user'] ?? null]);
    exit;
}
http_response_code(400);
echo json_encode(['error'=>'Invalid action']);
?>
