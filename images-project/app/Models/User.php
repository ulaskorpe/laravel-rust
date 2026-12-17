<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\SoftDeletes;
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable,SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email','username','new_email',
        'phone_number',
        'password','language',
        'admin_code','shop_code',
        'email_verified_at','about','new_email',
        'avatar',
        'image',
        'banned_until',
        'remember_token','user_code' ,'role_id',
        'customer_id',
        'website_id'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',

    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'banned_until' => 'datetime',
        'password' => 'hashed',
    ];

    public function media()
    {
        return $this->hasOne(Media::class, 'user_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function website()
    {
        return $this->belongsTo(WebSite::class, 'website_id');
    }
    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'user_permission')->withPivot('value');
    }

    public function keywords()
    {
        return $this->belongsToMany(Keyword::class, 'keywordables', 'user_id', 'keyword_id');
    }

    public function comments()
    {
        return $this->hasMany(\App\Models\Comment::class, 'user_id');
    }

    public function addreses()
    {
        return $this->hasMany(\App\Models\UserAddress::class, 'user_id');
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }
    public function settings()
    {
        return $this->hasOne(UserSetting::class);
    }

    /**
     * Kullanıcının sudo rolüne sahip olup olmadığını kontrol eder
     * @return bool
     */
    public function isSudo()
    {
        return $this->role_id == 1;
    }

    public function isAdmin()
    {
        return $this->role_id == 2;
    }

    public function isAgent()
    {
        return $this->role_id == 3;
    }

    public function isUser()
    {
        return $this->role_id == 4;
    }
}
