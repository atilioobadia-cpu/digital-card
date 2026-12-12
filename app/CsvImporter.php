<?php
declare(strict_types=1);

namespace Aatl;

use InvalidArgumentException;

final class CsvImporter
{
    private const MAX_BYTES = 2 * 1024 * 1024;
    private const MAX_ROWS = 500;
    private const COLUMNS = ['name', 'title', 'branch', 'phone', 'whatsapp', 'email', 'linkedin', 'website', 'address'];

    /**
     * @param array<string,mixed>|null $file
     * @return array{rows:list<array<string,mixed>>,valid:list<array<string,mixed>>,summary:array<string,int>}
     */
    public static function read(?array $file): array
    {
        if ($file === null || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            throw new InvalidArgumentException('Choose a CSV file to import.');
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('The CSV upload failed. Please try again.');
        }
        if (($file['size'] ?? 0) > self::MAX_BYTES) {
            throw new InvalidArgumentException('CSV must be 2 MB or smaller.');
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            throw new InvalidArgumentException('The CSV upload could not be verified.');
        }

        $handle = fopen($tmp, 'rb');
        if ($handle === false) {
            throw new InvalidArgumentException('Could not read the CSV file.');
        }

        $header = fgetcsv($handle, 8192, ',');
        if ($header === false || $header === [null]) {
            fclose($handle);
            throw new InvalidArgumentException('The CSV file is empty.');
        }

        $headers = [];
        foreach ($header as $index => $label) {
            $label = strtolower(trim((string) $label));
            if ($index === 0) {
                $label = preg_replace('/^\xEF\xBB\xBF/', '', $label) ?? $label;
            }
            $headers[$index] = preg_replace('/[^a-z_ ]/', '', $label) ?? '';
        }

        if (!in_array('name', $headers, true) || !in_array('phone', $headers, true)) {
            fclose($handle);
            throw new InvalidArgumentException('CSV must include at least the name and phone columns.');
        }

        $rows = [];
        $valid = [];
        $seenPhones = [];
        $seenNames = [];
        $rowNumber = 1;
        $total = 0;

        while (($cells = fgetcsv($handle, 8192, ',')) !== false) {
            $rowNumber++;
            if ($cells === [null]) {
                continue;
            }

            $input = [];
            foreach (self::COLUMNS as $column) {
                $input[$column] = '';
            }
            foreach ($headers as $index => $key) {
                if ($key !== '' && array_key_exists($key, $input)) {
                    $input[$key] = trim((string) ($cells[$index] ?? ''));
                }
            }

            if (implode('', array_values($input)) === '') {
                continue;
            }

            $total++;
            if ($total > self::MAX_ROWS) {
                fclose($handle);
                throw new InvalidArgumentException('Import at most ' . self::MAX_ROWS . ' rows at a time.');
            }

            $input['active'] = true;
            $result = Validator::staff($input);
            $errors = array_values($result['errors']);
            $data = $result['data'];
            $status = $errors === [] ? 'ok' : 'error';

            if ($status === 'ok') {
                $lowerName = strtolower($data['name']);
                $isDuplicate = false;
                if (isset($seenPhones[$data['phone']]) || isset($seenNames[$lowerName])) {
                    $isDuplicate = true;
                } elseif (StaffRepository::phoneExists($data['phone']) || StaffRepository::nameExists($data['name'])) {
                    $isDuplicate = true;
                }

                if ($isDuplicate) {
                    $status = 'duplicate';
                    $errors = ['A staff member with this name or phone number already exists.'];
                } else {
                    $seenPhones[$data['phone']] = true;
                    $seenNames[$lowerName] = true;
                    $valid[] = ['row' => $rowNumber, 'data' => $data];
                }
            }

            $rows[] = [
                'row' => $rowNumber,
                'name' => $data['name'],
                'title' => $data['title'],
                'branch' => $data['branch'],
                'phone' => $data['phone'],
                'status' => $status,
                'errors' => $errors,
            ];
        }

        fclose($handle);

        $duplicates = count(array_filter($rows, static fn (array $row): bool => $row['status'] === 'duplicate'));
        $errorsCount = count(array_filter($rows, static fn (array $row): bool => $row['status'] === 'error'));

        return [
            'rows' => $rows,
            'valid' => $valid,
            'summary' => [
                'total' => count($rows),
                'valid' => count($valid),
                'duplicates' => $duplicates,
                'errors' => $errorsCount,
            ],
        ];
    }

    /**
     * Insert the valid rows from a stored preview.
     *
     * @param list<array{row:int,data:array<string,mixed>}> $validRows
     * @return array{created:int,skipped:int,errors:list<array{row:int,message:string}>}
     */
    public static function commit(array $validRows): array
    {
        $created = 0;
        $skipped = 0;
        $errors = [];

        foreach ($validRows as $entry) {
            $data = $entry['data'];
            $row = (int) $entry['row'];

            if (StaffRepository::phoneExists((string) $data['phone']) || StaffRepository::nameExists((string) $data['name'])) {
                $skipped++;
                continue;
            }

            try {
                StaffRepository::create($data);
                $created++;
            } catch (\Throwable $exception) {
                ErrorHandler::log($exception);
                $errors[] = ['row' => $row, 'message' => 'Could not create this row.'];
            }
        }

        return ['created' => $created, 'skipped' => $skipped, 'errors' => $errors];
    }
}
