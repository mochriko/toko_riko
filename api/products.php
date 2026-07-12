<?php
require 'config.php';
header('Content-Type: application/json');
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';
// list products
if ($action === 'list') {
    $stmt = $pdo->query('SELECT * FROM products ORDER BY id DESC');
    $rows = $stmt->fetchAll();
    echo json_encode(['products'=>$rows]);
    exit;
}
// ensure upload dir exists
$uploadDir = __DIR__ . '/../uploads';
if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);
// admin-only actions: create, update, delete
$user = $_SESSION['user'] ?? null;
if (!$user || $user['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error'=>'admin only']);
    exit;
}
if ($action === 'create') {
    $name = $_POST['name'] ?? '';
    $price = $_POST['price'] ?? 0;
    $stock = $_POST['stock'] ?? 0;
    $desc = $_POST['description'] ?? '';
    $image = '';
    if (!empty($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $tmp = $_FILES['image']['tmp_name'];
        $orig = basename($_FILES['image']['name']);
        $ext = pathinfo($orig, PATHINFO_EXTENSION);
        $filename = time() . '_' . bin2hex(random_bytes(6)) . ($ext ? '.' . $ext : '');
        if (move_uploaded_file($tmp, $uploadDir . '/' . $filename)) {
            $image = $filename;
        }
    }
    $stmt = $pdo->prepare('INSERT INTO products (name,description,price,stock,image) VALUES (?,?,?,?,?)');
    $stmt->execute([$name,$desc,$price,$stock,$image]);
    echo json_encode(['success'=>true,'id'=>$pdo->lastInsertId()]);
    exit;
}
if ($action === 'update') {
    $id = $_POST['id'] ?? 0;
    $name = $_POST['name'] ?? '';
    $price = $_POST['price'] ?? 0;
    $stock = $_POST['stock'] ?? 0;
    $desc = $_POST['description'] ?? '';
    // get current image
    $cur = $pdo->prepare('SELECT image FROM products WHERE id=?');
    $cur->execute([$id]);
    $row = $cur->fetch();
    $currentImage = $row['image'] ?? '';
    $image = $currentImage;
    // if new file uploaded, store and replace
    if (!empty($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $tmp = $_FILES['image']['tmp_name'];
        $orig = basename($_FILES['image']['name']);
        $ext = pathinfo($orig, PATHINFO_EXTENSION);
        $filename = time() . '_' . bin2hex(random_bytes(6)) . ($ext ? '.' . $ext : '');
        if (move_uploaded_file($tmp, $uploadDir . '/' . $filename)) {
            // remove old file
            if ($currentImage && file_exists($uploadDir . '/' . $currentImage)) @unlink($uploadDir . '/' . $currentImage);
            $image = $filename;
        }
    } else {
        // optionally keep existing image name from hidden field
        if (!empty($_POST['existing_image'])) $image = $_POST['existing_image'];
    }
    $stmt = $pdo->prepare('UPDATE products SET name=?,description=?,price=?,stock=?,image=? WHERE id=?');
    $stmt->execute([$name,$desc,$price,$stock,$image,$id]);
    echo json_encode(['success'=>true]);
    exit;
}
if ($action === 'delete') {
    $id = $_POST['id'] ?? 0;
    try {
        // prevent deleting products that are referenced in transaction_items
        $chk = $pdo->prepare('SELECT COUNT(*) as cnt FROM transaction_items WHERE product_id = ?');
        $chk->execute([$id]);
        $cnt = (int)$chk->fetchColumn();
        if ($cnt > 0) {
            echo json_encode(['error' => 'Produk tidak dapat dihapus karena sudah terkait dengan transaksi.']);
            exit;
        }
        // delete image file if exists
        $cur = $pdo->prepare('SELECT image FROM products WHERE id=?');
        $cur->execute([$id]);
        $row = $cur->fetch();
        if (!empty($row['image']) && file_exists($uploadDir . '/' . $row['image'])) @unlink($uploadDir . '/' . $row['image']);
        $stmt = $pdo->prepare('DELETE FROM products WHERE id=?');
        $stmt->execute([$id]);
        echo json_encode(['success'=>true]);
        exit;
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Terjadi kesalahan pada server saat menghapus produk.', 'detail' => $e->getMessage()]);
        exit;
    }
}
http_response_code(400);
echo json_encode(['error'=>'Invalid action']);
?>
