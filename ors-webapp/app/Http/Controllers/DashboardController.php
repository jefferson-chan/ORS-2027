<?php

namespace App\Http\Controllers;

use App\Models\OrsRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $query = $this->filteredRecords($filters);
        $summary = (clone $query)
            ->selectRaw('COUNT(*) as transaction_count, COALESCE(SUM(amount), 0) as total_amount')
            ->first();

        return view('dashboard', [
            'records' => $query->orderByDesc('date_created')->orderByDesc('id')->paginate(25)->withQueryString(),
            'summary' => $summary,
            'filters' => $filters,
            'offices' => $this->filterOptions('office'),
            'paps' => $this->filterOptions('pap'),
            'documentTypes' => $this->filterOptions('transaction_type'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $query = $this->filteredRecords($filters);
        $summary = (clone $query)
            ->selectRaw('COUNT(*) as transaction_count, COALESCE(SUM(amount), 0) as total_amount')
            ->first();
        $records = $query->orderBy('date_created')->orderBy('id')->get();
        $headers = [
            'ORS No.', 'Payee', 'Office', 'RC Code', 'Document Type', 'Particulars',
            'PAP', 'Object Code', 'Amount', 'Activity Code', 'Serial No.', 'Fund Cluster', 'Date Created',
        ];
        $columns = [
            'id_no', 'payee', 'office', 'rc_code', 'transaction_type', 'particulars',
            'pap', 'object_code', 'amount', 'activity_code', 'serial_no', 'fund_cluster', 'date_created',
        ];

        return response()->streamDownload(function () use ($filters, $summary, $records, $headers, $columns): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new \RuntimeException('Unable to open the CSV output stream.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Transactional Documents Summary']);
            fputcsv($output, ['Transactions', (int) $summary->transaction_count]);
            fputcsv($output, ['Total Amount', number_format((float) $summary->total_amount, 2, '.', '')]);
            fputcsv($output, ['Office Filter', $filters['office'] ?? 'All Offices']);
            fputcsv($output, ['PAP Filter', $filters['pap'] ?? 'All PAPs']);
            fputcsv($output, ['Document Type Filter', $filters['document_type'] ?? 'All Document Types']);
            fputcsv($output, ['']);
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
        }, 'Transactional_Documents_'.now()->format('Ymd_His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'office' => ['nullable', 'string', 'max:255'],
            'pap' => ['nullable', 'string', 'max:255'],
            'document_type' => ['nullable', 'string', 'max:150'],
        ]);
    }

    private function filteredRecords(array $filters): Builder
    {
        return OrsRecord::query()
            ->when(filled($filters['office'] ?? null), fn (Builder $query) => $query->where('office', $filters['office']))
            ->when(filled($filters['pap'] ?? null), fn (Builder $query) => $query->where('pap', $filters['pap']))
            ->when(filled($filters['document_type'] ?? null), fn (Builder $query) => $query->where('transaction_type', $filters['document_type']));
    }

    private function filterOptions(string $column): Collection
    {
        return OrsRecord::query()
            ->whereNotNull($column)
            ->where($column, '<>', '')
            ->distinct()
            ->orderBy($column)
            ->pluck($column);
    }
}
