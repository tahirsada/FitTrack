<?php
/**
 * api/diet.php — Meal / Diet Log CRUD API
 */
require_once __DIR__ . '/../db.php';
$db     = get_db();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $stmt = $db->prepare('SELECT * FROM meal_logs WHERE id = ?');
        $stmt->execute([(int)$_GET['id']]);
        $row = $stmt->fetch();
        json_response($row ?: ['error' => 'Not found'], $row ? 200 : 404);
    }
    $date = valid_date($_GET['date'] ?? null);
    $stmt = $db->prepare('SELECT * FROM meal_logs WHERE date = ? ORDER BY meal_type, id ASC');
    $stmt->execute([$date]);
    $rows = $stmt->fetchAll();

    // Summary totals
    $totals = ['calories' => 0, 'protein_g' => 0, 'carbs_g' => 0, 'fat_g' => 0];
    foreach ($rows as $r) {
        foreach ($totals as $k => $_) $totals[$k] += (float)$r[$k];
    }

    // Group by meal type
    $grouped = [];
    foreach ($rows as $r) {
        $grouped[$r['meal_type']][] = $r;
    }

    json_response(['date' => $date, 'entries' => $rows, 'grouped' => $grouped, 'totals' => $totals]);
}

if ($method === 'POST') {
    $d = json_decode(file_get_contents('php://input'), true) ?? [];
    $name = trim($d['food_name'] ?? '');
    if (!$name) json_response(['error' => 'Food name required'], 422);

    $stmt = $db->prepare('
        INSERT INTO meal_logs (date, meal_type, food_name, quantity_g, calories, protein_g, carbs_g, fat_g, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        valid_date($d['date'] ?? null),
        $d['meal_type']  ?? 'snack',
        $name,
        (float)($d['quantity_g'] ?? 100),
        (float)($d['calories']   ?? 0),
        (float)($d['protein_g']  ?? 0),
        (float)($d['carbs_g']    ?? 0),
        (float)($d['fat_g']      ?? 0),
        trim($d['notes'] ?? ''),
    ]);
    json_response(['success' => true, 'id' => $db->lastInsertId()], 201);
}

if ($method === 'PUT') {
    $d  = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($d['id'] ?? 0);
    if (!$id) json_response(['error' => 'ID required'], 422);

    $stmt = $db->prepare('
        UPDATE meal_logs SET date=?, meal_type=?, food_name=?, quantity_g=?,
               calories=?, protein_g=?, carbs_g=?, fat_g=?, notes=?
        WHERE id=?
    ');
    $stmt->execute([
        valid_date($d['date'] ?? null),
        $d['meal_type']  ?? 'snack',
        trim($d['food_name'] ?? ''),
        (float)($d['quantity_g'] ?? 100),
        (float)($d['calories']   ?? 0),
        (float)($d['protein_g']  ?? 0),
        (float)($d['carbs_g']    ?? 0),
        (float)($d['fat_g']      ?? 0),
        trim($d['notes'] ?? ''),
        $id,
    ]);
    json_response(['success' => true]);
}

if ($method === 'DELETE') {
    $d  = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($d['id'] ?? 0);
    if (!$id) json_response(['error' => 'ID required'], 422);
    $db->prepare('DELETE FROM meal_logs WHERE id = ?')->execute([$id]);
    json_response(['success' => true]);
}
