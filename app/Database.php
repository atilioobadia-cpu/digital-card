<?php
declare(strict_types=1);

namespace Aatl;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $host = Config::get('DB_HOST', '127.0.0.1');
        $port = Config::get('DB_PORT', '3306');
        $name = Config::get('DB_NAME', 'aatl_cards');
        $user = Config::get('DB_USER', '');
        $pass = Config::get('DB_PASS', '');

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $host,
            $port,
            $name
        );

        try {
            self::$pdo = new PDO($dsn, (string) $user, (string) $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]);
        } catch (PDOException $exception) {
            throw new RuntimeException('Database connection failed. Check the DB_* values in .env.', 0, $exception);
        }

        self::migrate(self::$pdo);
        return self::$pdo;
    }

    private static function migrate(PDO $pdo): void
    {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS staff (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                slug VARCHAR(160) NOT NULL,
                name VARCHAR(160) NOT NULL,
                title VARCHAR(160) NOT NULL DEFAULT '',
                branch VARCHAR(80) NOT NULL DEFAULT '',
                phone VARCHAR(32) NOT NULL,
                whatsapp VARCHAR(32) NOT NULL DEFAULT '',
                email VARCHAR(190) NOT NULL DEFAULT '',
                linkedin VARCHAR(255) NOT NULL DEFAULT '',
                website VARCHAR(255) NOT NULL DEFAULT '',
                address VARCHAR(255) NOT NULL DEFAULT '',
                photo VARCHAR(120) NULL,
                active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uniq_staff_slug (slug),
                KEY idx_staff_active_name (active, name),
                KEY idx_staff_phone (phone)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS login_failures (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                ip VARCHAR(64) NOT NULL,
                attempted_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY idx_login_ip_time (ip, attempted_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS admin_otp (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                email VARCHAR(190) NOT NULL,
                code_hash VARCHAR(255) NOT NULL,
                expires_at DATETIME NOT NULL,
                attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
                ip VARCHAR(64) NOT NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY idx_otp_email (email, expires_at),
                KEY idx_otp_ip (ip, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS events (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                slug VARCHAR(160) NOT NULL,
                name VARCHAR(160) NOT NULL,
                description TEXT NULL,
                start_date DATE NOT NULL,
                end_date DATE NOT NULL,
                venue VARCHAR(255) NOT NULL DEFAULT '',
                status ENUM('draft','published') NOT NULL DEFAULT 'draft',
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uniq_event_slug (slug),
                KEY idx_event_status_dates (status, start_date, end_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS event_registrations (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                registration_number VARCHAR(40) NOT NULL,
                event_id INT UNSIGNED NOT NULL,
                full_name VARCHAR(160) NOT NULL,
                email VARCHAR(190) NOT NULL,
                phone VARCHAR(32) NOT NULL,
                organization VARCHAR(160) NOT NULL DEFAULT '',
                registration_date DATETIME NOT NULL,
                attendance_status VARCHAR(20) NOT NULL DEFAULT 'Present',
                attendance_date DATETIME NOT NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uniq_event_email (event_id, email),
                UNIQUE KEY uniq_reg_number (registration_number),
                KEY idx_reg_event (event_id),
                CONSTRAINT fk_reg_event FOREIGN KEY (event_id) REFERENCES events (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }
}
