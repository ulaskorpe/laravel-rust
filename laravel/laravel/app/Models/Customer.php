<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Suspendable;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name'])]
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory, RecordsActivity, SoftDeletes, Suspendable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'suspended' => 'datetime',
        ];
    }

    /**
     * @return HasMany<Company, $this>
     */
    public function companies(): HasMany
    {
        return $this->hasMany(Company::class);
    }

    /**
     * @return HasManyThrough<User, Company, $this>
     */
    public function users(): HasManyThrough
    {
        return $this->hasManyThrough(User::class, Company::class);
    }
}
