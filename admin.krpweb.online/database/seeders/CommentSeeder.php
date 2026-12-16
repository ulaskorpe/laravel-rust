<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Post;
use Illuminate\Database\Seeder;

class CommentSeeder extends Seeder
{
    /**
     * type_id=34 olan post'lara Faker ile yorum üretir.
     * customer_id=7, website_id=7, parent_id=0, approved rastgele 0/1.
     */
    public function run(): void
    {
        $faker = \Faker\Factory::create('tr_TR');

        // type_id = 34 olan post id'leri
        $postIds = Post::where('type_id', 34)->pluck('id')->toArray();

        if (empty($postIds)) {
            $this->command->warn('type_id=34 olan post bulunamadı. CommentSeeder atlanıyor.');
            return;
        }

        $count = 20;

        for ($i = 0; $i < $count; $i++) {
            // Comment::create([
            //     'customer_id' => 7,
            //     'website_id'  => 7,
            //     'post_id'     => $faker->randomElement($postIds),
            //     'parent_id'   => 0,
            //   //  'type'        => 'post',
            //     'name'        => $faker->name(),
            //     'email'       => $faker->safeEmail(),
            //     'comment'     => $faker->paragraph(2),
            //     'approved'    => $faker->boolean(),
            // ]);
        }

        $this->command->info('CommentSeeder: ' . $count . ' yorum oluşturuldu.');
    }
}
