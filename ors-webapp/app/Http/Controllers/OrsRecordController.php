<?php

namespace App\Http\Controllers;

use App\Models\OrsRecord;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrsRecordController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $records = OrsRecord::query()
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
        ]);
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
            $record = DB::transaction(function () use ($validated, $request) {
                $existing = OrsRecord::where('submission_id', $validated['submission_id'])->first();
                if ($existing) {
                    return $existing;
                }

                $record = OrsRecord::create([
                    ...$validated,
                    'id_no' => null,
                    'date_created' => now(),
                    'email' => (string) $request->user()->email,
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
            ->with('success', 'Saved ORS record '.$record->id_no.'.');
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
