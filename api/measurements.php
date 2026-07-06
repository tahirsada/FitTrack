<?php
/**
 * api/measurements.php — Body Measurements CRUD API
 * GET / POST / PUT / DELETE
 */
require_once __DIR__ . '/../db.php';
$db     = get_db();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $limit = (int)($_GET['limit'] ?? 30);
    $stmt  = $db->prepare('SELECT * FROM body_measurements ORDER BY date DESC LIMIT ?');
    $stmt->execute([$limit]);
    json_response($stmt->fetchAll());
}

if ($method === 'POST') {
    $d = json_decode(file_get_contents('php://input'), true) ?? [];
    $stmt = $db->prepare('
        INSERT INTO body_measurements (date, waist_cm, chest_cm, arms_cm, thighs_cm, hips_cm, shoulders_cm, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        valid_date($d['date'] ?? null),
        $d['waist_cm']     ? (float)$d['waist_cm']     : null,
        $d['chest_cm']     ? (float)$d['chest_cm']     : null,
        $d['arms_cm']      ? (float)$d['arms_cm']      : null,
        $d['thighs_cm']    ? (float)$d['thighs_cm']    : null,
        $d['hips_cm']      ? (float)$d['hips_cm']      : null,
        $d['shoulders_cm'] ? (float)$d['shoulders_cm'] : null,
        trim($d['notes']   ?? ''),
    ]);
    json_response(['success' => true, 'id' => $db->lastInsertId()], 201);
}

if ($method === 'PUT') {
    $d  = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($d['id'] ?? 0);
    if (!$id) json_response(['error' => 'ID required'], 422);
    $stmt = $db->prepare('
        UPDATE body_measurements SET date=?, waist_cm=?, chest_cm=?, arms_cm=?,
               thighs_cm=?, hips_cm=?, shoulders_cm=?, notes=? WHERE id=?
    ');
    $stmt->execute([
        valid_date($d['date'] ?? null),
        $d['waist_cm']     ? (float)$d['waist_cm']     : null,
        $d['chest_cm']     ? (float)$d['chest_cm']     : null,
        $d['arms_cm']      ? (float)$d['arms_cm']      : null,
        $d['thighs_cm']    ? (float)$d['thighs_cm']    : null,
        $d['hips_cm']      ? (float)$d['hips_cm']      : null,
        $d['shoulders_cm'] ? (float)$d['shoulders_cm'] : null,
        trim($d['notes']   ?? ''),
        $id,
    ]);
    json_response(['success' => true]);
}

if ($method === 'DELETE') {
    $d  = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($d['id'] ?? 0);
    if (!$id) json_response(['error' => 'ID required'], 422);
    $db->prepare('DELETE FROM body_measurements WHERE id = ?')->execute([$id]);
    json_response(['success' => true]);
}
