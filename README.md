# laravel-rust gelistirme ortami

- `laravel/` : Laravel 13 projesi (nginx bunu sunar -> http://localhost:8100)
- `rust/`    : Rust projeleri (cargo new rust/<isim>)
- MySQL: mevcut `fotec_infra-mysql-1` container'i (ag: fotec_infra_cloud_network, host: fotec_infra-mysql-1, port 3306)

## Kurulum
    docker compose up -d --build
    docker compose exec -u dev app composer create-project laravel/laravel .
    docker compose exec -u dev app php artisan migrate

## Kisayollar
    docker compose exec -u dev app bash          # container icinde shell
    docker compose exec -u dev -w /var/www/rust app cargo new ornek

## On yuz (Vue 3 + Sakai / PrimeVue)

Laravel, Sakai sablonunu (sakai-vue) bir Vue 3 SPA olarak sunar. Tum PrimeVue bilesenleri ve Sakai sayfalari kullanilabilir.
Yapi (`laravel/laravel/` altinda):

    resources/views/app.blade.php   tek Blade view (@vite + <div id="app">)
    routes/web.php                  catch-all: /api haric her URL -> app.blade.php (vue-router history modu)
    resources/js/main.js            giris noktasi (PrimeVue, Aura tema, ToastService, ConfirmationService)
    resources/js/App.vue            kok bilesen (<router-view />)
    resources/js/router/index.js    rotalar -> YENI SAYFA ICIN ROTA BURAYA
    resources/js/views/             sayfalar (Dashboard, uikit/*, pages/<Varlik>/*) -> YENI SAYFA BURAYA; bir varligin dosyalari pages/Users, pages/Companies, pages/Customers gibi kendi klasorunde
    resources/js/components/        kendi bilesenlerin (dashboard/, landing/ ...) -> YENI BILESEN BURAYA
    resources/js/layout/            Sakai layout (AppLayout, AppMenu = sol menu, AppTopbar)
    resources/js/service/           demo veri servisleri (kendi API cagrilarin icin buraya servis ekle)
    resources/js/assets/            tailwind.css + styles.scss + layout/demo SCSS dosyalari
    public/demo/                    Sakai demo JSON ve gorselleri (/demo/... adresinden sunulur)

- PrimeVue bilesenleri `unplugin-vue-components` ile otomatik import edilir; sablonda `<DataTable>` yazmak yeterli.
- `@` takma adi `resources/js` klasorunu gosterir (`import X from '@/components/X.vue'`).
- Yeni sayfa: `views/` altina `.vue` ekle, `router/index.js` icindeki `AppLayout` children listesine rota ekle, menude gorunsun diye `layout/AppMenu.vue` dosyasina ekle.
- Tailwind v4 (`@tailwindcss/vite`) + `tailwindcss-primeui`; koyu mod `.app-dark` sinifiyla.
- Orijinal Sakai kopyasi `sakai-vue-master/` klasorunde duruyor (sadece referans; `src/assets` o kopyada bos, assetler `resources/js/assets` altina alindi).

### Calistirma

    # Gelistirme (HMR): tarayici http://localhost:5173 uzerinden Vite'a baglanir
    docker compose exec -u dev app npm run dev
    # Sayfayi yine http://laravel-rust-project.test adresinde ac. Dev sunucu calisirken public/hot dosyasi olusur.
    # Dev sunucuyu Ctrl+C ile durdur ve public/hot kalirsa sil (rm laravel/laravel/public/hot), yoksa site Vite'a bakmaya devam eder.

    # Uretim build'i (public/build)
    docker compose exec -u dev app npm run build

Vite `server.host = 0.0.0.0` ve `hmr.host = localhost` ayarlidir (vite.config.js), 5173 portu container'dan yayinlanir.
Paket eklemek icin: `docker compose exec -u dev app npm install <paket>`.

## Rust webhook gateway (Zernio -> Redis -> Laravel)

`rust/webhook-gateway` kucuk bir Axum servisidir. Zernio'dan gelen WhatsApp / Instagram / Telegram
webhook'larini alir, `X-Zernio-Signature` HMAC-SHA256 imzasini dogrular, mesaji normalize edip
`webhook:inbound` Redis listesine yazar ve hemen `202 Accepted` doner. Laravel tarafi kuyruktan
okuyup `integrations`, `contacts`, `conversations` ve `messages` tablolarina yazar.

    # Gateway'i baslat (http://localhost:8090)
    docker compose up -d rust-gateway
    curl -s http://localhost:8090/health

    # Kuyrugu surekli tuket (ayri terminal)
    docker compose exec -u dev app php artisan webhooks:consume

    # Tek bir webhook isleyip cik
    docker compose exec -u dev app php artisan webhooks:consume --once

    # Demo Zernio hesaplarini ekle (ilk company icin wa / ig / tg)
    docker compose exec -u dev app php artisan db:seed --class=IntegrationSeeder

Ornek webhook (imza `ZERNIO_WEBHOOK_SECRET` ile hesaplanir):

    BODY='{"event":"message.received","account_id":"zernio-wa-demo","channel":"whatsapp","conversation":{"id":"wa-905551112233","contact":{"id":"905551112233","name":"Ayse Yilmaz","phone":"+905551112233"}},"message":{"id":"wamid.demo-1","type":"text","text":"Merhaba, 2 kisilik oda fiyati nedir?","timestamp":"2026-12-09T10:00:00Z"}}'
    SIG=$(printf '%s' "$BODY" | openssl dgst -sha256 -hmac "dev-secret" -hex | sed 's/^.*= //')
    curl -sS -X POST http://localhost:8090/webhooks/zernio \
      -H "Content-Type: application/json" \
      -H "X-Zernio-Signature: sha256=$SIG" \
      -d "$BODY"

Okuma API'si (oturum acmis admin / super-admin):

    GET /api/conversations?channel=whatsapp&status=open
    GET /api/conversations/{id}/messages
