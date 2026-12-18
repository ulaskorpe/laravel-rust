<?php

namespace App\Models;

use Database\Factories\CounterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['company_id', 'website_id', 'ip_address', 'country', 'city', 'count', 'date'])]
class Counter extends Model
{
    /** @use HasFactory<CounterFactory> */
    use HasFactory;

    protected $connection = 'counters';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'count' => 'integer',
            'date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<WebSite, $this>
     */
    public function website(): BelongsTo
    {
        return $this->belongsTo(WebSite::class);
    }
}
