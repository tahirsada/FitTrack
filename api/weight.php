<?php
/**
 * api/weight.php — Weight Log CRUD API
 */
require_once __DIR__ . '/../db.php';
$db     = get_db();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $limit = (int)($_GET['limit'] ?? 60);
    $stmt  = $db->prepare('SELECT * FROM weight_logs ORDER BY date DESC, id DESC LIMIT ?');
    $stmt->execute([$limit]);
    $rows = $stmt->fetchAll();

    // Stats
    $first = end($rows);
    $last  = reset($rows);
    $change = ($first && $last && $first !== $last)
        ? round((float)$last['weight_kg'] - (float)$first['weight_kg'], 1)
        : 0;

    json_response([
        'logs'    => $rows,
        'count'   => count($rows),
        'start'   => $first ? (float)$first['weight_kg']  : null,
        'current' => $last  ? (float)$last['weight_kg']   : null,
        'change'  => $change,
    ]);
}

if ($method === 'POST') {
    $d = json_decode(file_get_contents('php://input'), true) ?? [];
    $w = (float)($d['weight_kg'] ?? 0);
    if ($w <= 0) json_response(['error' => 'Valid weight required'], 422);

    $stmt = $db->prepare('INSERT INTO weight_logs (date, weight_kg, notes) VALUES (?, ?, ?)');
    $stmt->execute([$d['date'] ?? today(), $w, trim($d['notes'] ?? '')]);

    // Update profile weight
    $db->prepare('UPDATE profile SET weight_kg = ?, updated_at = datetime("now") WHERE id = 1')
       ->execute([$w]);

    json_response(['success' => true, 'id' => $db->lastInsertId()], 201);
}

if ($method === 'DELETE') {
    $d  = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($d['id'] ?? 0);
    if (!$id) json_response(['error' => 'ID required'], 422);
    $db->prepare('DELETE FROM weight_logs WHERE id = ?')->execute([$id]);
    json_response(['success' => true]);
}
