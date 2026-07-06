<?php
/**
 * api/profile.php — Profile GET / POST API
 */
require_once __DIR__ . '/../db.php';
$db     = get_db();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    json_response(get_profile());
}

if ($method === 'POST') {
    $d = json_decode(file_get_contents('php://input'), true) ?? [];

    $age    = (int)($d['age']       ?? 25);
    $gender = $d['gender']          ?? 'male';
    $height = (float)($d['height_cm'] ?? 175);
    $weight = (float)($d['weight_kg'] ?? 75);
    $level  = $d['activity_level']  ?? 'moderately';
    $goal   = $d['goal']            ?? 'maintenance';
    $name   = trim($d['name']       ?? 'User');
    $protein = (int)($d['protein_target_g'] ?? 0);
    // Macro targets: 0 means "auto-derive" (handled in get_profile()).
    $carb   = max(0, (int)($d['carb_target_g'] ?? 0));
    $fat    = max(0, (int)($d['fat_target_g']  ?? 0));

    // Auto-calculate calorie target
    $bmr    = calculate_bmr($weight, $height, $age, $gender);
    $tdee   = calculate_tdee($bmr, $level);
    $target = calculate_calorie_target($tdee, $goal);

    // Use manual protein override if provided, else auto
    if ($protein <= 0) {
        $protein = (int)round($weight * 2.0); // 2g per kg bodyweight
    }

    $stmt = $db->prepare('
        UPDATE profile SET name=?, age=?, gender=?, height_cm=?, weight_kg=?,
               activity_level=?, goal=?, calorie_target=?, protein_target_g=?,
               carb_target_g=?, fat_target_g=?,
               updated_at=datetime("now") WHERE id=1
    ');
    $stmt->execute([$name, $age, $gender, $height, $weight, $level, $goal, $target, $protein, $carb, $fat]);

    // Re-read so derived macro targets are returned even when stored as 0 (auto).
    $fresh = get_profile();
    json_response([
        'success'        => true,
        'bmr'            => (int)$bmr,
        'tdee'           => (int)$tdee,
        'calorie_target' => $target,
        'protein_target_g' => $fresh['protein_target_g'],
        'carb_target_g'  => $fresh['carb_target_g'],
        'fat_target_g'   => $fresh['fat_target_g'],
    ]);
}
