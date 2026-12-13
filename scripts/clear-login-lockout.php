<?php
declare(strict_types=1);

/**
 * Clear the per-IP sign-in failure counter.
 *
 * Usage: php scripts/clear-login-lockout.php
 *
 * This is an operator escape hatch for a locked-out admin account. The
 * application itself never calls it.
 */

use Aatl\Database;

require dirname(__DIR__) . '/app/bootstrap.php';

$pdo = Database::pdo();
$removed = $pdo->exec('DELETE FROM login_failures');
$otpRemoved = $pdo->exec('DELETE FROM admin_otp');
fwrite(STDOUT, 'Cleared sign-in failures: ' . (int) $removed . PHP_EOL);
fwrite(STDOUT, 'Cleared OTP codes: ' . (int) $otpRemoved . PHP_EOL);
