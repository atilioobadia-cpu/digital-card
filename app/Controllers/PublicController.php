<?php
declare(strict_types=1);

namespace Aatl\Controllers;

use Aatl\Config;
use Aatl\Http;
use Aatl\PhotoService;
use Aatl\QrCode;
use Aatl\EventRepository;
use Aatl\StaffRepository;
use Aatl\Validator;
use Aatl\VCard;

final class PublicController
{
    public function home(): void
    {
        $this->landing();
    }

    public function landing(): void
    {
        Http::html(view('landing', [
            'pageTitle' => 'Alpha Associates Tanzania Limited',
            'description' => 'Digital business cards and event attendance for Alpha Associates Tanzania Limited.',
            'companyName' => (string) Config::get('COMPANY_NAME', 'Alpha Associates Tanzania Limited'),
        ]));
    }

    public function cards(): void
    {
        $notRegistered = false;
        $slug = trim((string) ($_GET['s'] ?? ''));

        if ($slug !== '') {
            if (preg_match('/^[a-z0-9][a-z0-9-]{0,159}$/', $slug) === 1) {
                $staff = StaffRepository::findActiveBySlug($slug);
                if ($staff !== null) {
                    Http::redirect(Http::basePath() . '/c/' . $staff['slug']);
                    return;
                }
            }
            $notRegistered = true;
        }

        Http::html(view('home', [
            'pageTitle' => 'Business Cards | AATL',
            'description' => 'Search for an Alpha Associates Tanzania Limited team member to view their digital business card.',
            'notRegistered' => $notRegistered,
            'companyName' => (string) Config::get('COMPANY_NAME', 'Alpha Associates Tanzania Limited'),
        ]));
    }

    public function events(): void
    {
        $events = EventRepository::publishedActive();
        Http::html(view('events', [
            'pageTitle' => 'Events | AATL',
            'description' => 'Register and attend Alpha Associates Tanzania Limited events.',
            'events' => $events,
            'companyName' => (string) Config::get('COMPANY_NAME', 'Alpha Associates Tanzania Limited'),
        ]));
    }

    public function event(string $slug): void
    {
        $event = EventRepository::findBySlug($slug);
        if ($event === null || !EventRepository::isAvailable($event)) {
            Http::html(view('event-closed', [
                'pageTitle' => 'Event not available | AATL',
                'companyName' => (string) Config::get('COMPANY_NAME', 'Alpha Associates Tanzania Limited'),
                'event' => $event,
            ]), 404);
            return;
        }

        Http::html(view('event-register', [
            'pageTitle' => $event['name'] . ' | AATL',
            'description' => 'Register and confirm attendance for ' . $event['name'],
            'event' => $event,
            'companyName' => (string) Config::get('COMPANY_NAME', 'Alpha Associates Tanzania Limited'),
            'registrationDate' => EventRepository::now(),
        ]));
    }

    public function registerEvent(string $slug): void
    {
        $event = EventRepository::findBySlug($slug);
        if ($event === null) {
            Http::json(['error' => 'not_found', 'message' => 'Event not found.'], 404);
            return;
        }

        $today = EventRepository::today();
        $start = (string) $event['start_date'];
        $end = (string) $event['end_date'];

        if ($today < $start) {
            Http::json([
                'error' => 'not_started',
                'message' => 'Registration for this event will only be available during the scheduled event dates. Please wait until the event begins.',
            ], 403);
            return;
        }
        if ($today > $end) {
            Http::json([
                'error' => 'ended',
                'message' => 'The registration period for this event has ended.',
            ], 403);
            return;
        }
        if (($event['status'] ?? '') !== 'published') {
            Http::json(['error' => 'event_closed', 'message' => 'The registration period for this event has ended.'], 403);
            return;
        }

        $input = Http::requestBody();
        $result = Validator::registration($input);
        if ($result['errors'] !== []) {
            Http::json(['error' => 'validation', 'errors' => $result['errors']], 422);
            return;
        }

        $data = $result['data'];
        $email = $data['email'];

        $existing = EventRepository::findRegistration((int) $event['id'], $email);
        if ($existing !== null) {
            Http::json([
                'error' => 'already_registered',
                'message' => 'You have already registered for this event and your attendance has already been recorded.',
                'registration_number' => $existing['registration_number'],
            ], 409);
            return;
        }

        try {
            $registration = EventRepository::register((int) $event['id'], $data);
        } catch (\PDOException $e) {
            if (str_contains($e->getMessage(), 'Duplicate') || str_contains($e->getCode(), '23000')) {
                $existing = EventRepository::findRegistration((int) $event['id'], $email);
                Http::json([
                    'error' => 'already_registered',
                    'message' => 'You have already registered for this event and your attendance has already been recorded.',
                    'registration_number' => $existing['registration_number'] ?? '',
                ], 409);
                return;
            }
            Http::json(['error' => 'server_error', 'message' => 'Registration failed. Please try again.'], 500);
            return;
        }

        // Send confirmation email (failure must not invalidate registration).
        self::sendEventConfirmation($registration, $event);

        Http::json([
            'ok' => true,
            'message' => 'Registration and attendance recorded successfully.',
            'registration_number' => $registration['registration_number'],
            'registration' => $registration,
        ], 201);
    }

    private static function sendEventConfirmation(array $registration, array $event): void
    {
        $email = (string) $registration['email'];
        $name = (string) $registration['full_name'];
        $regNo = (string) $registration['registration_number'];
        $venue = trim((string) ($event['venue'] ?? ''));
        $eventName = (string) $event['name'];
        $eventDate = (string) $event['start_date'];
        if ($event['start_date'] !== $event['end_date']) {
            $eventDate .= ' to ' . $event['end_date'];
        }

        $subject = 'Event Registration & Attendance Confirmation – Alpha Associates';
        $body = "Congratulations {$name}!\n\n"
            . "Your registration and attendance have been successfully recorded.\n\n"
            . "Event: {$eventName}\n"
            . "Registration number: {$regNo}\n"
            . "Event date: {$eventDate}\n";
        if ($venue !== '') {
            $body .= "Venue: {$venue}\n";
        }
        $body .= "\nThank you for attending.\n\nAlpha Associates Tanzania Limited\n";

        $headers = "From: AATL <info@alphaassociates.co.tz>\r\n";
        $headers .= "Reply-To: info@alphaassociates.co.tz\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $headers .= "X-Mailer: PHP/" . PHP_VERSION;

        if (Config::get('APP_ENV') !== 'development') {
            @mail($email, $subject, $body, $headers);
        }
    }

    public function card(string $slug): void
    {
        $staff = StaffRepository::findActiveBySlug($slug);

        if ($staff === null) {
            Http::html(view('card', [
                'pageTitle' => 'Not Registered | AATL',
                'description' => 'This business card could not be found.',
                'staff' => null,
                'ogImage' => Http::absolute('/assets/icons/og-logo.png'),
                'ogUrl' => Http::absolute('/c/' . $slug),
                'companyName' => (string) Config::get('COMPANY_NAME', 'Alpha Associates Tanzania Limited'),
            ]), 404);
            return;
        }

        $card = StaffRepository::toPublicCard($staff);
        $branch = trim((string) $staff['branch']);
        $title = trim((string) $staff['title']);
        $description = trim(implode(' · ', array_filter([$title, $branch])));
        if ($description === '') {
            $description = 'Digital business card';
        }

        Http::html(view('card', [
            'pageTitle' => $staff['name'] . ' | AATL',
            'description' => $description,
            'staff' => $card,
            'ogImage' => $card['photo'] ?? Http::absolute('/assets/icons/og-logo.png'),
            'ogUrl' => $card['cardUrl'],
            'companyName' => (string) Config::get('COMPANY_NAME', 'Alpha Associates Tanzania Limited'),
        ]));
    }

    public function search(): void
    {
        $query = trim((string) ($_GET['q'] ?? ''));
        if (function_exists('mb_strlen') ? mb_strlen($query, 'UTF-8') < 2 : strlen($query) < 2) {
            Http::json(['results' => []]);
            return;
        }

        $rows = StaffRepository::searchActive($query, 8);
        $results = array_map([StaffRepository::class, 'toSearchResult'], $rows);
        Http::json(['results' => $results]);
    }

    public function staff(string $slug): void
    {
        $staff = StaffRepository::findActiveBySlug($slug);
        if ($staff === null) {
            Http::json(['error' => 'not_found', 'message' => 'Staff member not found.'], 404);
            return;
        }
        Http::json(['staff' => StaffRepository::toPublicCard($staff)]);
    }

    public function qr(string $slug): void
    {
        $staff = StaffRepository::findActiveBySlug($slug);
        if ($staff === null) {
            Http::json(['error' => 'not_found'], 404);
            return;
        }

        $size = isset($_GET['size']) ? (int) $_GET['size'] : 1024;
        $size = max(180, min(2048, $size));
        $png = QrCode::png(Http::cardUrl($staff['slug']), $size);

        $download = isset($_GET['download']) && $_GET['download'] !== '0';
        header('Content-Type: image/png');
        header('Content-Length: ' . strlen($png));
        header('Cache-Control: public, max-age=3600');
        header('X-Content-Type-Options: nosniff');
        header(
            'Content-Disposition: ' . ($download ? 'attachment' : 'inline')
            . '; filename="' . $staff['slug'] . '-qr.png"'
        );
        echo $png;
    }

    public function vcard(string $slug): void
    {
        $staff = StaffRepository::findActiveBySlug($slug);
        if ($staff === null) {
            Http::json(['error' => 'not_found'], 404);
            return;
        }

        $vcard = VCard::build($staff);
        header('Content-Type: text/vcard; charset=utf-8');
        header('Content-Length: ' . strlen($vcard));
        header('Content-Disposition: attachment; filename="' . $staff['slug'] . '.vcf"');
        header('Cache-Control: private, max-age=0, no-cache');
        echo $vcard;
    }

    public function photo(string $filename): void
    {
        PhotoService::serve($filename);
    }

    public function notFound(): void
    {
        if (str_starts_with(Http::path(), '/api/')) {
            Http::json(['error' => 'not_found'], 404);
            return;
        }
        Http::html(view('not-found', [
            'pageTitle' => 'Page not found | AATL',
            'companyName' => (string) Config::get('COMPANY_NAME', 'Alpha Associates Tanzania Limited'),
        ]), 404);
    }
}
