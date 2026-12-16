<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class NewsletterTemplate extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_id',
        'website_id',
        'name',
        'subject',
        'content',
    ];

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
     * Bu şablona ait gönderim kayıtları
     */
    public function sendings()
    {
        return $this->hasMany(NewsletterSending::class, 'template_id');
    }

    /**
     * Şablon metnindeki yer tutucuları değiştirir: {name} -> alıcı adı, {website} -> site alan adı
     *
     * @param string $text İçerik veya konu metni
     * @param Newsletter $newsletter Alıcı (abone) kaydı
     * @return string
     */
    public function replacePlaceholders(string $text, Newsletter $newsletter): string
    {
        $name = $newsletter->name ?? '';
        $website = $this->website ? $this->website->domain : '';
        if ($website === '' && $newsletter->relationLoaded('website') && $newsletter->website) {
            $website = $newsletter->website->domain;
        } elseif ($website === '' && $newsletter->website_id) {
            $website = (string) \App\Models\WebSite::find($newsletter->website_id)?->domain;
        }
        return str_replace(['{name}', '{website}'], [$name, $website], $text);
    }
}
