<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrsChecklist extends Model
{
    protected $fillable = [
        'transaction_type',
        'requirements',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'requirements' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return array<int, array{name: string, docs: array<int, string>}>
     */
    public static function lookupOptions(): array
    {
        return static::query()
            ->where('is_active', true)
            ->orderBy('transaction_type')
            ->get()
            ->map(static fn (self $checklist): array => [
                'name' => $checklist->transaction_type,
                'docs' => $checklist->requirements ?? [],
            ])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public static function requirementsFor(?string $transactionType): array
    {
        $transactionType = mb_strtolower(trim((string) $transactionType));
        if ($transactionType === '') {
            return [];
        }

        $requirements = static::query()
            ->whereRaw('LOWER(transaction_type) = ?', [$transactionType])
            ->value('requirements');

        return is_array($requirements) ? $requirements : [];
    }
}
