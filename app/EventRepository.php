<?php
declare(strict_types=1);

namespace Aatl;

use PDO;
use PDOException;

final class EventRepository
{
    /** @return array<int,array<string,mixed>> */
    public static function all(): array
    {
        $stmt = Database::pdo()->query('SELECT * FROM events ORDER BY start_date DESC, id DESC');
        return $stmt->fetchAll() ?: [];
    }

    public static function findById(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM events WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public static function findBySlug(string $slug): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM events WHERE slug = ?');
        $stmt->execute([$slug]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public static function publishedActive(): array
    {
        $today = self::today();
        $stmt = Database::pdo()->prepare(
            "SELECT * FROM events
             WHERE status = 'published'
               AND start_date <= ?
               AND end_date >= ?
             ORDER BY start_date ASC, id ASC"
        );
        $stmt->execute([$today, $today]);
        return $stmt->fetchAll() ?: [];
    }

    public static function isAvailable(array $event): bool
    {
        if (($event['status'] ?? '') !== 'published') {
            return false;
        }
        $today = self::today();
        return $today >= (string) $event['start_date'] && $today <= (string) $event['end_date'];
    }

    public static function today(): string
    {
        $tz = Config::get('APP_TIMEZONE', 'Africa/Dar_es_Salaam');
        try {
            $dt = new \DateTimeImmutable('now', new \DateTimeZone($tz));
        } catch (\Throwable $e) {
            $dt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        }
        return $dt->format('Y-m-d');
    }

    public static function now(): string
    {
        $tz = Config::get('APP_TIMEZONE', 'Africa/Dar_es_Salaam');
        try {
            $dt = new \DateTimeImmutable('now', new \DateTimeZone($tz));
        } catch (\Throwable $e) {
            $dt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        }
        return $dt->format('Y-m-d H:i:s');
    }

    /** @param array<string,mixed> $data */
    public static function create(array $data): array
    {
        $pdo = Database::pdo();
        $base = Validator::slugify((string) $data['name']);
        $attempts = 0;
        while (true) {
            $attempts++;
            $slug = self::uniqueSlug($base, $attempts);
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO events (slug, name, description, start_date, end_date, venue, status, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
                );
                $stmt->execute([
                    $slug,
                    $data['name'],
                    $data['description'] ?? '',
                    $data['start_date'],
                    $data['end_date'],
                    $data['venue'] ?? '',
                    $data['status'] ?? 'draft',
                ]);
                $id = (int) $pdo->lastInsertId();
                return self::findById($id) ?? [];
            } catch (PDOException $e) {
                if ($attempts < 8 && (string) $e->getCode() === '23000') {
                    continue;
                }
                throw $e;
            }
        }
    }

    /** @param array<string,mixed> $data */
    public static function update(int $id, array $data): ?array
    {
        $existing = self::findById($id);
        if ($existing === null) {
            return null;
        }
        $stmt = Database::pdo()->prepare(
            'UPDATE events SET name = ?, description = ?, start_date = ?, end_date = ?, venue = ?, status = ?, updated_at = NOW() WHERE id = ?'
        );
        $stmt->execute([
            $data['name'],
            $data['description'] ?? '',
            $data['start_date'],
            $data['end_date'],
            $data['venue'] ?? '',
            $data['status'] ?? 'draft',
            $id,
        ]);
        return self::findById($id);
    }

    public static function delete(int $id): bool
    {
        $stmt = Database::pdo()->prepare('DELETE FROM events WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    public static function registrationCount(int $eventId): int
    {
        $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM event_registrations WHERE event_id = ?');
        $stmt->execute([$eventId]);
        return (int) $stmt->fetchColumn();
    }

    public static function attendanceCount(int $eventId): int
    {
        $stmt = Database::pdo()->prepare("SELECT COUNT(*) FROM event_registrations WHERE event_id = ? AND attendance_status = 'Present'");
        $stmt->execute([$eventId]);
        return (int) $stmt->fetchColumn();
    }

    public static function registrations(int $eventId): array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM event_registrations WHERE event_id = ? ORDER BY id ASC');
        $stmt->execute([$eventId]);
        return $stmt->fetchAll() ?: [];
    }

    /** @return array<string,mixed>|null */
    public static function findRegistration(int $eventId, string $email): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM event_registrations WHERE event_id = ? AND email = ?');
        $stmt->execute([$eventId, $email]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /** @param array<string,mixed> $data */
    public static function register(int $eventId, array $data): array
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO event_registrations
                 (registration_number, event_id, full_name, email, phone, organization, registration_date, attendance_status, attendance_date, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
            );
            $regDate = self::now();
            $stmt->execute([
                'PENDING',
                $eventId,
                $data['full_name'],
                $data['email'],
                $data['phone'],
                $data['organization'] ?? '',
                $regDate,
                'Present',
                $regDate,
            ]);
            $id = (int) $pdo->lastInsertId();
            $number = 'REG-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
            $pdo->prepare('UPDATE event_registrations SET registration_number = ? WHERE id = ?')->execute([$number, $id]);
            $pdo->commit();
            return self::findRegistrationById($id) ?? [];
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function findRegistrationById(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM event_registrations WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public static function totalRegistrations(): int
    {
        return (int) Database::pdo()->query('SELECT COUNT(*) FROM event_registrations')->fetchColumn();
    }

    public static function totalAttendees(): int
    {
        return (int) Database::pdo()->query("SELECT COUNT(*) FROM event_registrations WHERE attendance_status = 'Present'")->fetchColumn();
    }

    public static function totalPublishedEvents(): int
    {
        return (int) Database::pdo()->query("SELECT COUNT(*) FROM events WHERE status = 'published'")->fetchColumn();
    }

    public static function totalActiveEvents(): int
    {
        $today = self::today();
        $stmt = Database::pdo()->prepare("SELECT COUNT(*) FROM events WHERE status = 'published' AND start_date <= ? AND end_date >= ?");
        $stmt->execute([$today, $today]);
        return (int) $stmt->fetchColumn();
    }

    private static function uniqueSlug(string $base, int $attempt): string
    {
        if ($base === '') {
            $base = 'event';
        }
        $slug = $base;
        if ($attempt > 1) {
            $slug .= '-' . $attempt;
        }
        $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM events WHERE slug = ?');
        $stmt->execute([$slug]);
        if ((int) $stmt->fetchColumn() === 0) {
            return $slug;
        }
        return $base . '-' . bin2hex(random_bytes(4));
    }
}
