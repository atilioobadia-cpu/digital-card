<?php
declare(strict_types=1);

namespace Aatl;

use RuntimeException;

/**
 * Small .env loader and configuration registry.
 *
 * Values from the process environment override values in .env so a host such
 * as cPanel, Apache SetEnv, or a container can inject secrets without editing
 * files.
 */
final class Config
{
    private static array $values = [];
    private static bool $loaded = false;
    private static string $root = '';

    private const ENV_KEYS = [
        'APP_ENV',
        'ADMIN_PASSWORD',
        'SESSION_SECRET',
        'BASE_URL',
        'COMPANY_NAME',
        'COMPANY_WEBSITE',
        'DB_HOST',
        'DB_PORT',
        'DB_NAME',
        'DB_USER',
        'DB_PASS',
    ];

    public static function load(string $root): void
    {
        if (self::$loaded) {
            return;
        }

        self::$root = $root;
        $envFile = $root . DIRECTORY_SEPARATOR . '.env';

        if (is_file($envFile)) {
            self::parseFile($envFile);
        }

        foreach (self::ENV_KEYS as $key) {
            $value = getenv($key);
            if ($value !== false && $value !== '') {
                self::$values[$key] = $value;
            }
        }

        self::$values['ROOT'] = $root;
        self::$values['DATA_DIR'] = $root . DIRECTORY_SEPARATOR . 'data';
        self::$values['PHOTO_DIR'] = self::$values['DATA_DIR'] . DIRECTORY_SEPARATOR . 'photos';
        self::$values['LOG_DIR'] = self::$values['DATA_DIR'] . DIRECTORY_SEPARATOR . 'logs';
        self::$values['SESSION_DIR'] = self::$values['DATA_DIR'] . DIRECTORY_SEPARATOR . 'sessions';

        self::applyDefaults();
        self::validate();

        self::$loaded = true;
    }

    private static function parseFile(string $file): void
    {
        $lines = file($file, FILE_IGNORE_NEW_LINES);
        if ($lines === false) {
            throw new RuntimeException('Unable to read .env file.');
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (str_starts_with($line, 'export ')) {
                $line = trim(substr($line, 7));
            }

            $pos = strpos($line, '=');
            if ($pos === false) {
                continue;
            }

            $key = trim(substr($line, 0, $pos));
            $value = trim(substr($line, $pos + 1));

            if ($value !== '' && (
                ($value[0] === '"' && str_ends_with($value, '"')) ||
                ($value[0] === "'" && str_ends_with($value, "'"))
            )) {
                $value = substr($value, 1, -1);
            }

            if (preg_match('/^[A-Z0-9_]+$/', $key) === 1) {
                self::$values[$key] = $value;
            }
        }
    }

    private static function applyDefaults(): void
    {
        $defaults = [
            'APP_ENV' => 'production',
            'BASE_URL' => '',
            'COMPANY_NAME' => 'Alpha Associates Tanzania Limited',
            'COMPANY_WEBSITE' => 'alphaassociates.co.tz',
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => '3306',
            'DB_NAME' => 'aatl_cards',
            'DB_USER' => 'aatl_user',
            'DB_PASS' => '',
        ];

        foreach ($defaults as $key => $value) {
            if (!isset(self::$values[$key]) || self::$values[$key] === '') {
                self::$values[$key] = $value;
            }
        }
    }

    private static function validate(): void
    {
        $admin = self::get('ADMIN_PASSWORD', '');
        $secret = self::get('SESSION_SECRET', '');

        if ($admin === '' || $secret === '') {
            throw new RuntimeException('ADMIN_PASSWORD and SESSION_SECRET must be set in .env.');
        }

        if (self::get('APP_ENV') === 'production') {
            $weakPasswords = ['change-me', 'changeme', 'admin', 'admin123', 'password'];
            $weakSecrets = ['change-me', 'changeme', 'dev-secret', 'dev-secret-change-me'];

            if (in_array(strtolower($admin), $weakPasswords, true) || str_starts_with($admin, 'CHANGE_ME')) {
                throw new RuntimeException('Refusing to start: ADMIN_PASSWORD is missing or still a default value.');
            }

            if (strlen($secret) < 32 || in_array($secret, $weakSecrets, true) || str_starts_with($secret, 'CHANGE_ME')) {
                throw new RuntimeException('Refusing to start: SESSION_SECRET must be a random value of at least 32 characters.');
            }
        }
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        if (!array_key_exists($key, self::$values)) {
            return $default;
        }
        return self::$values[$key];
    }

    public static function require(string $key): string
    {
        $value = self::get($key);
        if ($value === null || $value === '') {
            throw new RuntimeException('Missing required configuration value: ' . $key);
        }
        return $value;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = self::get($key);
        if ($value === null || $value === '') {
            return $default;
        }
        return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
    }

    public static function root(): string
    {
        return self::$root;
    }

    public static function isProduction(): bool
    {
        return self::get('APP_ENV') === 'production';
    }

    /** Company website with an https:// scheme and no trailing slash. */
    public static function companyWebsite(): string
    {
        $website = trim((string) self::get('COMPANY_WEBSITE', ''));
        if ($website === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $website) !== 1) {
            $website = 'https://' . $website;
        }
        return rtrim($website, '/');
    }

    /** @return array<string,string> */
    public static function branchAddresses(): array
    {
        return [
            'Mwanza' => 'Mwanza Branch, Mwanza, Tanzania',
            'Dar es Salaam' => 'Dar es Salaam Branch, Dar es Salaam, Tanzania',
            'Arusha' => 'Arusha Branch, Arusha, Tanzania',
            'Other' => 'Tanzania',
        ];
    }

    /** @return list<string> */
    public static function branches(): array
    {
        return array_keys(self::branchAddresses());
    }
}
