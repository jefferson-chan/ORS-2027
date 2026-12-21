<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class SpreadsheetService
{
    /**
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, string>  $textColumns
     */
    public function download(array $rows, string $filename, array $textColumns): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows, $textColumns): void {
            $spreadsheet = new Spreadsheet;
            $sheet = $spreadsheet->getActiveSheet();

            foreach ($textColumns as $column) {
                $sheet->getStyle($column.':'.$column)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
                $sheet->getColumnDimension($column)->setWidth(25);
            }

            foreach ($rows as $rowIndex => $row) {
                foreach ($row as $columnIndex => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }
                    $column = Coordinate::stringFromColumnIndex($columnIndex + 1);
                    $type = in_array($column, $textColumns, true) || ! is_numeric($value) || is_string($value)
                        ? DataType::TYPE_STRING
                        : DataType::TYPE_NUMERIC;
                    $sheet->setCellValueExplicit($column.($rowIndex + 1), $value, $type);
                }
            }

            try {
                (new XlsxWriter($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /**
     * @param  array<int, string>  $textHeaders  Lowercase column names that must be text in XLSX.
     * @return iterable<int, array<int, mixed>>
     */
    public function rows(UploadedFile $file, array $textHeaders): iterable
    {
        if (strtolower($file->getClientOriginalExtension()) !== 'xlsx') {
            $handle = fopen($file->getRealPath(), 'r');
            if ($handle === false) {
                throw new \RuntimeException('Unable to read the uploaded CSV file.');
            }

            try {
                if (fread($handle, 3) !== "\xEF\xBB\xBF" && fseek($handle, 0) !== 0) {
                    throw new \RuntimeException('Unable to rewind the uploaded CSV file.');
                }
                while (($row = fgetcsv($handle, null, ',', '"', '')) !== false) {
                    yield $row;
                }
            } finally {
                fclose($handle);
            }

            return;
        }

        $archive = new ZipArchive;
        if ($archive->open($file->getRealPath()) !== true) {
            throw ValidationException::withMessages(['file' => 'The uploaded Excel file is invalid.']);
        }
        try {
            $size = 0;
            for ($i = 0; $i < $archive->numFiles; $i++) {
                $entry = $archive->statIndex($i);
                if ($entry === false) {
                    throw ValidationException::withMessages(['file' => 'The uploaded Excel file is invalid.']);
                }
                $size += $entry['size'];
                if ($size > 50 * 1024 * 1024 || $archive->numFiles > 1000) {
                    throw ValidationException::withMessages(['file' => 'The uploaded Excel file is too large to process.']);
                }
            }
        } finally {
            $archive->close();
        }

        $reader = new XlsxReader;
        $reader->setReadDataOnly(true);
        try {
            $sheetNames = $reader->listWorksheetNames($file->getRealPath());
            if ($sheetNames === []) {
                throw ValidationException::withMessages(['file' => 'The uploaded Excel file has no worksheets.']);
            }
            $reader->setLoadSheetsOnly($sheetNames[0]);
            $spreadsheet = $reader->load($file->getRealPath());
        } catch (ReaderException $exception) {
            throw ValidationException::withMessages(['file' => 'The uploaded Excel file is invalid.']);
        }

        try {
            $sheet = $spreadsheet->getSheet(0);
            $lastRow = $sheet->getHighestDataRow();
            $lastColumn = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());
            if ($lastRow > 10001 || $lastColumn > 128) {
                throw ValidationException::withMessages(['file' => 'The uploaded Excel file exceeds 10,000 rows or 128 columns.']);
            }

            $codeColumns = [];
            for ($row = 1; $row <= $lastRow; $row++) {
                $values = [];
                for ($column = 1; $column <= $lastColumn; $column++) {
                    $cell = $sheet->getCell([$column, $row]);
                    $value = $cell->getValue();
                    if ($row === 1 && in_array(strtolower(trim((string) $value)), $textHeaders, true)) {
                        $codeColumns[] = $column;
                    } elseif ($row > 1 && in_array($column, $codeColumns, true) && $value !== null && $value !== ''
                        && ! in_array($cell->getDataType(), [DataType::TYPE_STRING, DataType::TYPE_INLINE], true)) {
                        throw ValidationException::withMessages(['file' => "Row {$row}: PAP and object codes must be entered as text. Use the Excel template and re-enter the complete code."]);
                    }
                    $values[] = $value;
                }
                yield $values;
            }
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    public static function isScientificNotation(string $value): bool
    {
        return preg_match('/^[+-]?(?:\d+(?:\.\d*)?|\.\d+)[eE][+-]?\d+$/D', $value) === 1;
    }

    public static function codeRule(): \Closure
    {
        return static function (string $attribute, mixed $value, \Closure $fail): void {
            if (is_string($value) && self::isScientificNotation(trim($value))) {
                $fail("The {$attribute} must be the full code, not scientific notation.");
            }
        };
    }
}
