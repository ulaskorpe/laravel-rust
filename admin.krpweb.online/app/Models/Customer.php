<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug','uuid',
        'customer_code',
        'company_name',
        'phone_number',
        'email',
        'nationality',
        'services',
        'banned_until',
    ];

    protected $casts = [
        'services' => 'array',
        'banned_until' => 'date',
    ];

    /**
     * Model boot metodu
     * Slug ve UUID alanlarının güncellenmesini engeller
     */
    protected static function boot()
    {
        parent::boot();

        // Updating event'inde slug ve uuid'nin değişmemesini garanti et
        static::updating(function ($customer) {
            // Eğer slug veya uuid değiştirilmeye çalışılıyorsa, eski değerleri koru
            if ($customer->isDirty('slug') && !empty($customer->getOriginal('slug'))) {
                $customer->slug = $customer->getOriginal('slug');
            }
            if ($customer->isDirty('uuid') && !empty($customer->getOriginal('uuid'))) {
                $customer->uuid = $customer->getOriginal('uuid');
            }
        });
    }

    /**
     * Müşteri verileri ilişkisi
     */
    public function customerData()
    {
        return $this->hasMany(CustomerData::class);
    }

    /**
     * Web siteleri ilişkisi
     */
    public function websites()
    {
        return $this->hasMany(WebSite::class);
    }

    /**
     * Müşteri ayarları ilişkisi
     */
    public function settings()
    {
        return $this->hasOne(CustomerSettings::class);
    }

    /**
     * Müşteriye bağlı kullanıcı ilişkisi (tek kullanıcı - ilk oluşturulan)
     */
    public function user()
    {
        return $this->hasOne(User::class, 'customer_id');
    }

    /**
     * Müşteriye bağlı tüm kullanıcılar (admin ve agent)
     */
    public function users()
    {
        return $this->hasMany(User::class, 'customer_id');
    }

    /**
     * Müşteri menüleri ilişkisi
     */
    public function menus()
    {
        return $this->hasMany(CustomerMenu::class);
    }
}
