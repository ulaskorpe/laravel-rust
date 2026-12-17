<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\WebSiteComponent;
use Illuminate\Support\Facades\DB;

class WebSiteComponentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Tabloyu temizle
        DB::table('web_site_components')->truncate();

        // Bileşen listesi
        $components = [
            ['name' => 'Blog Modülü', 'description' => 'Blog yazıları ve içerik yönetimi'],
            ['name' => 'E-Ticaret Modülü', 'description' => 'Ürün satışı ve sepet yönetimi'],
            ['name' => 'İletişim Formu', 'description' => 'Müşteri iletişim formu'],
            ['name' => 'Haber Bülteni', 'description' => 'E-posta abonelik sistemi'],
            ['name' => 'Galeri Modülü', 'description' => 'Fotoğraf ve medya galerisi'],
            ['name' => 'Yorum Sistemi', 'description' => 'İçerik yorumları ve değerlendirmeler'],
            ['name' => 'Arama Modülü', 'description' => 'Site içi arama özelliği'],
            ['name' => 'Çoklu Dil Desteği', 'description' => 'Birden fazla dil desteği'],
            ['name' => 'SEO Modülü', 'description' => 'SEO optimizasyon araçları'],
            ['name' => 'Sosyal Medya Entegrasyonu', 'description' => 'Sosyal medya paylaşım ve bağlantıları'],
            ['name' => 'Rezervasyon Sistemi', 'description' => 'Randevu ve rezervasyon yönetimi'],
            ['name' => 'Fiyatlandırma Tabloları', 'description' => 'Fiyat ve paket gösterimi'],
            ['name' => 'Testimonial Modülü', 'description' => 'Müşteri yorumları ve referanslar'],
            ['name' => 'FAQ Modülü', 'description' => 'Sık sorulan sorular'],
            ['name' => 'Harita Entegrasyonu', 'description' => 'Google Maps entegrasyonu'],
            ['name' => 'Resim Galerisi', 'description' => 'resim içerik yönetimi'],
            ['name' => 'Video Galerisi', 'description' => 'video içerik yönetimi'],
            ['name' => 'Dosya İndirme', 'description' => 'Dosya indirme ve paylaşım sistemi'],
            ['name' => 'Etkinlik Takvimi', 'description' => 'Etkinlik ve takvim yönetimi'],
            ['name' => 'Üyelik Sistemi', 'description' => 'Kullanıcı kayıt ve giriş sistemi'],
        ];

        // Bileşenleri ekle
        foreach ($components as $component) {
            // Slug'ı otomatik oluştur
            $component['slug'] = \Illuminate\Support\Str::slug($component['name']);
            WebSiteComponent::create($component);
        }
    }
}
