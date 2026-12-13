<?php
declare(strict_types=1);

namespace Aatl;

use PDO;

final class Auth
{
    private const SESSION_TIMEOUT = 28800; // 8 hours
    private const MAX_FAILURES = 5;
    private const WINDOW_MINUTES = 15;

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $sessionDir = (string) Config::get('SESSION_DIR', '');
        if ($sessionDir !== '' && !is_dir($sessionDir)) {
            @mkdir($sessionDir, 0775, true);
        }

        if ($sessionDir !== '' && is_dir($sessionDir) && is_writable($sessionDir)) {
            session_save_path($sessionDir);
        }

        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Strict');
        ini_set('session.gc_maxlifetime', (string) self::SESSION_TIMEOUT);

        session_name('AATLADMIN');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => Http::basePath() !== '' ? Http::basePath() . '/' : '/',
            'domain' => '',
            'secure' => Http::isHttps(),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);

        session_start();

        if (!isset($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }

        if (isset($_SESSION['admin_since']) && (time() - (int) $_SESSION['admin_since']) > self::SESSION_TIMEOUT) {
            self::destroy();
        }
    }

    public static function csrfToken(): string
    {
        self::start();
        return (string) $_SESSION['csrf'];
    }

    public static function requireCsrf(): void
    {
        self::start();
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['_csrf'] ?? '');
        if (!is_string($token) || $token === '' || !hash_equals((string) $_SESSION['csrf'], $token)) {
            Http::json([
                'error' => 'csrf_failed',
                'message' => 'Your session expired. Refresh the page and try again.',
            ], 403);
            exit;
        }
    }

    public static function isLoggedIn(): bool
    {
        self::start();
        if (($_SESSION['admin_logged_in'] ?? false) !== true) {
            return false;
        }
        $since = (int) ($_SESSION['admin_since'] ?? 0);
        if ($since === 0 || (time() - $since) > self::SESSION_TIMEOUT) {
            self::destroy();
            return false;
        }
        return true;
    }

    public static function requireLogin(): void
    {
        if (!self::isLoggedIn()) {
            Http::json([
                'error' => 'unauthorized',
                'message' => 'Sign in to continue.',
            ], 401);
            exit;
        }
    }

    public static function verifyPassword(string $provided): bool
    {
        $expected = (string) Config::get('ADMIN_PASSWORD', '');
        if ($expected === '' || $provided === '') {
            return false;
        }
        return hash_equals(hash('sha256', $expected), hash('sha256', $provided));
    }

    public static function login(): void
    {
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_since'] = time();
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    public static function adminEmail(): string
    {
        return (string) Config::get('ADMIN_EMAIL', 'atilioobadia@gmail.com');
    }

    /** @return array{ok:bool,message:string,error?:string,debug_code?:string} */
    public static function requestOtp(): array
    {
        self::start();
        $ip = self::clientIp();
        $email = self::adminEmail();

        $pdo = Database::pdo();

        // Rate limit OTP requests per IP.
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM admin_otp WHERE ip = ? AND created_at >= (NOW() - INTERVAL 15 MINUTE)'
        );
        $stmt->execute([$ip]);
        if ((int) $stmt->fetchColumn() >= 4) {
            return ['ok' => false, 'error' => 'rate_limited', 'message' => 'Too many requests. Try again later.'];
        }

        // Keep prior rows for rate-limit accounting; verification always uses the latest code.

        $code = (string) random_int(100000, 999999);
        $hash = password_hash($code, PASSWORD_DEFAULT);
        $expires = date('Y-m-d H:i:s', time() + 300);

        $stmt = $pdo->prepare(
            'INSERT INTO admin_otp (email, code_hash, expires_at, attempts, ip, created_at)
             VALUES (?, ?, ?, 0, ?, NOW())'
        );
        $stmt->execute([$email, $hash, $expires, $ip]);

        $isDev = Config::get('APP_ENV') === 'development';
        $sent = $isDev ? true : self::sendOtpEmail($email, $code);

        $result = [
            'ok' => true,
            'message' => $isDev
                ? 'Development mode: code auto-filled below.'
                : ($sent ? 'Code sent. Check your email.' : 'Code generated, but email delivery may have failed.'),
        ];

        if (Config::get('APP_ENV') === 'development') {
            $result['debug_code'] = $code;
        }

        return $result;
    }

    public static function verifyOtp(string $code): bool
    {
        self::start();
        $email = self::adminEmail();
        $code = trim($code);

        if (!preg_match('/^\d{6}$/', $code)) {
            self::recordFailure();
            return false;
        }

        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT * FROM admin_otp WHERE email = ? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$email]);
        $row = $stmt->fetch();

        if (!$row) {
            self::recordFailure();
            return false;
        }

        if (strtotime((string) $row['expires_at']) < time()) {
            $pdo->prepare('DELETE FROM admin_otp WHERE id = ?')->execute([(int) $row['id']]);
            self::recordFailure();
            return false;
        }

        if ((int) $row['attempts'] >= 5) {
            $pdo->prepare('DELETE FROM admin_otp WHERE id = ?')->execute([(int) $row['id']]);
            self::recordFailure();
            return false;
        }

        $pdo->prepare('UPDATE admin_otp SET attempts = attempts + 1 WHERE id = ?')->execute([(int) $row['id']]);

        if (!password_verify($code, (string) $row['code_hash'])) {
            self::recordFailure();
            return false;
        }

        $pdo->prepare('DELETE FROM admin_otp WHERE email = ?')->execute([$email]);
        self::clearFailures();
        self::login();
        return true;
    }

    private static function sendOtpEmail(string $email, string $code): bool
    {
        $subject = 'Your AATL admin login code';
        $body = "Your one-time login code is: {$code}\n\nIt expires in 5 minutes.\n\n"
            . "If you did not request this, you can ignore this email.\n";

        $headers = "From: AATL <info@alphaassociates.co.tz>\r\n";
        $headers .= "Reply-To: info@alphaassociates.co.tz\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $headers .= "X-Mailer: PHP/" . PHP_VERSION;

        return @mail($email, $subject, $body, $headers);
    }

    public static function destroy(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies') === '1') {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => (bool) $params['secure'],
                'httponly' => (bool) $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Strict',
            ]);
        }
        session_destroy();
    }

    public static function clientIp(): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        return substr($ip, 0, 64);
    }

    public static function failureCount(): int
    {
        $pdo = Database::pdo();
        self::pruneFailures($pdo);
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM login_failures WHERE ip = ? AND attempted_at >= (NOW() - INTERVAL ' . self::WINDOW_MINUTES . ' MINUTE)'
        );
        $stmt->execute([self::clientIp()]);
        return (int) $stmt->fetchColumn();
    }

    public static function recordFailure(): void
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('INSERT INTO login_failures (ip, attempted_at) VALUES (?, NOW())');
        $stmt->execute([self::clientIp()]);
    }

    public static function clearFailures(): void
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('DELETE FROM login_failures WHERE ip = ?');
        $stmt->execute([self::clientIp()]);
    }

    private static function pruneFailures(PDO $pdo): void
    {
        // Occasional cleanup keeps the table small without a cron dependency.
        if (random_int(1, 50) === 1) {
            $pdo->exec('DELETE FROM login_failures WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
        }
    }
}
