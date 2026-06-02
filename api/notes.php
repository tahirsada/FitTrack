<?php
/**
 * api/notes.php — Progress Notes CRUD API
 */
require_once __DIR__ . '/../db.php';
$db     = get_db();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $date = $_GET['date'] ?? null;
    if ($date) {
        $stmt = $db->prepare('SELECT * FROM progress_notes WHERE date = ? ORDER BY id DESC');
        $stmt->execute([$date]);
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
    $stmt->execute([$d['date'] ?? today(), $note]);
    json_response(['success' => true, 'id' => $db->lastInsertId()], 201);
}

if ($method === 'DELETE') {
    $d  = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($d['id'] ?? 0);
    if (!$id) json_response(['error' => 'ID required'], 422);
    $db->prepare('DELETE FROM progress_notes WHERE id = ?')->execute([$id]);
    json_response(['success' => true]);
}
