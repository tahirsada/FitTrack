<?php
/**
 * api/ai_coach.php — AI Fitness Coach API
 * POST {prompt, context?}
 * Calls OpenAI if key is set; returns a fallback message otherwise.
 */
require_once __DIR__ . '/../db.php';
$db = get_db();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'POST required'], 405);
}

$d      = json_decode(file_get_contents('php://input'), true) ?? [];
$prompt = trim($d['prompt'] ?? '');

if (!$prompt) {
    json_response(['error' => 'Prompt required'], 422);
}

// Check API key
$apiKey = OPENAI_API_KEY;
if (empty($apiKey)) {
    json_response([
        'success'    => true,
        'mode'       => 'manual',
        'response'   => null,
        'message'    => 'No OpenAI API key configured. Use manual plan mode below.',
    ]);
}

// ── Build System Prompt with User Context ─────────────────────────────────────
$profile = get_profile();
$today   = date('Y-m-d');

// Recent weight (last 5)
$stmt = $db->prepare('SELECT date, weight_kg FROM weight_logs ORDER BY date DESC LIMIT 5');
$stmt->execute();
$recentWeight = $stmt->fetchAll();

// Recent workouts (last 7 days)
$stmt = $db->prepare('SELECT exercise_name, muscle_group, sets, reps, weight_kg FROM workouts WHERE date >= ? ORDER BY date DESC LIMIT 10');
$stmt->execute([date('Y-m-d', strtotime('-7 days'))]);
$recentWorkouts = $stmt->fetchAll();

// Today's meals
$stmt = $db->prepare('SELECT food_name, calories, protein_g FROM meal_logs WHERE date = ?');
$stmt->execute([$today]);
$todayMeals = $stmt->fetchAll();

$contextParts = [];
$contextParts[] = "User Profile: {$profile['name']}, {$profile['age']} years old, {$profile['gender']}, {$profile['height_cm']}cm, {$profile['weight_kg']}kg";
$contextParts[] = "Goal: {$profile['goal']}, Activity: {$profile['activity_level']}";
$contextParts[] = "Calorie Target: {$profile['calorie_target']} kcal/day, Protein Target: {$profile['protein_target_g']}g/day";
$contextParts[] = "BMR: {$profile['bmr']}, TDEE: {$profile['tdee']}";

if ($recentWeight) {
    $wStr = implode(', ', array_map(fn($r) => "{$r['date']}: {$r['weight_kg']}kg", $recentWeight));
    $contextParts[] = "Recent weight: $wStr";
}
if ($recentWorkouts) {
    $exercises = implode(', ', array_map(fn($r) => "{$r['exercise_name']} ({$r['muscle_group']})", $recentWorkouts));
    $contextParts[] = "Recent exercises: $exercises";
}
if ($todayMeals) {
    $meals = implode(', ', array_map(fn($r) => "{$r['food_name']} ({$r['calories']}kcal)", $todayMeals));
    $contextParts[] = "Today's meals: $meals";
}

$systemPrompt = "You are an expert fitness coach, nutritionist, and personal trainer. "
    . "You have the following context about the user:\n"
    . implode("\n", $contextParts) . "\n\n"
    . "Provide specific, actionable, evidence-based advice. "
    . "For workout plans, include sets/reps/rest periods. "
    . "For diet plans, include specific meals, portions, and macros. "
    . "Be motivating but realistic. Format your response clearly with sections.";

// ── OpenAI API Call ───────────────────────────────────────────────────────────
$payload = json_encode([
    'model'      => OPENAI_MODEL,
    'max_tokens' => OPENAI_MAX_TOKENS,
    'messages'   => [
        ['role' => 'system', 'content' => $systemPrompt],
        ['role' => 'user',   'content' => $prompt],
    ],
]);

$ch = curl_init('https://api.openai.com/v1/chat/completions');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiKey,
    ],
    CURLOPT_TIMEOUT        => 30,
]);

$result = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($result === false || $httpCode !== 200) {
    $errBody = json_decode($result, true);
    json_response([
        'success' => false,
        'error'   => $errBody['error']['message'] ?? 'OpenAI API call failed. Check your API key.',
    ], 500);
}

$data    = json_decode($result, true);
$reply   = $data['choices'][0]['message']['content'] ?? '';
$tokens  = $data['usage']['total_tokens'] ?? 0;

json_response([
    'success'  => true,
    'mode'     => 'ai',
    'response' => $reply,
    'tokens'   => $tokens,
    'model'    => OPENAI_MODEL,
]);
