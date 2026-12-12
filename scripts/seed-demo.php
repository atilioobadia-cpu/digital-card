<?php
declare(strict_types=1);

/**
 * Insert three clearly fake demo staff members.
 *
 * Usage: php scripts/seed-demo.php
 * Remove them again with: php scripts/remove-demo.php
 */

use Aatl\StaffRepository;

require dirname(__DIR__) . '/app/bootstrap.php';

$demo = [
    [
        'name' => 'Demo Abel Mwakalinga',
        'title' => 'Senior Accountant',
        'branch' => 'Mwanza',
        'phone' => '+255712000111',
        'whatsapp' => '+255712000111',
        'email' => 'demo.abel@example.com',
        'linkedin' => 'https://www.linkedin.com/in/example-abel',
        'website' => 'https://alphaassociates.co.tz',
        'address' => 'Mwanza Branch, Mwanza, Tanzania',
        'active' => 1,
    ],
    [
        'name' => 'Demo Neema Mushi',
        'title' => 'Audit Associate',
        'branch' => 'Dar es Salaam',
        'phone' => '+255712000112',
        'whatsapp' => '+255712000112',
        'email' => 'demo.neema@example.com',
        'linkedin' => '',
        'website' => 'https://alphaassociates.co.tz',
        'address' => 'Dar es Salaam Branch, Dar es Salaam, Tanzania',
        'active' => 1,
    ],
    [
        'name' => 'Demo Baraka Kweka',
        'title' => 'Tax Consultant',
        'branch' => 'Arusha',
        'phone' => '+255712000113',
        'whatsapp' => '',
        'email' => 'demo.baraka@example.com',
        'linkedin' => '',
        'website' => 'https://alphaassociates.co.tz',
        'address' => 'Arusha Branch, Arusha, Tanzania',
        'active' => 1,
    ],
];

$created = 0;
$skipped = 0;

foreach ($demo as $person) {
    if (StaffRepository::phoneExists($person['phone']) || StaffRepository::nameExists($person['name'])) {
        $skipped++;
        fwrite(STDOUT, 'Skipped (already present): ' . $person['name'] . PHP_EOL);
        continue;
    }

    $staff = StaffRepository::create($person);
    $created++;
    fwrite(STDOUT, 'Created: ' . $staff['name'] . ' → /c/' . $staff['slug'] . PHP_EOL);
}

fwrite(STDOUT, PHP_EOL . "Done. {$created} created, {$skipped} skipped." . PHP_EOL);
