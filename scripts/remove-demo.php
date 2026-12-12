<?php
declare(strict_types=1);

/**
 * Delete every demo staff member created by scripts/seed-demo.php.
 *
 * Only rows whose name starts with "Demo " are removed. Their uploaded photos
 * are deleted from the data directory as well.
 *
 * Usage: php scripts/remove-demo.php
 */

use Aatl\Config;
use Aatl\Database;
use Aatl\PhotoService;

require dirname(__DIR__) . '/app/bootstrap.php';

$pdo = Database::pdo();
$stmt = $pdo->query("SELECT id, name, photo FROM staff WHERE name LIKE 'Demo %'");
$rows = $stmt->fetchAll();

if ($rows === []) {
    fwrite(STDOUT, 'No demo staff found.' . PHP_EOL);
    exit(0);
}

$delete = $pdo->prepare('DELETE FROM staff WHERE id = ?');
foreach ($rows as $row) {
    $delete->execute([(int) $row['id']]);
    PhotoService::delete($row['photo'] ?? null);
    fwrite(STDOUT, 'Removed: ' . $row['name'] . PHP_EOL);
}

fwrite(STDOUT, PHP_EOL . count($rows) . ' demo staff member(s) removed.' . PHP_EOL);
