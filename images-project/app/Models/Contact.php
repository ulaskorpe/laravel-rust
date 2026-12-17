<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Contact extends Model
{
    use HasFactory;
    protected $table = 'contacts';
    protected $fillable = ['name_surname','phone','email','message','is_read','template_id','reply_text','reply_subject','customer_id','website_id'];




    public function template()
    {
        return $this->belongsTo(Post::class, 'template_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function website()
    {
        return $this->belongsTo(WebSite::class, 'website_id');
    }

}
