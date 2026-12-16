<?php

namespace Database\Seeders;

use App\Models\Message;
use Illuminate\Database\Seeder;

class MessageSeeder extends Seeder
{
    /**
     * customer_id=7, website_id=7, to_user_id=45
     * from_user_id = 58|59|8 (system_message=0) veya 0 (system_message=1)
     * system_message = 0/1 rastgele, is_read = rastgele timestamp veya null
     */
    public function run(): void
    {
        $faker = \Faker\Factory::create('tr_TR');

        $fromUserIds = [58, 59, 8];
        $count = 10;

        for ($i = 0; $i < $count; $i++) {
            $systemMessage = 0 ; //(bool) $faker->boolean(50);
            $fromUserId = $systemMessage ? 0 : $faker->randomElement($fromUserIds);

            // is_read: rastgele timestamp veya null
            $isRead = $faker->boolean(50) ? $faker->dateTimeThisYear() : null;

            Message::create([
                'customer_id' => 7,
                'website_id' => 7,
                'from_user_id' =>45 ,
                'to_user_id' => $fromUserId,
                'subject' => $faker->sentence(4),
                'message' => $faker->paragraph(3),
                'system_message' => $systemMessage,
                'is_read' => $isRead,
                'from_deleted' => null,
                'to_deleted' => null,
            ]);
        }

        $this->command->info('MessageSeeder: ' . $count . ' mesaj oluşturuldu.');
    }
}
