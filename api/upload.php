<?php
require 'config.php';
header('Content-Type: application/json');
if (!isset($_FILES['file']) || !isset($_POST['transaction_id'])) {
    echo json_encode(['error'=>'missing parameters']); exit;
}
$txid = (int)$_POST['transaction_id'];
// fetch transaction
$stmt = $pdo->prepare('SELECT * FROM transactions WHERE id=?');
$stmt->execute([$txid]);
$tx = $stmt->fetch();
if (!$tx) { echo json_encode(['error'=>'transaction not found']); exit; }
$uploaddir = __DIR__ . '/../uploads/';
if (!is_dir($uploaddir)) mkdir($uploaddir,0755,true);
$fname = basename($_FILES['file']['name']);
$target = $uploaddir . time() . '_' . preg_replace('/[^A-Za-z0-9._-]/','_',$fname);
if (!move_uploaded_file($_FILES['file']['tmp_name'],$target)) {
    echo json_encode(['error'=>'upload failed']); exit;
}
$publicname = basename($target);
$stmt = $pdo->prepare('UPDATE transactions SET payment_proof=?, status=? WHERE id=?');
$stmt->execute([$publicname,'uploaded',$txid]);
// return URL relative
echo json_encode(['success'=>true,'file'=>$publicname]);
?>
