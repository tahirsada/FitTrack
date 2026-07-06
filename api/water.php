<?php
/**
 * api/water.php — Water Log CRUD API
 */
require_once __DIR__ . '/../db.php';
$db     = get_db();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $date = valid_date($_GET['date'] ?? null);
    $stmt = $db->prepare('SELECT SUM(amount_liters) as total FROM water_logs WHERE date = ?');
    $stmt->execute([$date]);
    $total = (float)$stmt->fetchColumn();
    $stmt = $db->prepare('SELECT * FROM water_logs WHERE date = ? ORDER BY id ASC');
    $stmt->execute([$date]);
    json_response(['date' => $date, 'total' => round($total, 2), 'entries' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $d = json_decode(file_get_contents('php://input'), true) ?? [];
    $amount = (float)($d['amount_liters'] ?? 0);
    if ($amount <= 0) json_response(['error' => 'Amount required'], 422);
    $stmt = $db->prepare('INSERT INTO water_logs (date, amount_liters) VALUES (?, ?)');
    $stmt->execute([valid_date($d['date'] ?? null), $amount]);
    json_response(['success' => true, 'id' => $db->lastInsertId()], 201);
}

if ($method === 'DELETE') {
    $d  = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($d['id'] ?? 0);
    if (!$id) json_response(['error' => 'ID required'], 422);
    $db->prepare('DELETE FROM water_logs WHERE id = ?')->execute([$id]);
    json_response(['success' => true]);
}
