<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * The value of one content-type field on a content record.
 * field_id is the uuid stored on that field inside content_types.fields.
 */
#[Fillable([
    'content_id',
    'field_id',
    'content',
])]
class ContentItem extends Model
{
    use RecordsActivity, SoftDeletes;

    /**
     * @return BelongsTo<Content, $this>
     */
    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }
}
