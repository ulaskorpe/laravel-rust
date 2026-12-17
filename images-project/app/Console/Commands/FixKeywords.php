<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Keyword;
use Illuminate\Support\Facades\DB;

class FixKeywords extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:fix-keywords {customer_id : Customer ID to copy keywords for}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fix keywords: Copy customer_id=1 keywords to given customer_id and remove orphaned keywordables records';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $targetCustomerId = (int) $this->argument('customer_id');

        if ($targetCustomerId <= 0) {
            $this->error('Geçerli bir customer_id giriniz.');
            return 1;
        }

        $this->info("Başlıyor: customer_id={$targetCustomerId}");

        // 1. customer_id = 1 olan keywords'leri verilen customer_id için oluştur
        $this->info('1. Adım: customer_id=1 olan keywords\'leri kopyalıyor...');
        $this->copyKeywordsFromCustomer1($targetCustomerId);

        // 2. keywordables tablosunu tara, silinmiş keyword'ler varsa kayıtları sil
        $this->info('2. Adım: Silinmiş keyword\'lere ait keywordables kayıtlarını temizliyor...');
        $this->cleanOrphanedKeywordables();

        $this->info('İşlem tamamlandı!');
        return 0;
    }

    /**
     * Copy keywords from customer_id=1 to target customer_id
     */
    private function copyKeywordsFromCustomer1(int $targetCustomerId): void
    {
        // customer_id = 1 olan keywords'leri al
        $sourceKeywords = Keyword::where('customer_id', 6)->get();

        if ($sourceKeywords->isEmpty()) {
            $this->warn('customer_id=1 için keyword bulunamadı.');
            return;
        }

        $this->info("Toplam {$sourceKeywords->count()} keyword bulundu.");

        $created = 0;
        $skipped = 0;

        foreach ($sourceKeywords as $sourceKeyword) {
            // Aynı isimde ve customer_id'de keyword var mı kontrol et
            $existing = Keyword::where('customer_id', $targetCustomerId)
                ->where('name', $sourceKeyword->name)
                ->first();

            if ($existing) {
                $skipped++;
                continue;
            }

            // Yeni keyword oluştur
            Keyword::create([
                'name' => $sourceKeyword->name,
                'slug' => $sourceKeyword->slug,
                'approved' => $sourceKeyword->approved ?? 1,
                'customer_id' => $targetCustomerId,
            ]);

            $created++;
        }

        $this->info("✓ {$created} keyword oluşturuldu, {$skipped} keyword atlandı (zaten mevcut).");
    }

    /**
     * Remove keywordables records for deleted keywords
     */
    private function cleanOrphanedKeywordables(): void
    {
        // keywordables tablosundaki tüm keyword_id'leri al
        $keywordIds = DB::table('keywordables')
            ->distinct()
            ->pluck('keyword_id')
            ->toArray();

        if (empty($keywordIds)) {
            $this->info('keywordables tablosunda kayıt bulunamadı.');
            return;
        }

        // Hangi keyword_id'ler keywords tablosunda yok?
        $existingKeywordIds = Keyword::whereIn('id', $keywordIds)
            ->pluck('id')
            ->toArray();

        $orphanedKeywordIds = array_diff($keywordIds, $existingKeywordIds);

        if (empty($orphanedKeywordIds)) {
            $this->info('Silinmiş keyword\'e ait kayıt bulunamadı.');
            return;
        }

        // Silinmiş keyword'lere ait keywordables kayıtlarını sil
        $deleted = DB::table('keywordables')
            ->whereIn('keyword_id', $orphanedKeywordIds)
            ->delete();

        $this->info("✓ {$deleted} adet silinmiş keyword'e ait keywordables kaydı silindi.");
        $this->info("  Silinen keyword_id'ler: " . implode(', ', $orphanedKeywordIds));
    }
}
