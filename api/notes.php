<?php
/**
 * api/notes.php — Progress Notes CRUD API
 * GET / POST / PUT / DELETE
 */
require_once __DIR__ . '/../db.php';
$db     = get_db();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Filter by date only when one is explicitly provided; else return recent.
    if (isset($_GET['date'])) {
        $stmt = $db->prepare('SELECT * FROM progress_notes WHERE date = ? ORDER BY id DESC');
        $stmt->execute([valid_date($_GET['date'])]);
    } else {
        $stmt = $db->query('SELECT * FROM progress_notes ORDER BY date DESC LIMIT 20');
    }
    json_response($stmt->fetchAll());
}

if ($method === 'POST') {
    $d    = json_decode(file_get_contents('php://input'), true) ?? [];
    $note = trim($d['note'] ?? '');
    if (!$note) json_response(['error' => 'Note required'], 422);
    $stmt = $db->prepare('INSERT INTO progress_notes (date, note) VALUES (?, ?)');
    $stmt->execute([valid_date($d['date'] ?? null), $note]);
    json_response(['success' => true, 'id' => $db->lastInsertId()], 201);
}

if ($method === 'PUT') {
    $d    = json_decode(file_get_contents('php://input'), true) ?? [];
    $id   = (int)($d['id'] ?? 0);
    if (!$id) json_response(['error' => 'ID required'], 422);
    $note = trim($d['note'] ?? '');
    if (!$note) json_response(['error' => 'Note required'], 422);
    $stmt = $db->prepare('UPDATE progress_notes SET note=? WHERE id=?');
    $stmt->execute([$note, $id]);
    json_response(['success' => true]);
}

if ($method === 'DELETE') {
    $d  = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($d['id'] ?? 0);
    if (!$id) json_response(['error' => 'ID required'], 422);
    $db->prepare('DELETE FROM progress_notes WHERE id = ?')->execute([$id]);
    json_response(['success' => true]);
}
