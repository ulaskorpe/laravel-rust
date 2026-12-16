<?php

namespace Database\Seeders;

use App\Models\Contact;
use Illuminate\Database\Seeder;
use Faker\Factory as Faker;

class ContactSeeder extends Seeder
{
    /**
     * Verilen customer_id ve website_id ile contact kayıtları üretir.
     * Aşağıdaki değişkenleri ihtiyacınıza göre güncelleyin.
     */
    public function run(): void
    {
        $faker = Faker::create('tr_TR');

        // Üretilecek kayıtlar için customer_id ve website_id (veritabanınızdaki geçerli id'leri kullanın)
        $customerId = 7;
        $websiteId = 7;
        $count = 15;

        for ($i = 0; $i < $count; $i++) {
            Contact::create([
                'customer_id'   => $customerId,
                'website_id'    => $websiteId,
                'name_surname'  => $faker->name,
                'phone'         => $faker->phoneNumber,
                'email'         => $faker->unique()->safeEmail,
                'message'       => $faker->realText(200),
                'is_read'       => $faker->boolean(30),
                'template_id'   => 0,
                'reply_subject' => null,
                'reply_text'    => null,
            ]);
        }
    }
}
