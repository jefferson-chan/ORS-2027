<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrsChecklist;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrsChecklistController extends Controller
{
    public function index(): View
    {
        return view('admin.checklists', [
            'checklists' => OrsChecklist::query()
                ->orderBy('transaction_type')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->trimTransactionType($request);
        $validated = $request->validate([
            'transaction_type' => ['required', 'string', 'max:150'],
            'requirements' => ['nullable', 'string', 'max:10000'],
        ]);
        $this->ensureUniqueTransactionType($validated['transaction_type']);

        OrsChecklist::create([
            'transaction_type' => $validated['transaction_type'],
            'requirements' => $this->parseRequirements($validated['requirements'] ?? null),
            'is_active' => true,
        ]);

        return redirect()->route('admin.checklists.index')->with('success', 'Checklist added.');
    }

    public function update(Request $request, OrsChecklist $checklist): RedirectResponse
    {
        $this->trimTransactionType($request);
        $validated = $request->validate([
            'transaction_type' => ['required', 'string', 'max:150'],
            'requirements' => ['nullable', 'string', 'max:10000'],
            'is_active' => ['required', 'boolean'],
        ]);
        $this->ensureUniqueTransactionType($validated['transaction_type'], $checklist);

        $checklist->update([
            'transaction_type' => $validated['transaction_type'],
            'requirements' => $this->parseRequirements($validated['requirements'] ?? null),
            'is_active' => (bool) $validated['is_active'],
        ]);

        return redirect()->route('admin.checklists.index')->with('success', 'Checklist updated.');
    }

    private function trimTransactionType(Request $request): void
    {
        $transactionType = $request->input('transaction_type');
        if (is_string($transactionType)) {
            $request->merge(['transaction_type' => trim($transactionType)]);
        }
    }

    private function ensureUniqueTransactionType(string $transactionType, ?OrsChecklist $except = null): void
    {
        $query = OrsChecklist::query()
            ->whereRaw('LOWER(transaction_type) = ?', [mb_strtolower($transactionType)]);

        if ($except) {
            $query->whereKeyNot($except->getKey());
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'transaction_type' => 'A checklist already exists for this transaction type.',
            ]);
        }
    }

    /**
     * @return array<int, string>
     */
    private function parseRequirements(?string $requirements): array
    {
        $items = array_values(array_filter(
            array_map('trim', preg_split('/\R/u', $requirements ?? '') ?: []),
            static fn (string $item): bool => $item !== '',
        ));

        if (count($items) > 100) {
            throw ValidationException::withMessages([
                'requirements' => 'A checklist can contain no more than 100 requirement items.',
            ]);
        }

        return $items;
    }
}
