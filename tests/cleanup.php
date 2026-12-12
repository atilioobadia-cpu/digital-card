<?php
declare(strict_types=1);

/**
 * Test helper: remove rows created by the Playwright suite so repeated runs
 * start from the same state. Never shipped to production.
 */

use Aatl\Database;
use Aatl\PhotoService;

require dirname(__DIR__) . '/app/bootstrap.php';

$pdo = Database::pdo();
$rows = $pdo->query("SELECT id, photo FROM staff WHERE name LIKE 'Test %'")->fetchAll();
$delete = $pdo->prepare('DELETE FROM staff WHERE id = ?');

foreach ($rows as $row) {
    $delete->execute([(int) $row['id']]);
    PhotoService::delete($row['photo'] ?? null);
}

fwrite(STDOUT, 'Removed test rows: ' . count($rows) . PHP_EOL);
