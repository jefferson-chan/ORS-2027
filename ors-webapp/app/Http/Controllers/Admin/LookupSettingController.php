<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HomeAnnouncement;
use App\Models\LookupSetting;
use App\Services\SpreadsheetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LookupSettingController extends Controller
{
    public function __construct(private SpreadsheetService $spreadsheets) {}

    public function index(): View
    {
        return view('admin.settings', [
            'announcement' => HomeAnnouncement::current(),
            'settings' => LookupSetting::query()
                ->orderBy('category')
                ->orderBy('sort_order')
                ->orderBy('code')
                ->get()
                ->groupBy('category'),
        ]);
    }

    public function template(string $category): StreamedResponse
    {
        $definition = $this->categoryDefinition($category);

        if (in_array($category, ['pap', 'uacs'], true)) {
            return $this->spreadsheets->download([$definition['headers']], strtoupper($category).'_Template.xlsx', ['A']);
        }

        return response()->streamDownload(function () use ($definition): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new \RuntimeException('Unable to open the CSV output stream.');
            }

            if (fwrite($output, "\xEF\xBB\xBF") === false) {
                throw new \RuntimeException('Unable to write the CSV template.');
            }
            if (fputcsv($output, $definition['headers'], ',', '"', '', "\r\n") === false) {
                throw new \RuntimeException('Unable to write the CSV template.');
            }
            fclose($output);
        }, $definition['filename'], [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function import(Request $request, string $category): RedirectResponse
    {
        $definition = $this->categoryDefinition($category);
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:5120'],
        ]);

        $rows = [];
        $errors = [];
        $seenCodes = [];
        $rowNumber = 0;
        $headerMap = [];
        foreach ($this->spreadsheets->rows($request->file('file'), in_array($category, ['pap', 'uacs'], true) ? ['code'] : []) as $columns) {
            $rowNumber++;
            if ($rowNumber === 1) {
                $headers = $columns;
                $headerMap = [];
                foreach ($headers as $index => $header) {
                    $normalized = strtolower(trim(ltrim((string) $header, "\xEF\xBB\xBF")));
                    if ($normalized !== '') {
                        if (array_key_exists($normalized, $headerMap)) {
                            throw ValidationException::withMessages(['file' => "The spreadsheet contains a duplicate column: {$header}."]);
                        }
                        $headerMap[$normalized] = $index;
                    }
                }

                $missingHeaders = array_values(array_filter(
                    $definition['headers'],
                    fn (string $header): bool => ! array_key_exists(strtolower($header), $headerMap),
                ));
                if ($missingHeaders !== []) {
                    throw ValidationException::withMessages([
                        'file' => 'Missing spreadsheet columns: '.implode(', ', $missingHeaders).'.',
                    ]);
                }

                continue;
            }
            if (count(array_filter($columns, static fn ($value): bool => trim((string) $value) !== '')) === 0) {
                continue;
            }

            $value = static function (string $header) use ($columns, $headerMap): string {
                return trim((string) ($columns[$headerMap[strtolower($header)]] ?? ''));
            };
            $row = [
                'code' => $value($definition['headers'][0]),
                'label' => $value($definition['headers'][1]),
                'sub_value' => $definition['hasOfficeFields'] ? $value($definition['headers'][2]) : '',
                'incharge' => $definition['hasOfficeFields'] ? $value($definition['headers'][3]) : '',
            ];
            $validator = Validator::make($row, [
                'code' => array_merge(['required', 'string', 'max:150'], in_array($category, ['pap', 'uacs'], true) ? [SpreadsheetService::codeRule()] : []),
                'label' => ['required', 'string', 'max:255'],
                'sub_value' => ['nullable', 'string', 'max:255'],
                'incharge' => ['nullable', 'string', 'max:255'],
            ]);

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $error) {
                    $errors[] = "Row {$rowNumber}: {$error}";
                }

                continue;
            }

            if (isset($seenCodes[$row['code']])) {
                $errors[] = "Row {$rowNumber}: duplicate code '{$row['code']}'.";

                continue;
            }

            $seenCodes[$row['code']] = true;
            $rows[] = $row;
        }
        if ($rows === [] && $errors === []) {
            $errors[] = 'The uploaded spreadsheet contains no data rows.';
        }
        if ($errors !== []) {
            throw ValidationException::withMessages(['file' => implode(' ', $errors)]);
        }

        DB::transaction(function () use ($rows, $category): void {
            foreach ($rows as $sortOrder => $row) {
                LookupSetting::query()->updateOrCreate(
                    ['category' => $category, 'code' => $row['code']],
                    [
                        'label' => $row['label'],
                        'sub_value' => $row['sub_value'],
                        'incharge' => $row['incharge'],
                        'is_active' => true,
                        'sort_order' => $sortOrder,
                    ],
                );
            }
        });

        return redirect()->route('admin.settings.index')
            ->with('success', count($rows).' '.$definition['title'].' imported. Existing matching codes were updated.');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', Rule::in(['office', 'rc', 'pap', 'uacs'])],
            'code' => array_merge([Rule::requiredIf(in_array($request->input('category'), ['office', 'rc', 'pap', 'uacs'], true)), 'nullable', 'string', 'max:150'], in_array($request->input('category'), ['pap', 'uacs'], true) ? [SpreadsheetService::codeRule()] : []),
            'label' => ['required', 'string', 'max:255'],
            'sub_value' => ['nullable', 'string', 'max:255'],
            'incharge' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        LookupSetting::create([
            ...$validated,
            'code' => trim((string) ($validated['code'] ?? '')),
            'sub_value' => trim((string) ($validated['sub_value'] ?? '')),
            'incharge' => trim((string) ($validated['incharge'] ?? '')),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => true,
        ]);

        return redirect()->route('admin.settings.index')->with('success', 'Lookup setting added.');
    }

    public function update(Request $request, LookupSetting $setting): RedirectResponse
    {
        $validated = $request->validate([
            'code' => array_merge(['nullable', 'string', 'max:150'], in_array($setting->category, ['pap', 'uacs'], true) ? [SpreadsheetService::codeRule()] : []),
            'label' => ['required', 'string', 'max:255'],
            'sub_value' => ['nullable', 'string', 'max:255'],
            'incharge' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['required', 'boolean'],
        ]);

        $setting->update([
            ...$validated,
            'code' => trim((string) ($validated['code'] ?? '')),
            'sub_value' => trim((string) ($validated['sub_value'] ?? '')),
            'incharge' => trim((string) ($validated['incharge'] ?? '')),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => (bool) $validated['is_active'],
        ]);

        return redirect()->route('admin.settings.index')->with('success', 'Lookup setting updated.');
    }

    public function destroy(LookupSetting $setting): RedirectResponse
    {
        $setting->delete();

        return redirect()->route('admin.settings.index')->with('success', 'Lookup setting deleted.');
    }

    /**
     * @return array{title: string, headers: array<int, string>, filename: string, hasOfficeFields: bool}
     */
    private function categoryDefinition(string $category): array
    {
        $hasOfficeFields = in_array($category, ['office', 'rc'], true);
        $definitions = [
            'office' => ['title' => 'Office directory', 'headers' => ['RCAcr', 'RCDescription', 'RCCode2', 'Incharge']],
            'rc' => ['title' => 'Legacy RC mappings', 'headers' => ['RCAcr', 'RCDescription', 'RCCode2', 'Incharge']],
            'pap' => ['title' => 'MFO/PAP values', 'headers' => ['Code', 'Name']],
            'uacs' => ['title' => 'UACS object codes', 'headers' => ['Code', 'Name']],
        ];

        abort_unless(isset($definitions[$category]), 404);

        return [
            ...$definitions[$category],
            'filename' => strtoupper($category).'_Template.csv',
            'hasOfficeFields' => $hasOfficeFields,
        ];
    }
}
