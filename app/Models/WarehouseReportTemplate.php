<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A named set of warehouse report columns saved by one user.
 */
class WarehouseReportTemplate extends Model
{
    protected $fillable = ['user_id', 'name', 'columns'];

    protected function casts(): array
    {
        return [
            'columns' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
