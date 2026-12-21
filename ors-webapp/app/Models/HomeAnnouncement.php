<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HomeAnnouncement extends Model
{
    protected $fillable = ['announcement', 'budget_chief', 'designation', 'effectivity_date'];

    protected function casts(): array
    {
        return ['effectivity_date' => 'date'];
    }

    public static function current(): self
    {
        return self::query()->findOrFail(1);
    }
}
