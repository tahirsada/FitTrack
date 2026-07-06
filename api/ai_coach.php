<?php
/**
 * api/ai_coach.php — AI Fitness Coach API (provider-agnostic)
 * POST {prompt}
 *
 * Supports Anthropic Claude and OpenAI. The provider is chosen by config.php
 * (AI_PROVIDER + whichever key is set). Falls back to "manual mode" with no key.
 * Both providers are called over raw cURL to keep the app dependency-free
 * (no Composer / build step), matching the rest of the codebase.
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

$provider = ai_provider();
if ($provider === null) {
    json_response([
        'success'  => true,
        'mode'     => 'manual',
        'response' => null,
        'message'  => 'No AI API key configured. Use manual plan mode below.',
    ]);
}

// ── Build a system prompt with the user's real data ───────────────────────────
$systemPrompt = build_coach_system_prompt($db);

// ── Dispatch to the active provider ───────────────────────────────────────────
[$ok, $reply, $tokens, $error] = $provider === 'anthropic'
    ? call_anthropic($systemPrompt, $prompt)
    : call_openai($systemPrompt, $prompt);

if (!$ok) {
    json_response(['success' => false, 'error' => $error], 502);
}

json_response([
    'success'  => true,
    'mode'     => 'ai',
    'provider' => $provider,
    'response' => $reply,
    'tokens'   => $tokens,
    'model'    => ai_model_label(),
]);

// ─────────────────────────────────────────────────────────────────────────────
// Helpers
// ─────────────────────────────────────────────────────────────────────────────

function build_coach_system_prompt(PDO $db): string {
    $profile = get_profile();
    $today   = today();

    $stmt = $db->prepare('SELECT date, weight_kg FROM weight_logs ORDER BY date DESC LIMIT 5');
    $stmt->execute();
    $recentWeight = $stmt->fetchAll();

    $stmt = $db->prepare('SELECT exercise_name, muscle_group, sets, reps, weight_kg FROM workouts WHERE date >= ? ORDER BY date DESC LIMIT 10');
    $stmt->execute([date('Y-m-d', strtotime('-7 days'))]);
    $recentWorkouts = $stmt->fetchAll();

    $stmt = $db->prepare('SELECT food_name, calories, protein_g FROM meal_logs WHERE date = ?');
    $stmt->execute([$today]);
    $todayMeals = $stmt->fetchAll();

    $parts = [];
    $parts[] = "User Profile: {$profile['name']}, {$profile['age']} years old, {$profile['gender']}, {$profile['height_cm']}cm, {$profile['weight_kg']}kg";
    $parts[] = "Goal: {$profile['goal']}, Activity: {$profile['activity_level']}";
    $parts[] = "Calorie Target: {$profile['calorie_target']} kcal/day, Protein Target: {$profile['protein_target_g']}g/day";
    $parts[] = "Macro Targets: {$profile['carb_target_g']}g carbs, {$profile['fat_target_g']}g fat";
    $parts[] = "BMR: {$profile['bmr']}, TDEE: {$profile['tdee']}";

    if ($recentWeight) {
        $w = implode(', ', array_map(fn($r) => "{$r['date']}: {$r['weight_kg']}kg", $recentWeight));
        $parts[] = "Recent weight: $w";
    }
    if ($recentWorkouts) {
        $ex = implode(', ', array_map(fn($r) => "{$r['exercise_name']} ({$r['muscle_group']})", $recentWorkouts));
        $parts[] = "Recent exercises: $ex";
    }
    if ($todayMeals) {
        $m = implode(', ', array_map(fn($r) => "{$r['food_name']} ({$r['calories']}kcal)", $todayMeals));
        $parts[] = "Today's meals: $m";
    }

    return "You are an expert fitness coach, nutritionist, and personal trainer. "
        . "You have the following context about the user:\n"
        . implode("\n", $parts) . "\n\n"
        . "Provide specific, actionable, evidence-based advice. "
        . "For workout plans, include sets/reps/rest periods. "
        . "For diet plans, include specific meals, portions, and macros. "
        . "Be motivating but realistic. Format your response clearly with sections.";
}

/**
 * @return array{0:bool,1:?string,2:int,3:?string} [ok, reply, tokens, error]
 */
function call_anthropic(string $system, string $prompt): array {
    $payload = json_encode([
        'model'      => ANTHROPIC_MODEL,
        'max_tokens' => AI_MAX_TOKENS,
        'system'     => $system,
        'messages'   => [
            ['role' => 'user', 'content' => $prompt],
        ],
    ]);

    [$body, $code, $err] = http_post_json('https://api.anthropic.com/v1/messages', $payload, [
        'content-type: application/json',
        'x-api-key: ' . ANTHROPIC_API_KEY,
        'anthropic-version: 2023-06-01',
    ]);

    if ($body === false || $code !== 200) {
        $j = json_decode($body, true);
        return [false, null, 0, $j['error']['message'] ?? ($err ?: 'Anthropic API call failed. Check your API key.')];
    }

    $data = json_decode($body, true);
    // content is an array of blocks; collect every text block
    $reply = '';
    foreach ($data['content'] ?? [] as $block) {
        if (($block['type'] ?? '') === 'text') {
            $reply .= $block['text'];
        }
    }
    $tokens = (int)(($data['usage']['input_tokens'] ?? 0) + ($data['usage']['output_tokens'] ?? 0));
    return [true, trim($reply), $tokens, null];
}

/**
 * @return array{0:bool,1:?string,2:int,3:?string} [ok, reply, tokens, error]
 */
function call_openai(string $system, string $prompt): array {
    $payload = json_encode([
        'model'      => OPENAI_MODEL,
        'max_tokens' => AI_MAX_TOKENS,
        'messages'   => [
            ['role' => 'system', 'content' => $system],
            ['role' => 'user',   'content' => $prompt],
        ],
    ]);

    [$body, $code, $err] = http_post_json('https://api.openai.com/v1/chat/completions', $payload, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . OPENAI_API_KEY,
    ]);

    if ($body === false || $code !== 200) {
        $j = json_decode($body, true);
        return [false, null, 0, $j['error']['message'] ?? ($err ?: 'OpenAI API call failed. Check your API key.')];
    }

    $data   = json_decode($body, true);
    $reply  = $data['choices'][0]['message']['content'] ?? '';
    $tokens = (int)($data['usage']['total_tokens'] ?? 0);
    return [true, trim($reply), $tokens, null];
}

/**
 * Minimal cURL JSON POST helper.
 * @return array{0:string|false,1:int,2:string} [responseBody, httpCode, curlError]
 */
function http_post_json(string $url, string $payload, array $headers): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 60,
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);
    return [$body, $code, $err];
}
