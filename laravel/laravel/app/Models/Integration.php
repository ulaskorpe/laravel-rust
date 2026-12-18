<?php

namespace App\Models;

use App\Enums\Channel;
use App\Enums\IntegrationProvider;
use App\Enums\IntegrationStatus;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['user_id', 'provider', 'channel', 'name', 'external_account_id', 'account_identifier', 'account_name', 'credentials', 'webhook_secret', 'status'])]
#[Hidden(['credentials', 'webhook_secret'])]
class Integration extends Model
{
    use RecordsActivity, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'provider' => IntegrationProvider::class,
            'channel' => Channel::class,
            'status' => IntegrationStatus::class,
            'credentials' => 'encrypted:array',
            'webhook_secret' => 'encrypted',
            'last_event_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Conversation, $this>
     */
    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }
}
