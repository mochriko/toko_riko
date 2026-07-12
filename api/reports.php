<?php
require 'config.php';
header('Content-Type: application/json');
$user = $_SESSION['user'] ?? null;
if (!$user || $user['role'] !== 'admin') { http_response_code(403); echo json_encode(['error'=>'admin only']); exit; }
// total sales
$stmt = $pdo->query("SELECT COUNT(*) as orders, SUM(total) as total_sales FROM transactions WHERE status='approved'");
$summary = $stmt->fetch();
// top selling
$stmt = $pdo->query('SELECT id,name,price,stock,sold FROM products ORDER BY sold DESC LIMIT 10');
$top = $stmt->fetchAll();
// sales by day (last 30)
$stmt = $pdo->query("SELECT DATE(created_at) as day, COUNT(*) as orders, SUM(total) as sales FROM transactions WHERE status='approved' GROUP BY DATE(created_at) ORDER BY day DESC LIMIT 30");
$byday = $stmt->fetchAll();
echo json_encode(['summary'=>$summary,'top'=>$top,'byday'=>$byday]);
?>
