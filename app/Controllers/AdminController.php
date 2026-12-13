<?php
declare(strict_types=1);

namespace Aatl\Controllers;

use Aatl\Auth;
use Aatl\Config;
use Aatl\CsvImporter;
use Aatl\EventRepository;
use Aatl\Http;
use Aatl\PhotoService;
use Aatl\StaffRepository;
use Aatl\Validator;
use InvalidArgumentException;

final class AdminController
{
    public function __construct()
    {
        Auth::start();
    }

    public function requestOtp(): void
    {
        Auth::requireCsrf();

        $ip = Auth::clientIp();
        $failures = Auth::failureCount();
        if ($failures >= 5) {
            header('Retry-After: 900');
            Http::json([
                'error' => 'rate_limited',
                'message' => 'Too many sign-in attempts. Please wait 15 minutes and try again.',
            ], 429);
            return;
        }

        $result = Auth::requestOtp();

        if (!($result['ok'] ?? false)) {
            if (($result['error'] ?? '') === 'rate_limited') {
                header('Retry-After: 900');
                Http::json($result, 429);
                return;
            }
            Http::json($result, 400);
            return;
        }

        Http::json($result);
    }

    public function verifyOtp(): void
    {
        Auth::requireCsrf();

        if (Auth::failureCount() >= 5) {
            header('Retry-After: 900');
            Http::json([
                'error' => 'rate_limited',
                'message' => 'Too many sign-in attempts. Please wait 15 minutes and try again.',
            ], 429);
            return;
        }

        $body = Http::requestBody();
        $code = (string) ($body['code'] ?? '');

        if (Auth::verifyOtp($code)) {
            Auth::clearFailures();
            Http::json(['authenticated' => true, 'csrf' => Auth::csrfToken()]);
            return;
        }

        $failures = Auth::failureCount();
        if ($failures >= 5) {
            header('Retry-After: 900');
            Http::json([
                'error' => 'rate_limited',
                'message' => 'Too many sign-in attempts. Please wait 15 minutes and try again.',
            ], 429);
            return;
        }

        Http::json([
            'error' => 'invalid_code',
            'message' => 'That code is not correct or has expired.',
            'remaining' => max(0, 5 - $failures),
        ], 401);
    }

    public function session(): void
    {
        Http::json([
            'authenticated' => Auth::isLoggedIn(),
            'csrf' => Auth::csrfToken(),
        ]);
    }

    public function logout(): void
    {
        Auth::requireCsrf();
        Auth::destroy();
        Http::json(['authenticated' => false]);
    }

    public function listStaff(): void
    {
        Auth::requireLogin();
        $query = trim((string) ($_GET['q'] ?? ''));
        $rows = StaffRepository::listAll($query);
        Http::json([
            'staff' => array_map([StaffRepository::class, 'toAdminRow'], $rows),
        ]);
    }

    public function createStaff(): void
    {
        Auth::requireLogin();
        Auth::requireCsrf();

        $input = Http::requestBody();
        $result = Validator::staff($input);

        $photo = PhotoService::store($_FILES['photo'] ?? null);
        if ($photo['error'] !== null) {
            $result['errors']['photo'] = $photo['error'];
        }

        if ($result['errors'] !== []) {
            PhotoService::delete($photo['filename']);
            $this->validationError($result['errors']);
            return;
        }

        if (StaffRepository::phoneExists($result['data']['phone'])) {
            PhotoService::delete($photo['filename']);
            $this->validationError(['phone' => 'Another staff member already uses this phone number.']);
            return;
        }

        $staff = StaffRepository::create($result['data'], $photo['filename']);
        Http::json(['staff' => StaffRepository::toAdminRow($staff)], 201);
    }

    public function updateStaff(int $id): void
    {
        Auth::requireLogin();
        Auth::requireCsrf();

        $existing = StaffRepository::findById($id);
        if ($existing === null) {
            Http::json(['error' => 'not_found', 'message' => 'Staff member not found.'], 404);
            return;
        }

        $input = Http::requestBody();
        $result = Validator::staff($input);

        $photo = PhotoService::store($_FILES['photo'] ?? null);
        if ($photo['error'] !== null) {
            $result['errors']['photo'] = $photo['error'];
        }

        if ($result['errors'] !== []) {
            PhotoService::delete($photo['filename']);
            $this->validationError($result['errors']);
            return;
        }

        if (StaffRepository::phoneExists($result['data']['phone'], $id)) {
            PhotoService::delete($photo['filename']);
            $this->validationError(['phone' => 'Another staff member already uses this phone number.']);
            return;
        }

        $updated = StaffRepository::update($id, $result['data'], $photo['filename'], $photo['filename'] !== null);
        if ($updated === null) {
            Http::json(['error' => 'not_found', 'message' => 'Staff member not found.'], 404);
            return;
        }

        if ($photo['filename'] !== null && $existing['photo'] !== null) {
            PhotoService::delete((string) $existing['photo']);
        }

        Http::json(['staff' => StaffRepository::toAdminRow($updated)]);
    }

    public function toggleStaff(int $id): void
    {
        Auth::requireLogin();
        Auth::requireCsrf();

        $staff = StaffRepository::toggle($id);
        if ($staff === null) {
            Http::json(['error' => 'not_found', 'message' => 'Staff member not found.'], 404);
            return;
        }
        Http::json(['staff' => StaffRepository::toAdminRow($staff)]);
    }

    public function deleteStaff(int $id): void
    {
        Auth::requireLogin();
        Auth::requireCsrf();

        $staff = StaffRepository::delete($id);
        if ($staff === null) {
            Http::json(['error' => 'not_found', 'message' => 'Staff member not found.'], 404);
            return;
        }
        PhotoService::delete($staff['photo'] ?? null);
        Http::json(['deleted' => true]);
    }

    public function importPreview(): void
    {
        Auth::requireLogin();
        Auth::requireCsrf();

        try {
            $result = CsvImporter::read($_FILES['csv'] ?? null);
        } catch (InvalidArgumentException $exception) {
            Http::json([
                'error' => 'invalid_csv',
                'message' => $exception->getMessage(),
            ], 422);
            return;
        }

        if (!isset($_SESSION['imports']) || !is_array($_SESSION['imports'])) {
            $_SESSION['imports'] = [];
        }

        $now = time();
        foreach ($_SESSION['imports'] as $key => $import) {
            if (!is_array($import) || ($now - (int) ($import['at'] ?? 0)) > 1800) {
                unset($_SESSION['imports'][$key]);
            }
        }

        $token = bin2hex(random_bytes(16));
        $_SESSION['imports'][$token] = ['at' => $now, 'valid' => $result['valid']];

        Http::json([
            'token' => $token,
            'rows' => $result['rows'],
            'summary' => $result['summary'],
        ]);
    }

    public function importCommit(): void
    {
        Auth::requireLogin();
        Auth::requireCsrf();

        $body = Http::requestBody();
        $token = (string) ($body['token'] ?? '');
        if ($token === '' || !isset($_SESSION['imports'][$token])) {
            Http::json([
                'error' => 'preview_expired',
                'message' => 'The import preview expired. Upload the CSV again.',
            ], 422);
            return;
        }

        $entry = $_SESSION['imports'][$token];
        unset($_SESSION['imports'][$token]);

        $valid = is_array($entry['valid'] ?? null) ? $entry['valid'] : [];
        $result = CsvImporter::commit($valid);
        Http::json(['summary' => $result]);
    }

    /** @param array<string,string> $errors */
    private function validationError(array $errors): void
    {
        Http::json([
            'error' => 'validation_failed',
            'message' => 'Please correct the highlighted fields.',
            'errors' => $errors,
        ], 422);
    }

    public function listEvents(): void
    {
        Auth::requireLogin();
        $events = EventRepository::all();
        foreach ($events as &$e) {
            $e['registration_count'] = EventRepository::registrationCount((int) $e['id']);
            $e['attendance_count'] = EventRepository::attendanceCount((int) $e['id']);
        }
        unset($e);
        Http::json(['events' => $events]);
    }

    public function createEvent(): void
    {
        Auth::requireLogin();
        Auth::requireCsrf();
        $input = Http::requestBody();
        $result = Validator::event($input);
        if ($result['errors'] !== []) {
            $this->validationError($result['errors']);
            return;
        }
        $event = EventRepository::create($result['data']);
        Http::json(['event' => $event], 201);
    }

    public function updateEvent(int $id): void
    {
        Auth::requireLogin();
        Auth::requireCsrf();
        $existing = EventRepository::findById($id);
        if ($existing === null) {
            Http::json(['error' => 'not_found', 'message' => 'Event not found.'], 404);
            return;
        }
        $input = Http::requestBody();
        $result = Validator::event($input);
        if ($result['errors'] !== []) {
            $this->validationError($result['errors']);
            return;
        }
        $event = EventRepository::update($id, $result['data']);
        Http::json(['event' => $event]);
    }

    public function toggleEvent(int $id): void
    {
        Auth::requireLogin();
        Auth::requireCsrf();
        $existing = EventRepository::findById($id);
        if ($existing === null) {
            Http::json(['error' => 'not_found', 'message' => 'Event not found.'], 404);
            return;
        }
        $newStatus = ($existing['status'] === 'published') ? 'draft' : 'published';
        $event = EventRepository::update($id, [
            'name' => $existing['name'],
            'description' => $existing['description'],
            'start_date' => $existing['start_date'],
            'end_date' => $existing['end_date'],
            'venue' => $existing['venue'],
            'status' => $newStatus,
        ]);
        Http::json(['event' => $event]);
    }

    public function deleteEvent(int $id): void
    {
        Auth::requireLogin();
        Auth::requireCsrf();
        if (!EventRepository::delete($id)) {
            Http::json(['error' => 'not_found', 'message' => 'Event not found.'], 404);
            return;
        }
        Http::json(['ok' => true]);
    }

    public function eventRegistrations(int $id): void
    {
        Auth::requireLogin();
        $event = EventRepository::findById($id);
        if ($event === null) {
            Http::json(['error' => 'not_found', 'message' => 'Event not found.'], 404);
            return;
        }
        $rows = EventRepository::registrations($id);
        Http::json(['event' => $event, 'registrations' => $rows]);
    }

    public function eventStats(): void
    {
        Auth::requireLogin();
        Http::json([
            'published_events' => EventRepository::totalPublishedEvents(),
            'active_events' => EventRepository::totalActiveEvents(),
            'total_registrations' => EventRepository::totalRegistrations(),
            'total_attendees' => EventRepository::totalAttendees(),
        ]);
    }
}
