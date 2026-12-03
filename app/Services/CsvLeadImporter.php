<?php

namespace App\Services;

use App\Models\User;
use App\Support\ImportReport;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RuntimeException;

class CsvLeadImporter
{
    private const COLUMNS = ['name', 'email', 'phone', 'company', 'region', 'source', 'product', 'message'];

    public function __construct(private readonly LeadIntake $intake) {}

    public function import(string $path, ?User $actor = null, int $maxRows = 2000): ImportReport
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException('The uploaded file could not be opened.');
        }

        $report = new ImportReport;

        try {
            $delimiter = $this->detectDelimiter($path);
            $header = fgetcsv($handle, 0, $delimiter);

            if ($header === false || $header === [null]) {
                throw new RuntimeException('The file is empty.');
            }

            $map = $this->mapColumns($header);

            if (! in_array('name', $map, true)) {
                throw new RuntimeException('The CSV needs a "name" column. Found: '.implode(', ', array_filter($header)));
            }

            $rowNumber = 1;

            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                $rowNumber++;

                if ($this->isBlank($row)) {
                    continue;
                }

                if ($report->processed >= $maxRows) {
                    $report->truncated = true;

                    break;
                }

                $payload = [];

                foreach ($map as $index => $column) {
                    $payload[$column] = isset($row[$index]) ? trim((string) $row[$index]) : null;
                }

                $validator = Validator::make($payload, [
                    'name' => ['required', 'string', 'max:120'],
                    'email' => ['nullable', 'email', 'max:190'],
                    'phone' => ['nullable', 'string', 'max:32'],
                    'company' => ['nullable', 'string', 'max:120'],
                    'region' => ['nullable', 'string', 'max:80'],
                    'source' => ['nullable', 'string', 'max:80'],
                    'product' => ['nullable', 'string', 'max:80'],
                    'message' => ['nullable', 'string', 'max:2000'],
                ]);

                if ($validator->fails()) {
                    $report->fail($rowNumber, (string) $validator->errors()->first());

                    continue;
                }

                $report->record($rowNumber, $this->intake->intake($payload, $actor, 'csv'));
            }
        } finally {
            fclose($handle);
        }

        return $report;
    }

    private function detectDelimiter(string $path): string
    {
        $handle = fopen($path, 'rb');
        $firstLine = $handle === false ? '' : (string) fgets($handle);

        if ($handle !== false) {
            fclose($handle);
        }

        return substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
    }

    /**
     * @param  list<string|null>  $header
     * @return array<int, string>
     */
    private function mapColumns(array $header): array
    {
        $map = [];

        foreach ($header as $index => $column) {
            $key = Str::of((string) $column)
                ->replace("\xEF\xBB\xBF", '')
                ->lower()
                ->replace([' ', '-'], '_')
                ->trim()
                ->toString();

            if (in_array($key, self::COLUMNS, true)) {
                $map[$index] = $key;
            }
        }

        return $map;
    }

    /**
     * @param  list<string|null>  $row
     */
    private function isBlank(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }
}
