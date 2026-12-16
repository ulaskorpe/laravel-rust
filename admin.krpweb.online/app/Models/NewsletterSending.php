<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Şablonla yapılan e-posta gönderim kayıtları (sent_ids: gönderilen newsletter id'leri)
 */
class NewsletterSending extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_id',
        'website_id',
        'template_id',
        'sent_ids',//gönderilen newsletter id'leri
        'status',
        'sending_time',
        'processed_ids'//işlenen newsletter id'leri
    ];

    protected $casts = [
        'sent_ids' => 'array',
        'processed_ids' => 'array',
        'sending_time' => 'datetime',
    ];

    /** Cron tarafından gönderilecek */
    public const STATUS_PENDING = 'pending';
    /** Gönderim duraklatıldı (beklemede) */
    public const STATUS_WAITING = 'waiting';
    /** Gönderim tamamlandı */
    public const STATUS_SENT = 'sent';

    /**
     * Müşteri ilişkisi
     */
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Web sitesi ilişkisi
     */
    public function website()
    {
        return $this->belongsTo(WebSite::class, 'website_id');
    }

    /**
     * Şablon ilişkisi
     */
    public function template()
    {
        return $this->belongsTo(NewsletterTemplate::class, 'template_id');
    }
}
