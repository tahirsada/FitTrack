<?php
/**
 * api/export.php — Full Data Backup (download)
 * GET → streams a single JSON file containing every table, suitable for
 * re-importing via api/import.php. This is a portable alternative to copying
 * the SQLite file directly.
 */
require_once __DIR__ . '/../db.php';
$db = get_db();

// Tables included in a backup (order matters for a clean restore).
const EXPORT_TABLES = [
    'profile', 'workouts', 'meal_logs', 'weight_logs', 'body_measurements',
    'water_logs', 'supplements', 'goals', 'progress_notes', 'saved_plans',
];

$data = [];
foreach (EXPORT_TABLES as $table) {
    $data[$table] = $db->query("SELECT * FROM $table")->fetchAll();
}

$payload = [
    'app'            => APP_NAME,
    'app_version'    => APP_VERSION,
    'schema_version' => 2,
    'exported_at'    => date('c'),
    'tables'         => $data,
];

$filename = 'fittrack-backup-' . date('Y-m-d') . '.json';
header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit;
