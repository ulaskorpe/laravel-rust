<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\Customer;
use App\Models\WebSite;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Faker\Factory as Faker;

class GenerateRandomUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:generate-random-user {customer_id : Customer ID} {website_id : Website ID} {count : Number of users to generate}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate random users for given customer_id and website_id';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $customerId = (int) $this->argument('customer_id');
        $websiteId = (int) $this->argument('website_id');
        $count = (int) $this->argument('count');

        if ($customerId <= 0) {
            $this->error('Geçerli bir customer_id giriniz.');
            return 1;
        }

        if ($websiteId <= 0) {
            $this->error('Geçerli bir website_id giriniz.');
            return 1;
        }

        if ($count <= 0) {
            $this->error('Geçerli bir sayı giriniz (1 veya daha fazla).');
            return 1;
        }

        // Customer ve Website kontrolü
        $customer = Customer::find($customerId);
        if (!$customer) {
            $this->error("Customer ID {$customerId} bulunamadı.");
            return 1;
        }

        $website = WebSite::find($websiteId);
        if (!$website) {
            $this->error("Website ID {$websiteId} bulunamadı.");
            return 1;
        }

        // Website'nin customer'a ait olduğunu kontrol et
        if ($website->customer_id != $customerId) {
            $this->error("Website ID {$websiteId}, Customer ID {$customerId}'ye ait değil.");
            return 1;
        }

        $this->info("Başlıyor: customer_id={$customerId}, website_id={$websiteId}, count={$count}");
        $this->info("Customer: {$customer->name}");
        $this->info("Website: {$website->domain}");

        // Faker instance oluştur (Türkçe locale)
        $faker = Faker::create('tr_TR');

        $created = 0;
        $errors = 0;

        for ($i = 1; $i <= $count; $i++) {
            try {
                $user = $this->createRandomUser($faker, $customerId, $websiteId);
                $created++;
                $this->info("✓ [{$i}/{$count}] User oluşturuldu: {$user->name} ({$user->email})");
            } catch (\Exception $e) {
                $errors++;
                $this->error("✗ [{$i}/{$count}] Hata: " . $e->getMessage());
            }
        }

        $this->info("\nİşlem tamamlandı!");
        $this->info("✓ {$created} user oluşturuldu");
        if ($errors > 0) {
            $this->warn("✗ {$errors} hata oluştu");
        }

        return 0;
    }

    /**
     * Create a random user
     */
    private function createRandomUser($faker, int $customerId, int $websiteId): User
    {
        // Faker ile random name oluştur
        $name = $faker->name();

        // Unique email oluştur
        $email = $this->generateUniqueEmail($faker, $customerId, $websiteId);

        // Unique username oluştur
        $username = $this->generateUniqueUsername($faker);

        // Random password (Faker ile)
        $password = $faker->password(8, 20);

        // User code oluştur

        // User oluştur
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'username' => $username,
            'password' => Hash::make($password),
            'phone_number' => $faker->phoneNumber(),
            'about' => $faker->optional()->sentence(),
            'role_id' => 4, // Normal user
            'customer_id' => $customerId,
            'website_id' => $websiteId,

            'language' => 'tr',
            'email_verified_at' => now(),
        ]);

        return $user;
    }

    /**
     * Generate unique email
     */
    private function generateUniqueEmail($faker, int $customerId, int $websiteId): string
    {
        do {
            // Faker ile email oluştur, unique olması için customer_id ve website_id ekle
            $baseEmail = $faker->unique()->safeEmail();
            $email = "user_{$customerId}_{$websiteId}_" . $baseEmail;
            $exists = User::where('email', $email)->exists();
        } while ($exists);

        return $email;
    }

    /**
     * Generate unique username
     */
    private function generateUniqueUsername($faker): ?string
    {
        do {
            // Faker ile username oluştur
            $username = $faker->unique()->userName();
            $exists = User::where('username', $username)->exists();
        } while ($exists);

        return $username;
    }

    /**
     * Generate unique user code
     */
    private function generateUserCode(): int
    {
        do {
            $code = random_int(100000, 999999);
            $exists = User::where('user_code', $code)->exists();
        } while ($exists);

        return $code;
    }
}
