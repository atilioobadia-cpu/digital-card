<?php
declare(strict_types=1);

use Aatl\Auth;
use Aatl\Config;
use Aatl\Http;
use Aatl\Controllers\AdminController;
use Aatl\Controllers\PublicController;

require dirname(__DIR__) . '/app/bootstrap.php';

$path = Http::path();
$method = Http::method();
$decodedPath = rawurldecode($path);

// Reject traversal attempts before any route is considered.
if (
    str_contains($path, '..')
    || str_contains($decodedPath, '..')
    || str_contains($path, '\\')
    || str_contains($decodedPath, "\0")
) {
    (new PublicController())->notFound();
    return;
}

$public = new PublicController();

if ($method === 'GET' && ($path === '/' || $path === '/index.php')) {
    $public->landing();
    return;
}

if ($method === 'GET' && ($path === '/cards' || $path === '/cards/index.php')) {
    $public->cards();
    return;
}

if ($method === 'GET' && $path === '/events') {
    $public->events();
    return;
}

if ($method === 'GET' && preg_match('#^/events/([a-z0-9][a-z0-9-]{0,159})$#', $path, $matches) === 1) {
    $public->event($matches[1]);
    return;
}

if ($method === 'POST' && preg_match('#^/events/([a-z0-9][a-z0-9-]{0,159})/register$#', $path, $matches) === 1) {
    $public->registerEvent($matches[1]);
    return;
}

if ($method === 'GET' && ($path === '/secure' || $path === '/secure/index.php')) {
    Auth::start();
    Http::noStore();
    Http::html(view('admin', [
        'pageTitle' => 'Staff admin | AATL',
        'authenticated' => Auth::isLoggedIn(),
        'csrf' => Auth::csrfToken(),
        'companyName' => (string) Config::get('COMPANY_NAME', 'Alpha Associates Tanzania Limited'),
        'companyWebsite' => Config::companyWebsite(),
        'baseUrl' => Http::baseUrl(),
        'branches' => Config::branches(),
        'branchAddresses' => Config::branchAddresses(),
        'adminEmail' => (string) Config::get('ADMIN_EMAIL', 'atilioobadia@gmail.com'),
    ]));
    return;
}

if ($method === 'GET' && preg_match('#^/c/([a-z0-9][a-z0-9-]{0,159})$#', $path, $matches) === 1) {
    $public->card($matches[1]);
    return;
}

if ($method === 'GET' && $path === '/api/search') {
    $public->search();
    return;
}

if ($method === 'GET' && preg_match('#^/api/staff/([a-z0-9][a-z0-9-]{0,159})$#', $path, $matches) === 1) {
    $public->staff($matches[1]);
    return;
}

if ($method === 'GET' && preg_match('#^/api/qr/([a-z0-9][a-z0-9-]{0,159})\.png$#', $path, $matches) === 1) {
    $public->qr($matches[1]);
    return;
}

if ($method === 'GET' && preg_match('#^/api/vcard/([a-z0-9][a-z0-9-]{0,159})$#', $path, $matches) === 1) {
    $public->vcard($matches[1]);
    return;
}

if ($method === 'GET' && preg_match('#^/media/photo/([a-f0-9]{32}\.(?:jpg|jpeg|png|webp))$#', $path, $matches) === 1) {
    $public->photo($matches[1]);
    return;
}

if (str_starts_with($path, '/api/secure/')) {
    $admin = new AdminController();

    if ($path === '/api/secure/session' && $method === 'GET') {
        $admin->session();
        return;
    }
    if ($path === '/api/secure/otp/request' && $method === 'POST') {
        $admin->requestOtp();
        return;
    }
    if ($path === '/api/secure/otp/verify' && $method === 'POST') {
        $admin->verifyOtp();
        return;
    }
    if ($path === '/api/secure/logout' && $method === 'POST') {
        $admin->logout();
        return;
    }
    if ($path === '/api/secure/staff' && $method === 'GET') {
        $admin->listStaff();
        return;
    }
    if ($path === '/api/secure/staff' && $method === 'POST') {
        $admin->createStaff();
        return;
    }
    if (preg_match('#^/api/secure/staff/(\d+)$#', $path, $matches) === 1 && $method === 'POST') {
        $admin->updateStaff((int) $matches[1]);
        return;
    }
    if (preg_match('#^/api/secure/staff/(\d+)/toggle$#', $path, $matches) === 1 && $method === 'POST') {
        $admin->toggleStaff((int) $matches[1]);
        return;
    }
    if (preg_match('#^/api/secure/staff/(\d+)/delete$#', $path, $matches) === 1 && $method === 'POST') {
        $admin->deleteStaff((int) $matches[1]);
        return;
    }
    if ($path === '/api/secure/import/preview' && $method === 'POST') {
        $admin->importPreview();
        return;
    }
    if ($path === '/api/secure/import/commit' && $method === 'POST') {
        $admin->importCommit();
        return;
    }

    if ($path === '/api/secure/events' && $method === 'GET') {
        $admin->listEvents();
        return;
    }
    if ($path === '/api/secure/events' && $method === 'POST') {
        $admin->createEvent();
        return;
    }
    if (preg_match('#^/api/secure/events/(\\d+)$#', $path, $matches) === 1 && $method === 'POST') {
        $admin->updateEvent((int) $matches[1]);
        return;
    }
    if (preg_match('#^/api/secure/events/(\\d+)/toggle$#', $path, $matches) === 1 && $method === 'POST') {
        $admin->toggleEvent((int) $matches[1]);
        return;
    }
    if (preg_match('#^/api/secure/events/(\\d+)/delete$#', $path, $matches) === 1 && $method === 'POST') {
        $admin->deleteEvent((int) $matches[1]);
        return;
    }
    if (preg_match('#^/api/secure/events/(\\d+)/registrations$#', $path, $matches) === 1 && $method === 'GET') {
        $admin->eventRegistrations((int) $matches[1]);
        return;
    }
    if ($path === '/api/secure/events/stats' && $method === 'GET') {
        $admin->eventStats();
        return;
    }

    Http::json(['error' => 'not_found'], 404);
    return;
}

$public->notFound();
