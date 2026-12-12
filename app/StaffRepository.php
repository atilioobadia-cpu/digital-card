<?php
declare(strict_types=1);

namespace Aatl;

use PDO;
use PDOException;

final class StaffRepository
{
    public static function findActiveBySlug(string $slug): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM staff WHERE slug = ? AND active = 1 LIMIT 1');
        $stmt->execute([$slug]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function findBySlug(string $slug): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM staff WHERE slug = ? LIMIT 1');
        $stmt->execute([$slug]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function findById(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM staff WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** @return list<array<string,mixed>> */
    public static function searchActive(string $query, int $limit = 8): array
    {
        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query);
        $stmt = Database::pdo()->prepare(
            "SELECT name, title, slug, photo FROM staff
             WHERE active = 1 AND name LIKE ? ESCAPE '\\\\'
             ORDER BY name ASC LIMIT " . (int) $limit
        );
        $stmt->execute(['%' . $escaped . '%']);
        return $stmt->fetchAll();
    }

    /** @return list<array<string,mixed>> */
    public static function listAll(string $query = ''): array
    {
        if ($query === '') {
            $stmt = Database::pdo()->query('SELECT * FROM staff ORDER BY name ASC');
            return $stmt->fetchAll();
        }

        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query);
        $stmt = Database::pdo()->prepare(
            "SELECT * FROM staff
             WHERE name LIKE ? ESCAPE '\\\\' OR title LIKE ? ESCAPE '\\\\' OR branch LIKE ? ESCAPE '\\\\'
             ORDER BY name ASC"
        );
        $like = '%' . $escaped . '%';
        $stmt->execute([$like, $like, $like]);
        return $stmt->fetchAll();
    }

    public static function nameExists(string $name, ?int $ignoreId = null): bool
    {
        if ($ignoreId === null) {
            $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM staff WHERE LOWER(name) = LOWER(?)');
            $stmt->execute([$name]);
        } else {
            $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM staff WHERE LOWER(name) = LOWER(?) AND id <> ?');
            $stmt->execute([$name, $ignoreId]);
        }
        return (int) $stmt->fetchColumn() > 0;
    }

    public static function phoneExists(string $phone, ?int $ignoreId = null): bool
    {
        if ($ignoreId === null) {
            $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM staff WHERE phone = ?');
            $stmt->execute([$phone]);
        } else {
            $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM staff WHERE phone = ? AND id <> ?');
            $stmt->execute([$phone, $ignoreId]);
        }
        return (int) $stmt->fetchColumn() > 0;
    }

    /** @param array<string,mixed> $data */
    public static function create(array $data, ?string $photo = null): array
    {
        $pdo = Database::pdo();
        $attempts = 0;
        $base = Validator::slugify((string) $data['name']);

        while (true) {
            $attempts++;
            $slug = self::uniqueSlug($base);

            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO staff (slug, name, title, branch, phone, whatsapp, email, linkedin, website, address, photo, active, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
                );
                $stmt->execute([
                    $slug,
                    $data['name'],
                    $data['title'],
                    $data['branch'],
                    $data['phone'],
                    $data['whatsapp'],
                    $data['email'],
                    $data['linkedin'],
                    $data['website'],
                    $data['address'],
                    $photo,
                    (int) $data['active'],
                ]);

                $id = (int) $pdo->lastInsertId();
                return self::findById($id) ?? [];
            } catch (PDOException $exception) {
                // 23000 = duplicate key. Retry with the next slug suffix.
                if ($attempts < 8 && (string) $exception->getCode() === '23000') {
                    continue;
                }
                throw $exception;
            }
        }
    }

    /** @param array<string,mixed> $data */
    public static function update(int $id, array $data, ?string $photo = null, bool $replacePhoto = false): ?array
    {
        $existing = self::findById($id);
        if ($existing === null) {
            return null;
        }

        $photoValue = $existing['photo'];
        if ($replacePhoto) {
            $photoValue = $photo;
        }

        $stmt = Database::pdo()->prepare(
            'UPDATE staff SET name = ?, title = ?, branch = ?, phone = ?, whatsapp = ?, email = ?, linkedin = ?, website = ?, address = ?, photo = ?, active = ?, updated_at = NOW()
             WHERE id = ?'
        );
        $stmt->execute([
            $data['name'],
            $data['title'],
            $data['branch'],
            $data['phone'],
            $data['whatsapp'],
            $data['email'],
            $data['linkedin'],
            $data['website'],
            $data['address'],
            $photoValue,
            (int) $data['active'],
            $id,
        ]);

        return self::findById($id);
    }

    public static function toggle(int $id): ?array
    {
        $existing = self::findById($id);
        if ($existing === null) {
            return null;
        }
        $next = ((int) $existing['active'] === 1) ? 0 : 1;
        $stmt = Database::pdo()->prepare('UPDATE staff SET active = ?, updated_at = NOW() WHERE id = ?');
        $stmt->execute([$next, $id]);
        return self::findById($id);
    }

    public static function delete(int $id): ?array
    {
        $existing = self::findById($id);
        if ($existing === null) {
            return null;
        }
        $stmt = Database::pdo()->prepare('DELETE FROM staff WHERE id = ?');
        $stmt->execute([$id]);
        return $existing;
    }

    private static function uniqueSlug(string $base): string
    {
        $slug = $base;
        $suffix = 2;
        while (self::findBySlug($slug) !== null) {
            $slug = $base . '-' . $suffix;
            $suffix++;
        }
        return $slug;
    }

    public static function photoUrl(?string $filename): ?string
    {
        if ($filename === null || $filename === '') {
            return null;
        }
        return Http::absolute('/media/photo/' . rawurlencode($filename));
    }

    /** Public search payload: name, title, slug, photo only. */
    public static function toSearchResult(array $row): array
    {
        return [
            'name' => $row['name'],
            'title' => $row['title'],
            'slug' => $row['slug'],
            'photo' => self::photoUrl($row['photo'] ?? null),
        ];
    }

    /** Full public card payload. Never includes id, active or timestamps. */
    public static function toPublicCard(array $row): array
    {
        return [
            'slug' => $row['slug'],
            'name' => $row['name'],
            'title' => $row['title'],
            'branch' => $row['branch'],
            'phone' => $row['phone'],
            'whatsapp' => $row['whatsapp'],
            'email' => $row['email'],
            'linkedin' => $row['linkedin'],
            'website' => $row['website'],
            'address' => $row['address'],
            'photo' => self::photoUrl($row['photo'] ?? null),
            'company' => Config::get('COMPANY_NAME', 'Alpha Associates Tanzania Limited'),
            'cardUrl' => Http::cardUrl($row['slug']),
        ];
    }

    /** Admin payload. */
    public static function toAdminRow(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'slug' => $row['slug'],
            'name' => $row['name'],
            'title' => $row['title'],
            'branch' => $row['branch'],
            'phone' => $row['phone'],
            'whatsapp' => $row['whatsapp'],
            'email' => $row['email'],
            'linkedin' => $row['linkedin'],
            'website' => $row['website'],
            'address' => $row['address'],
            'photo' => $row['photo'],
            'photoUrl' => self::photoUrl($row['photo'] ?? null),
            'active' => ((int) $row['active']) === 1,
            'cardUrl' => Http::cardUrl($row['slug']),
        ];
    }
}
