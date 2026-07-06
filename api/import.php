<?php
/**
 * api/import.php — Restore Data from a Backup
 * POST {tables:{...}} (the JSON produced by api/export.php)
 *
 * Replaces all existing data with the contents of the backup, inside a single
 * transaction. Columns are matched against the live schema, so backups taken
 * from an older schema version restore cleanly (missing columns use defaults).
 */
require_once __DIR__ . '/../db.php';
$db = get_db();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'POST required'], 405);
}

$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body) || !isset($body['tables']) || !is_array($body['tables'])) {
    json_response(['error' => 'Invalid backup file — missing "tables".'], 422);
}

$allowed = [
    'profile', 'workouts', 'meal_logs', 'weight_logs', 'body_measurements',
    'water_logs', 'supplements', 'goals', 'progress_notes', 'saved_plans',
];

$counts = [];
try {
    $db->beginTransaction();

    foreach ($allowed as $table) {
        if (!isset($body['tables'][$table]) || !is_array($body['tables'][$table])) {
            continue; // table not present in this backup — leave it untouched
        }
        $rows = $body['tables'][$table];

        // Live columns for this table — restore only what the schema knows about.
        $validCols = array_column($db->query("PRAGMA table_info($table)")->fetchAll(), 'name');

        $db->exec("DELETE FROM $table");

        $inserted = 0;
        foreach ($rows as $row) {
            if (!is_array($row)) continue;
            $cols = array_values(array_intersect($validCols, array_keys($row)));
            if (!$cols) continue;
            $placeholders = implode(', ', array_fill(0, count($cols), '?'));
            $colList      = implode(', ', $cols);
            $stmt = $db->prepare("INSERT INTO $table ($colList) VALUES ($placeholders)");
            $stmt->execute(array_map(fn($c) => $row[$c], $cols));
            $inserted++;
        }
        $counts[$table] = $inserted;
    }

    // Ensure the singleton profile row always exists after a restore.
    $db->exec('INSERT OR IGNORE INTO profile (id) VALUES (1)');

    $db->commit();
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    json_response(['error' => 'Restore failed: ' . $e->getMessage()], 500);
}

json_response(['success' => true, 'restored' => $counts]);
