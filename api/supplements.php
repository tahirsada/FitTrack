<?php
/**
 * api/supplements.php — Supplements CRUD API
 * GET / POST / PUT / DELETE
 */
require_once __DIR__ . '/../db.php';
$db     = get_db();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $date = valid_date($_GET['date'] ?? null);
    $stmt = $db->prepare('SELECT * FROM supplements WHERE date = ? ORDER BY id ASC');
    $stmt->execute([$date]);
    json_response($stmt->fetchAll());
}

if ($method === 'POST') {
    $d    = json_decode(file_get_contents('php://input'), true) ?? [];
    $name = trim($d['name'] ?? '');
    if (!$name) json_response(['error' => 'Supplement name required'], 422);
    $stmt = $db->prepare('INSERT INTO supplements (date, name, taken, notes) VALUES (?, ?, ?, ?)');
    $stmt->execute([
        valid_date($d['date'] ?? null),
        $name,
        (int)($d['taken'] ?? 1),
        trim($d['notes'] ?? ''),
    ]);
    json_response(['success' => true, 'id' => $db->lastInsertId()], 201);
}

if ($method === 'PUT') {
    $d    = json_decode(file_get_contents('php://input'), true) ?? [];
    $id   = (int)($d['id'] ?? 0);
    if (!$id) json_response(['error' => 'ID required'], 422);
    $name = trim($d['name'] ?? '');
    if (!$name) json_response(['error' => 'Supplement name required'], 422);
    $stmt = $db->prepare('UPDATE supplements SET date=?, name=?, taken=?, notes=? WHERE id=?');
    $stmt->execute([
        valid_date($d['date'] ?? null),
        $name,
        (int)($d['taken'] ?? 1),
        trim($d['notes'] ?? ''),
        $id,
    ]);
    json_response(['success' => true]);
}

if ($method === 'DELETE') {
    $d  = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($d['id'] ?? 0);
    if (!$id) json_response(['error' => 'ID required'], 422);
    $db->prepare('DELETE FROM supplements WHERE id = ?')->execute([$id]);
    json_response(['success' => true]);
}
