<?php
declare(strict_types=1);

namespace Aatl;

final class Validator
{
    private const PHONE_PATTERN = '/^[67]\d{8}$/';

    /**
     * @param array<string,mixed> $input
     * @return array{data:array<string,mixed>,errors:array<string,string>}
     */
    public static function staff(array $input): array
    {
        $errors = [];

        $name = self::cleanLine((string) ($input['name'] ?? ''), 160);
        if ($name === '') {
            $errors['name'] = 'Full name is required.';
        }

        $title = self::cleanLine((string) ($input['title'] ?? ''), 160);
        $branch = self::cleanLine((string) ($input['branch'] ?? ''), 80);
        if ($branch === '') {
            $branch = 'Other';
        }
        if (!in_array($branch, Config::branches(), true)) {
            $errors['branch'] = 'Choose a valid branch.';
        }

        $phoneRaw = trim((string) ($input['phone'] ?? ''));
        $phone = self::normalizePhone($phoneRaw);
        if ($phoneRaw === '') {
            $errors['phone'] = 'Phone number is required.';
        } elseif ($phone === null) {
            $errors['phone'] = 'Enter a valid Tanzanian phone number, for example 0712 345 678.';
        }

        $whatsappRaw = trim((string) ($input['whatsapp'] ?? ''));
        $whatsapp = '';
        if ($whatsappRaw !== '') {
            $normalized = self::normalizePhone($whatsappRaw);
            if ($normalized === null) {
                $errors['whatsapp'] = 'Enter a valid Tanzanian WhatsApp number, or leave it blank.';
            } else {
                $whatsapp = $normalized;
            }
        }

        $email = trim((string) ($input['email'] ?? ''));
        if ($email !== '') {
            if (strlen($email) > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $errors['email'] = 'Enter a valid email address, or leave it blank.';
            }
        }

        $linkedin = self::cleanUrl((string) ($input['linkedin'] ?? ''));
        if ($linkedin === false) {
            $errors['linkedin'] = 'LinkedIn URL must start with http:// or https://.';
            $linkedin = '';
        }

        $websiteInput = trim((string) ($input['website'] ?? ''));
        if ($websiteInput === '') {
            $website = Config::companyWebsite();
        } else {
            $website = self::cleanUrl($websiteInput);
            if ($website === false) {
                $errors['website'] = 'Website URL must start with http:// or https://.';
                $website = '';
            }
        }

        $address = self::cleanLine((string) ($input['address'] ?? ''), 255);
        if ($address === '') {
            $branches = Config::branchAddresses();
            $address = $branches[$branch] ?? 'Tanzania';
        }

        $active = self::toBool($input['active'] ?? true);

        return [
            'data' => [
                'name' => $name,
                'title' => $title,
                'branch' => $branch,
                'phone' => $phone ?? '',
                'whatsapp' => $whatsapp,
                'email' => $email,
                'linkedin' => (string) $linkedin,
                'website' => (string) $website,
                'address' => $address,
                'active' => $active ? 1 : 0,
            ],
            'errors' => $errors,
        ];
    }

    public static function normalizePhone(string $value): ?string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        $digits = preg_replace('/[^0-9+]/', '', $trimmed);
        if ($digits === null || $digits === '') {
            return null;
        }

        if (str_starts_with($digits, '+255')) {
            $rest = substr($digits, 4);
        } elseif (str_starts_with($digits, '255') && strlen($digits) === 12) {
            $rest = substr($digits, 3);
        } elseif (str_starts_with($digits, '0') && strlen($digits) === 10) {
            $rest = substr($digits, 1);
        } elseif (strlen($digits) === 9) {
            $rest = $digits;
        } else {
            return null;
        }

        if (preg_match(self::PHONE_PATTERN, $rest) !== 1) {
            return null;
        }

        return '+255' . $rest;
    }

    /** @return string|false|null Empty string when blank; false when invalid. */
    public static function cleanUrl(string $value): string|false
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $value) !== 1) {
            return false;
        }
        if (filter_var($value, FILTER_VALIDATE_URL) === false) {
            return false;
        }
        return $value;
    }

    /** Strip control characters, collapse whitespace, and cap length. */
    public static function cleanLine(string $value, int $max): string
    {
        $value = str_replace(["\r", "\n", "\t", "\0"], ' ', $value);
        $value = preg_replace('/[\x00-\x1F\x7F]/u', '', $value) ?? '';
        $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');
        if (function_exists('mb_substr')) {
            $value = mb_substr($value, 0, $max, 'UTF-8');
        } else {
            $value = substr($value, 0, $max);
        }
        return $value;
    }

    public static function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value)) {
            return $value === 1;
        }
        return in_array(strtolower((string) $value), ['1', 'true', 'yes', 'on'], true);
    }

    /** @param array<string,mixed> $input
     *  @return array{data:array<string,mixed>,errors:array<string,string>} */
    public static function event(array $input): array
    {
        $errors = [];
        $name = self::cleanLine((string) ($input['name'] ?? ''), 160);
        if ($name === '') {
            $errors['name'] = 'Event name is required.';
        }

        $description = trim((string) ($input['description'] ?? ''));
        if (function_exists('mb_substr')) {
            $description = mb_substr($description, 0, 2000, 'UTF-8');
        } else {
            $description = substr($description, 0, 2000);
        }

        $start = trim((string) ($input['start_date'] ?? ''));
        $end = trim((string) ($input['end_date'] ?? ''));
        if ($start === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) {
            $errors['start_date'] = 'Start date is required.';
        }
        if ($end === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
            $errors['end_date'] = 'End date is required.';
        }
        if ($start !== '' && $end !== '' && $start > $end) {
            $errors['end_date'] = 'End date must be on or after the start date.';
        }

        $venue = self::cleanLine((string) ($input['venue'] ?? ''), 255);

        $status = (string) ($input['status'] ?? 'draft');
        if (!in_array($status, ['draft', 'published'], true)) {
            $status = 'draft';
        }

        return [
            'data' => [
                'name' => $name,
                'description' => $description,
                'start_date' => $start,
                'end_date' => $end,
                'venue' => $venue,
                'status' => $status,
            ],
            'errors' => $errors,
        ];
    }

    /** @param array<string,mixed> $input
     *  @return array{data:array<string,mixed>,errors:array<string,string>} */
    public static function registration(array $input): array
    {
        $errors = [];
        $name = self::cleanLine((string) ($input['full_name'] ?? ''), 160);
        if ($name === '') {
            $errors['full_name'] = 'Full name is required.';
        }

        $email = trim((string) ($input['email'] ?? ''));
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 190) {
            $errors['email'] = 'A valid email address is required.';
        }

        $phoneRaw = trim((string) ($input['phone'] ?? ''));
        $phone = self::normalizePhone($phoneRaw);
        if ($phoneRaw === '') {
            $errors['phone'] = 'Phone number is required.';
        } elseif ($phone === null) {
            $errors['phone'] = 'Enter a valid phone number.';
        }

        $organization = self::cleanLine((string) ($input['organization'] ?? ''), 160);

        return [
            'data' => [
                'full_name' => $name,
                'email' => $email,
                'phone' => $phone ?? '',
                'organization' => $organization,
            ],
            'errors' => $errors,
        ];
    }

    public static function slugify(string $name): string
    {
        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name);
        if ($ascii === false) {
            $ascii = $name;
        }
        $slug = strtolower($ascii);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        $slug = trim($slug, '-');
        $slug = substr($slug, 0, 140);
        if ($slug === '') {
            $slug = 'staff';
        }
        return $slug;
    }
}
