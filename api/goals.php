<?php
/**
 * api/goals.php — Goals CRUD API
 */
require_once __DIR__ . '/../db.php';
$db     = get_db();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $status = $_GET['status'] ?? null;
    if ($status) {
        $stmt = $db->prepare('SELECT * FROM goals WHERE status = ? ORDER BY created_at DESC');
        $stmt->execute([$status]);
    } else {
        $stmt = $db->query('SELECT * FROM goals ORDER BY status ASC, created_at DESC');
    }
    json_response($stmt->fetchAll());
}

if ($method === 'POST') {
    $d     = json_decode(file_get_contents('php://input'), true) ?? [];
    $title = trim($d['title'] ?? '');
    if (!$title) json_response(['error' => 'Title required'], 422);

    $stmt = $db->prepare('
        INSERT INTO goals (title, type, target_value, current_value, unit, deadline, status, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        $title,
        $d['type']          ?? 'custom',
        (float)($d['target_value']  ?? 0),
        (float)($d['current_value'] ?? 0),
        trim($d['unit']     ?? ''),
        $d['deadline']      ?: null,
        $d['status']        ?? 'active',
        trim($d['notes']    ?? ''),
    ]);
    json_response(['success' => true, 'id' => $db->lastInsertId()], 201);
}

if ($method === 'PUT') {
    $d  = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($d['id'] ?? 0);
    if (!$id) json_response(['error' => 'ID required'], 422);

    $stmt = $db->prepare('
        UPDATE goals SET title=?, type=?, target_value=?, current_value=?,
               unit=?, deadline=?, status=?, notes=? WHERE id=?
    ');
    $stmt->execute([
        trim($d['title']    ?? ''),
        $d['type']          ?? 'custom',
        (float)($d['target_value']  ?? 0),
        (float)($d['current_value'] ?? 0),
        trim($d['unit']     ?? ''),
        $d['deadline']      ?: null,
        $d['status']        ?? 'active',
        trim($d['notes']    ?? ''),
        $id,
    ]);
    json_response(['success' => true]);
}

if ($method === 'DELETE') {
    $d  = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($d['id'] ?? 0);
    if (!$id) json_response(['error' => 'ID required'], 422);
    $db->prepare('DELETE FROM goals WHERE id = ?')->execute([$id]);
    json_response(['success' => true]);
}
