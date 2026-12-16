<?php

namespace App\Http\Controllers;

use App\Models\OrsRecord;
use App\Services\OrsLookupService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrsRecordController extends Controller
{
    public function __construct(private OrsLookupService $lookups) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $lookups = $this->lookups->data();

        $records = OrsRecord::query()
            ->where('email', $request->user()->email)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('id_no', 'like', "%{$search}%")
                        ->orWhere('payee', 'like', "%{$search}%")
                        ->orWhere('office', 'like', "%{$search}%")
                        ->orWhere('rc_code', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('ors.index', [
            'records' => $records,
            'search' => $search,
            'submissionId' => (string) Str::uuid(),
            'savedRecord' => $request->session()->get('savedRecordId')
                ? OrsRecord::query()
                    ->where('email', $request->user()->email)
                    ->find($request->session()->get('savedRecordId'))
                : null,
            'lookups' => $lookups,
        ]);
    }

    public function print(OrsRecord $record, ?string $type = 'ors'): View
    {
        $lookups = $this->lookups->data();

        return view('ors.print', [
            'record' => $record,
            'type' => $type ?: 'ors',
            'rcLookup' => $lookups['rc'],
            'checklistRequirements' => $this->lookups->requirementsFor($record->transaction_type),
        ]);
    }

    public function gass(Request $request): View
    {
        $records = OrsRecord::query()
            ->where('id_no', 'like', 'GASS-%')
            ->orderByDesc('id')
            ->get();
        $uploadRecordIds = $request->session()->get('gassPrintRecordIds', []);
        $uploadBatchRecords = is_array($uploadRecordIds)
            ? $records->whereIn('id', $uploadRecordIds)->values()
            : collect();
        $lookups = $this->lookups->data();
        $checklistRequirements = $records->mapWithKeys(fn (OrsRecord $record): array => [
            $record->getKey() => $this->lookups->requirementsFor($record->transaction_type),
        ]);

        return view('ors.gass', [
            'records' => $records,
            'uploadBatchRecords' => $uploadBatchRecords,
            'printRecords' => $request->boolean('printChecklists') ? $uploadBatchRecords : collect(),
            'printChecklists' => $request->boolean('printChecklists'),
            'checklistRequirements' => $checklistRequirements,
            'lookupMessage' => $lookups['available'] ? null : $lookups['message'],
        ]);
    }

    public function gassTemplate(): StreamedResponse
    {
        $headers = [
            'Payee', 'RC Code', 'Office', 'Particulars', 'MFO/PAP', 'UACS Code',
            'Amount', 'Activity Code', 'Head Incharge', 'Head Position',
            'Budget Chief', 'Designation', 'Serial No', 'Fund Cluster',
            'Transaction Type', 'Allotment Type', 'Expense Class',
        ];
        $sample = [
            'JUAN DELA CRUZ', 'FS-GASS', '', 'Payment for GASS Subsidy',
            '310400100018000', '5021499000', '50000.00', 'ACT-2026-01',
            'DIRECTOR NAME', 'Director IV', 'BUDGET CHIEF NAME',
            'Chief Administrative Officer', '02-101101-2026-00-000000',
            '01101101', 'Subsidy', 'CURRENT', 'MOOE',
        ];

        return response()->streamDownload(function () use ($headers, $sample): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new \RuntimeException('Unable to open the CSV output stream.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            $writeRow = static function (array $row, bool $protectNumericCodes = false) use ($output): void {
                $cells = array_map(static function (string $value, int $index) use ($protectNumericCodes): string {
                    if ($protectNumericCodes && in_array($index, [4, 5, 13], true) && $value !== '') {
                        $value = '="'.$value.'"';
                    }

                    return '"'.str_replace('"', '""', $value).'"';
                }, $row, array_keys($row));

                if (fwrite($output, implode(',', $cells)."\r\n") === false) {
                    throw new \RuntimeException('Unable to write the GASS CSV template.');
                }
            };

            $writeRow($headers);
            $writeRow($sample, true);
            fclose($output);
        }, 'GASS_ORS_Template.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function importGass(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        if ($handle === false) {
            throw new \RuntimeException('Unable to read the uploaded CSV file.');
        }

        try {
            if (fread($handle, 3) !== "\xEF\xBB\xBF" && fseek($handle, 0) !== 0) {
                throw new \RuntimeException('Unable to rewind the uploaded CSV file.');
            }

            $headers = fgetcsv($handle);
            if (! is_array($headers)) {
                throw ValidationException::withMessages(['file' => 'The uploaded CSV is empty.']);
            }

            $headerMap = [];
            foreach ($headers as $index => $header) {
                $normalized = strtolower(trim(ltrim((string) $header, "\xEF\xBB\xBF")));
                if ($normalized !== '') {
                    $headerMap[$normalized] = $index;
                }
            }

            $requiredHeaders = [
                'payee', 'rc code', 'office', 'particulars', 'mfo/pap', 'uacs code',
                'amount', 'activity code', 'head incharge', 'head position',
                'budget chief', 'designation', 'serial no', 'fund cluster',
                'transaction type', 'allotment type', 'expense class',
            ];
            $missingHeaders = array_values(array_diff($requiredHeaders, array_keys($headerMap)));
            if ($missingHeaders !== []) {
                throw ValidationException::withMessages([
                    'file' => 'Missing CSV columns: '.implode(', ', $missingHeaders).'.',
                ]);
            }

            $rows = [];
            $errors = [];
            $rowNumber = 1;
            while (($columns = fgetcsv($handle)) !== false) {
                $rowNumber++;
                if (count(array_filter($columns, static fn ($value) => trim((string) $value) !== '')) === 0) {
                    continue;
                }

                $value = static function (string $header) use ($columns, $headerMap): string {
                    $value = trim((string) ($columns[$headerMap[$header]] ?? ''));

                    return preg_replace('/^="(.*)"$/', '$1', $value) ?? $value;
                };
                $row = [
                    'payee' => $value('payee'),
                    'rc_code' => $value('rc code'),
                    'office' => $value('office'),
                    'particulars' => $value('particulars'),
                    'pap' => $value('mfo/pap'),
                    'object_code' => $value('uacs code'),
                    'amount' => str_replace(',', '', $value('amount')),
                    'activity_code' => $value('activity code'),
                    'head_incharge' => $value('head incharge'),
                    'head_position' => $value('head position'),
                    'budget_chief' => $value('budget chief'),
                    'designation' => $value('designation'),
                    'serial_no' => $value('serial no'),
                    'fund_cluster' => $value('fund cluster'),
                    'transaction_type' => $value('transaction type'),
                    'allotment_class' => $value('allotment type'),
                    'expense_class' => $value('expense class'),
                ];
                $validator = Validator::make($row, [
                    'payee' => ['required', 'string', 'max:255'],
                    'rc_code' => ['required', 'string', 'max:100'],
                    'office' => ['required', 'string', 'max:255'],
                    'particulars' => ['required', 'string', 'max:10000'],
                    'pap' => ['required', 'string', 'max:255'],
                    'object_code' => ['nullable', 'string', 'max:100'],
                    'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999999.99'],
                    'activity_code' => ['required', 'string', 'max:100'],
                    'head_incharge' => ['required', 'string', 'max:255'],
                    'head_position' => ['required', 'string', 'max:255'],
                    'budget_chief' => ['required', 'string', 'max:255'],
                    'designation' => ['required', 'string', 'max:255'],
                    'serial_no' => ['nullable', 'string', 'max:100'],
                    'fund_cluster' => ['nullable', 'string', 'max:100'],
                    'transaction_type' => ['nullable', 'string', 'max:150'],
                    'allotment_class' => ['nullable', 'string', 'max:100'],
                    'expense_class' => ['nullable', 'string', 'max:100'],
                ]);

                if ($validator->fails()) {
                    foreach ($validator->errors()->all() as $message) {
                        $errors[] = "CSV row {$rowNumber}: {$message}";
                    }

                    continue;
                }

                $rows[] = $validator->validated();
                if (count($rows) > 500) {
                    throw ValidationException::withMessages(['file' => 'Upload no more than 500 records at a time.']);
                }
            }
        } finally {
            fclose($handle);
        }

        if (! empty($errors)) {
            throw ValidationException::withMessages(['file' => $errors]);
        }
        if ($rows === []) {
            throw ValidationException::withMessages(['file' => 'The uploaded CSV contains no data rows.']);
        }

        $encoderEmail = (string) $request->user()->email;
        $recordIds = DB::transaction(function () use ($rows, $encoderEmail): array {
            $recordIds = [];

            foreach ($rows as $row) {
                $record = OrsRecord::create([
                    ...$row,
                    'date_created' => now(),
                    'email' => $encoderEmail,
                    'submission_id' => (string) Str::uuid(),
                    'id_no' => $this->temporaryIdNo(),
                ]);
                $record->update([
                    'id_no' => 'GASS-'.str_pad((string) $record->getKey(), 5, '0', STR_PAD_LEFT),
                ]);
                $recordIds[] = $record->getKey();
            }

            return $recordIds;
        });

        $request->session()->put('gassPrintRecordIds', $recordIds);

        return redirect()
            ->route('ors.gass', ['printChecklists' => 1])
            ->with('success', 'Uploaded '.count($rows).' GASS records.');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'submission_id' => ['required', 'uuid'],
            'payee' => ['required', 'string', 'max:255'],
            'office' => ['required', 'string', 'max:255'],
            'rc_code' => ['required', 'string', 'max:100'],
            'particulars' => ['required', 'string', 'max:10000'],
            'pap' => ['required', 'string', 'max:255'],
            'object_code' => ['nullable', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999999.99'],
            'activity_code' => ['required', 'string', 'max:100'],
            'head_incharge' => ['required', 'string', 'max:255'],
            'head_position' => ['required', 'string', 'max:255'],
            'budget_chief' => ['required', 'string', 'max:255'],
            'designation' => ['required', 'string', 'max:255'],
            'serial_no' => ['nullable', 'string', 'max:100'],
            'fund_cluster' => ['nullable', 'string', 'max:100'],
            'transaction_type' => ['nullable', 'string', 'max:150'],
            'allotment_class' => ['nullable', 'string', 'max:100'],
            'expense_class' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $encoderEmail = (string) $request->user()->email;
            $record = DB::transaction(function () use ($validated, $encoderEmail) {
                $existing = OrsRecord::where('submission_id', $validated['submission_id'])->first();
                if ($existing) {
                    return $existing;
                }

                $record = OrsRecord::create([
                    ...$validated,
                    'email' => $encoderEmail,
                    'id_no' => $this->temporaryIdNo(),
                    'date_created' => now(),
                ]);

                $record->update([
                    'id_no' => 'ORS-'.str_pad((string) $record->getKey(), 5, '0', STR_PAD_LEFT),
                ]);

                return $record;
            });
        } catch (QueryException $exception) {
            $record = OrsRecord::where('submission_id', $validated['submission_id'])->first();
            if (! $record) {
                throw $exception;
            }
        }

        return redirect()
            ->route('ors.index')
            ->with('savedRecordId', $record->getKey())
            ->with('success', 'Saved ORS record '.$record->id_no.'.');
    }

    private function temporaryIdNo(): string
    {
        do {
            $idNo = 'TMP'.Str::upper(Str::random(13));
        } while (OrsRecord::where('id_no', $idNo)->exists());

        return $idNo;
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'office' => ['nullable', 'string', 'max:255'],
            'pap' => ['nullable', 'string', 'max:255'],
        ]);

        $office = trim((string) ($filters['office'] ?? ''));
        $pap = trim((string) ($filters['pap'] ?? ''));
        $query = OrsRecord::query()->orderBy('id');

        if ($office !== '') {
            $query->where(function ($query) use ($office) {
                $query->where('office', 'like', "%{$office}%")
                    ->orWhere('rc_code', 'like', "%{$office}%");
            });
        }

        if ($pap !== '') {
            $query->where(function ($query) use ($pap) {
                $query->where('pap', 'like', "%{$pap}%")
                    ->orWhere('object_code', 'like', "%{$pap}%");
            });
        }

        $records = $query->get();
        $headers = [
            'ID no.', 'PAYEE', 'OFFICE', 'RC CODE', 'PARTICULARS', 'PAP',
            'OBJECT CODE', 'AMOUNT', 'ACTIVITY CODE', 'HEAD INCHARGE',
            'DATE CREATED', 'HEAD POSITION', 'BUDGET CHIEF', 'DESIGNATION',
            'SerialNo', 'Fundcluster', 'Type of Transaction', 'Allotment Class',
            'Expense Class', 'Email',
        ];
        $columns = [
            'id_no', 'payee', 'office', 'rc_code', 'particulars', 'pap',
            'object_code', 'amount', 'activity_code', 'head_incharge',
            'date_created', 'head_position', 'budget_chief', 'designation',
            'serial_no', 'fund_cluster', 'transaction_type', 'allotment_class',
            'expense_class', 'email',
        ];

        return response()->streamDownload(function () use ($records, $headers, $columns) {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new \RuntimeException('Unable to open the CSV output stream.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $headers);

            foreach ($records as $record) {
                $row = [];
                foreach ($columns as $column) {
                    $value = $record->{$column};
                    if ($value instanceof \DateTimeInterface) {
                        $value = $value->format('Y-m-d H:i:s');
                    }
                    $value = (string) ($value ?? '');
                    if (preg_match('/^[\s]*[=+\-@]/u', $value) === 1) {
                        $value = "'".$value;
                    }
                    $row[] = $value;
                }

                fputcsv($output, $row);
            }

            fclose($output);
        }, 'ORS_Records_'.now()->format('Ymd_His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
