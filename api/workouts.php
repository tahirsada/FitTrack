<?php
/**
 * api/workouts.php — Workout CRUD API
 * GET    ?date=YYYY-MM-DD            → list workouts for date
 * GET    ?id=N                       → get single workout
 * GET    (no params)                 → list recent workouts
 * POST   {exercise_name, ...}        → create workout
 * PUT    {id, ...}                   → update workout
 * DELETE {id}                        → delete workout
 */
require_once __DIR__ . '/../db.php';
$db     = get_db();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $stmt = $db->prepare('SELECT * FROM workouts WHERE id = ?');
        $stmt->execute([(int)$_GET['id']]);
        $row = $stmt->fetch();
        json_response($row ?: ['error' => 'Not found'], $row ? 200 : 404);
    }
    if (isset($_GET['date'])) {
        $stmt = $db->prepare('SELECT * FROM workouts WHERE date = ? ORDER BY id ASC');
        $stmt->execute([valid_date($_GET['date'])]);
        json_response($stmt->fetchAll());
    }
    // Default: last 50 workouts
    $limit = (int)($_GET['limit'] ?? 50);
    $stmt  = $db->prepare('SELECT * FROM workouts ORDER BY date DESC, id DESC LIMIT ?');
    $stmt->execute([$limit]);
    json_response($stmt->fetchAll());
}

if ($method === 'POST') {
    $d = json_decode(file_get_contents('php://input'), true) ?? [];
    $name     = trim($d['exercise_name'] ?? '');
    $group    = trim($d['muscle_group']  ?? 'default');
    $date     = valid_date($d['date'] ?? null);
    $sets     = (int)($d['sets']         ?? 1);
    $reps     = (int)($d['reps']         ?? 0);
    $weightKg = (float)($d['weight_kg']  ?? 0);
    $durMin   = (int)($d['duration_min'] ?? 0);
    $notes    = trim($d['notes']         ?? '');

    if (!$name) json_response(['error' => 'Exercise name required'], 422);

    // Fetch user weight for calorie estimation
    $profile  = get_profile();
    $userWeight = $profile['weight_kg'] ?? 75;
    $burned   = estimate_calories_burned($group, $userWeight, $durMin);

    $stmt = $db->prepare('
        INSERT INTO workouts (date, exercise_name, muscle_group, sets, reps, weight_kg, duration_min, calories_burned, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([$date, $name, $group, $sets, $reps, $weightKg, $durMin, $burned, $notes]);
    $id = $db->lastInsertId();

    json_response(['success' => true, 'id' => $id, 'calories_burned' => $burned], 201);
}

if ($method === 'PUT') {
    $d  = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($d['id'] ?? 0);
    if (!$id) json_response(['error' => 'ID required'], 422);

    $profile    = get_profile();
    $userWeight = $profile['weight_kg'] ?? 75;
    $group      = trim($d['muscle_group'] ?? 'default');
    $durMin     = (int)($d['duration_min'] ?? 0);
    $burned     = estimate_calories_burned($group, $userWeight, $durMin);

    $stmt = $db->prepare('
        UPDATE workouts SET date=?, exercise_name=?, muscle_group=?, sets=?, reps=?,
               weight_kg=?, duration_min=?, calories_burned=?, notes=?
        WHERE id=?
    ');
    $stmt->execute([
        valid_date($d['date'] ?? null),
        trim($d['exercise_name'] ?? ''),
        $group,
        (int)($d['sets']    ?? 1),
        (int)($d['reps']    ?? 0),
        (float)($d['weight_kg'] ?? 0),
        $durMin,
        $burned,
        trim($d['notes']    ?? ''),
        $id,
    ]);
    json_response(['success' => true, 'calories_burned' => $burned]);
}

if ($method === 'DELETE') {
    $d  = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($d['id'] ?? 0);
    if (!$id) json_response(['error' => 'ID required'], 422);
    $db->prepare('DELETE FROM workouts WHERE id = ?')->execute([$id]);
    json_response(['success' => true]);
}
