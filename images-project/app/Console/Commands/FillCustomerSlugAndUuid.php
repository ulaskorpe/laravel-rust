<?php

namespace App\Console\Commands;

use App\Models\Customer;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class FillCustomerSlugAndUuid extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'customer:fill-slug-uuid';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Tüm customer kayıtlarının slug ve uuid alanlarını doldurur';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Customer slug ve uuid doldurma işlemi başlatılıyor...');
        
        $customers = Customer::all();
        $total = $customers->count();
        
        if ($total === 0) {
            $this->warn('Hiç customer kaydı bulunamadı.');
            return 0;
        }
        
        $bar = $this->output->createProgressBar($total);
        $bar->start();
        
        $updated = 0;
        $skipped = 0;
        
        foreach ($customers as $customer) {
            $needsUpdate = false;
            
            // Slug kontrolü ve oluşturma
            if (empty($customer->slug) && !empty($customer->name)) {
                $slug = Str::slug($customer->name);
                
                // Aynı slug'a sahip başka bir customer var mı kontrol et
                $existingCustomer = Customer::where('slug', $slug)
                    ->where('id', '!=', $customer->id)
                    ->first();
                
                if ($existingCustomer) {
                    // Eğer aynı slug varsa, ID ekle
                    $slug = $slug . '-' . $customer->id;
                }
                
                $customer->slug = $slug;
                $needsUpdate = true;
            }
            
            // UUID kontrolü ve oluşturma
            if (empty($customer->uuid)) {
                $customer->uuid = (string) Str::uuid();
                $needsUpdate = true;
            }
            
            if ($needsUpdate) {
                $customer->save();
                $updated++;
            } else {
                $skipped++;
            }
            
            $bar->advance();
        }
        
        $bar->finish();
        $this->newLine();
        
        $this->info("İşlem tamamlandı!");
        $this->info("Toplam: {$total} customer");
        $this->info("Güncellenen: {$updated}");
        $this->info("Atlanan: {$skipped}");
        
        return 0;
    }
}
