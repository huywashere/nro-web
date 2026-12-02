<?php
session_start();
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: private, no-store');

if (empty($_SESSION['id'])) { http_response_code(401); exit(json_encode(['error' => 'unauthorized'])); }
$orderId = (string)($_GET['order'] ?? '');
if (!preg_match('/\ANAP[A-F0-9]{24}\z/D', $orderId)) { http_response_code(400); exit(json_encode(['error' => 'invalid_order'])); }

$accountId = (int)$_SESSION['id'];
$stmt = $conn->prepare('SELECT d.status, d.amount, a.vnd FROM deposit_orders d JOIN account a ON a.id=d.account_id WHERE d.order_id=? AND d.account_id=? LIMIT 1');
$stmt->bind_param('si', $orderId, $accountId);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$order) { http_response_code(404); exit(json_encode(['error' => 'not_found'])); }

echo json_encode(['status' => $order['status'], 'amount' => (int)$order['amount'], 'balance' => (int)$order['vnd']], JSON_THROW_ON_ERROR);
