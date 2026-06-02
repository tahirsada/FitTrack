<?php
/**
 * api/saved_plans.php — Saved Plans CRUD API
 */
require_once __DIR__ . '/../db.php';
$db     = get_db();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $type = $_GET['type'] ?? null;
    if ($type) {
        $stmt = $db->prepare('SELECT * FROM saved_plans WHERE type = ? ORDER BY created_at DESC');
        $stmt->execute([$type]);
    } else {
        $stmt = $db->query('SELECT * FROM saved_plans ORDER BY created_at DESC');
    }
    json_response($stmt->fetchAll());
}

if ($method === 'POST') {
    $d = json_decode(file_get_contents('php://input'), true) ?? [];
    $title = trim($d['title'] ?? '');
    $content = trim($d['content'] ?? '');
    if (!$title || !$content) json_response(['error' => 'Title and content required'], 422);

    $stmt = $db->prepare('INSERT INTO saved_plans (title, type, content, source) VALUES (?, ?, ?, ?)');
    $stmt->execute([
        $title,
        $d['type']   ?? 'general',
        $content,
        $d['source'] ?? 'manual',
    ]);
    json_response(['success' => true, 'id' => $db->lastInsertId()], 201);
}

if ($method === 'DELETE') {
    $d  = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($d['id'] ?? 0);
    if (!$id) json_response(['error' => 'ID required'], 422);
    $db->prepare('DELETE FROM saved_plans WHERE id = ?')->execute([$id]);
    json_response(['success' => true]);
}
