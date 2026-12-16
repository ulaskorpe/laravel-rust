# Abacus Geliştirmeleri

## 9 Aralık 2026 — Mock entegrasyon (Zernio → Rust → Redis → Laravel)

Bugün, Zernio entegrasyonu gerçekten yapılmış gibi davranan uçtan uca bir mock akış kuruldu.
Amaç: WhatsApp / Instagram / Telegram gibi kanallardan bir kullanıcıya veri akışı başladığında
`integrations`, `contacts`, `conversations` ve `messages` tablolarının nasıl dolduğunu çalışır
halde görmek.

### Akış

```
Postman / Zernio
      │  POST /webhooks/zernio  (JSON + X-Zernio-Signature)
      ▼
rust/webhook-gateway  (Axum, :8090)
      │  HMAC-SHA256 doğrula, payload'ı normalize et
      │  LPUSH webhook:inbound
      ▼
Redis
      │  BRPOP
      ▼
php artisan webhooks:consume
      │
      ▼
App\Services\WebhookProcessor::process()
      │  integration → user_id çözümle
      │  contact / conversation / message upsert (transaction)
      ▼
MySQL: integrations, contacts, conversations, messages
```

### Bileşenler

| Katman | Dosya | Görev |
|---|---|---|
| Rust servisi | `rust/webhook-gateway/src/main.rs` | `POST /webhooks/zernio`, `GET /health`, `GET /` |
| Kuyruk tüketicisi | `app/Console/Commands/ConsumeWebhooks.php` | `webhooks:consume [--once]` |
| İş kuralları | `app/Services/WebhookProcessor.php` | Kişi/konuşma/mesaj yazımı, idempotency |
| Payload üretimi | `app/Services/WebhookPayloadFactory.php` | Sahte contact + mesaj gövdesi |
| İmzalama | `app/Services/WebhookSigner.php` | `X-Zernio-Signature` HMAC-SHA256 |
| Simülasyon | `app/Console/Commands/SimulateWebhook.php` | `webhooks:simulate` — imzalı HTTP POST |
| İmza üretimi | `app/Console/Commands/SignWebhook.php` | `webhooks:sign` — Postman için header değeri |
| Okuma API | `app/Http/Controllers/ConversationController.php` | `GET /api/conversations`, `.../messages` |
| Kaynaklar | `app/Http/Resources/ConversationResource.php`, `MessageResource.php`, `IntegrationResource.php` | JSON çıktısı |

### Sorumluluk ayrımı

`webhooks:simulate` komutu ince bir kabuktır: entegrasyonu bulur, servislerden gövde ve imza alır,
HTTP POST atar, sonucu yazar. Gövde üretimi `WebhookPayloadFactory`, imza `WebhookSigner` içindedir;
ikisi de komuttan bağımsız olarak test edilebilir ve başka yerlerde (test, seeder, Postman yardımcısı)
yeniden kullanılabilir.

### `X-Zernio-Signature` nedir?

Gönderdiğiniz **ham gövdenin** (JSON'un bayt bayt hali) `ZERNIO_WEBHOOK_SECRET` ile HMAC-SHA256
imzasının hex karşılığı, başına `sha256=` eklenmiş hali:

```
X-Zernio-Signature: sha256=<hex>
```

Somut örnek. Gövde tam olarak şu 161 bayt ise:

```json
{"integration_id":1,"channel":"whatsapp","conversation":{"id":"wa-1","contact":{"id":"c-1","name":"Test"}},"message":{"id":"m-1","type":"text","text":"Merhaba"}}
```

Header'a yazılacak değer:

```
sha256=50561cc85a874277f033349727a9f4ac679755250cb4f2b5baea7feba88b78e2
```

Bu değer `webhooks:sign` ve `openssl` ile aynı çıktı; gateway'e gönderildiğinde `202` döndü.

Laravel `.env` içindeki `ZERNIO_WEBHOOK_SECRET` (geliştirme varsayılanı `dev-secret`) ile
`docker-compose.yml` içindeki `ZERNIO_WEBHOOK_SECRET` aynı olmalıdır. **`integrations.webhook_secret`
kolonu imza doğrulamasında kullanılmaz**; gateway yalnızca ortam değişkenini okur.

Postman'de imzayı üretmenin üç yolu:

1. **Pre-request Script** (önerilen):

```javascript
const signature = CryptoJS.HmacSHA256(pm.request.body.raw, '[REDACTED_SECRET:intentionally-withheld;reference-via-env-var-at-runtime]').toString();
pm.request.headers.upsert({ key: 'X-Zernio-Signature', value: 'sha256=' + signature });
```

2. **Artisan komutu** — gövdeyi dosyaya yazmadan, doğrudan:

```bash
docker compose exec -u dev app php artisan webhooks:sign \
  --body='{"integration_id":1,"channel":"whatsapp","conversation":{"id":"wa-1","contact":{"id":"c-1","name":"Test"}},"message":{"id":"m-1","type":"text","text":"Merhaba"}}' \
  --header
# sha256=50561cc85a874277f033349727a9f4ac679755250cb4f2b5baea7feba88b78e2
```

Dosyadan okumak için (dosya **container içinde** olmalı):

```bash
docker compose cp ./govde.json app:/tmp/govde.json
docker compose exec -u dev app php artisan webhooks:sign /tmp/govde.json --header
```

3. **openssl**:

```bash
SIG=$(printf '%s' "$BODY" | openssl dgst -sha256 -hmac "dev-secret" -hex | sed 's/^.*= //')
```

Önemli: imza **gönderilen ham gövde** üzerinden hesaplanır. Postman'de gövdeyi sonradan
değiştirirseniz (boşluk, alan sırası dahil) imza geçersiz olur ve gateway `401 signature mismatch`
döner.

### Veritabanı tabloları ve ilişkiler

Sahiplik **user** seviyesindedir. Customer ve company, `user.company` üzerinden türetilir.

```
customers 1 ─── n companies 1 ─── n users
                                      │
                                      ├── n integrations ──┬── n contacts
                                      │                    └── n conversations ── n messages
                                      └── n conversations
```

`contacts` tablosunda `user_id` yoktur; sahibi `contacts.integration_id → integrations.user_id`
zinciriyle bulunur. `channel` ve `source` da tabloda tutulmaz, `integrations.channel` üzerinden gelir.

#### `integrations`
Bir kullanıcının bağlı kanal hesabı.

| Alan | Tip | Açıklama |
|---|---|---|
| `id` | bigint | PK |
| `user_id` | FK → users | Hesabın sahibi |
| `provider` | string(20) | `zernio`, `ayrshare`, `telegram`, ... |
| `channel` | string(20) | `whatsapp`, `instagram`, `telegram`, `facebook`, `web` |
| `name` | string | Görünen ad |
| `external_account_id` | string | Sağlayıcıdaki opak hesap kimliği (webhook yönlendirmesi) |
| `account_identifier` | string, null | İnsan okunur kimlik: `+905551112233`, `@otelistanbul` |
| `account_name` | string, null | Hesabın görünen adı |
| `credentials` | text, null | Şifreli (`encrypted:array`) |
| `webhook_secret` | text, null | Şifreli (`encrypted`) |
| `status` | string(20) | `active`, `inactive`, `error` |
| `last_event_at` | timestamp, null | Son webhook zamanı |
| `created_at`, `updated_at`, `deleted_at` | | Soft delete |

Unique: `(provider, external_account_id)`. Index: `(user_id, channel)`.

#### `contacts`
Kanaldan gelen kişi. Kanal bilgisi `integration` üzerinden gelir; tabloda `channel` / `source` yoktur.

| Alan | Tip | Açıklama |
|---|---|---|
| `id` | bigint | PK |
| `integration_id` | FK → integrations | Kişinin geldiği kanal hesabı (sahip: `integration.user_id`) |
| `external_id` | string | Kanaldaki kişi kimliği (telefon, IG id, TG id) |
| `full_name` | string, null | Ad |
| `phone` | string(32), null | Telefon |
| `email` | string, null | E-posta |
| `status` | string(20) | `lead`, `prospect`, `customer`, `lost` |
| `tags` | json, null | Etiketler |
| `notes` | text, null | Notlar |
| `last_seen_at` | timestamp, null | Son görülme |
| `created_at`, `updated_at`, `deleted_at` | | Soft delete |

Unique: `(integration_id, external_id)`.

#### `conversations`
Kişiyle açılan diyalog.

| Alan | Tip | Açıklama |
|---|---|---|
| `id` | bigint | PK |
| `user_id` | FK → users | Konuşmanın sahibi |
| `contact_id` | FK → contacts | Karşı taraf |
| `integration_id` | FK → integrations | Hangi hesap üzerinden |
| `channel` | string(20) | Kanal |
| `external_id` | string | Kanaldaki konuşma kimliği |
| `status` | string(20) | `open`, `pending`, `closed` |
| `last_message_at` | timestamp, null | Son mesaj zamanı |
| `created_at`, `updated_at`, `deleted_at` | | Soft delete |

Unique: `(integration_id, external_id)`. Index: `(user_id, last_message_at)`.

#### `messages`
Konuşmadaki tek mesaj.

| Alan | Tip | Açıklama |
|---|---|---|
| `id` | bigint | PK |
| `conversation_id` | FK → conversations | Ait olduğu konuşma |
| `direction` | string(20) | `inbound`, `outbound` |
| `content_type` | string(20) | `text`, `image`, `document`, `audio`, `video` |
| `body` | text, null | Metin |
| `media_url` | string, null | Medya adresi |
| `external_id` | string, null | Kanaldaki mesaj kimliği |
| `sent_at`, `delivered_at`, `read_at` | timestamp, null | Zaman damgaları |
| `created_at`, `updated_at` | | |

Unique: `(conversation_id, external_id)` → aynı webhook iki kez gelse de tek kayıt.

### Postman ile tetikleme

Adres **`http://localhost:8090/webhooks/zernio`** olmalı. `laravel-rust-gateway` yalnızca Docker
ağında çözülür; host ve Postman için çalışmaz.

Header'lar:

```
Content-Type: application/json
X-Zernio-Signature: sha256=<hmac>
```

Postman → Pre-request Script:

```javascript
const secret = 'dev-secret';
const signature = CryptoJS.HmacSHA256(pm.request.body.raw, secret).toString();
pm.request.headers.upsert({ key: 'X-Zernio-Signature', value: 'sha256=' + signature });
```

Body (WhatsApp, telefon numarası ile):

```json
{
  "event": "message.received",
  "account": "+905551112233",
  "channel": "whatsapp",
  "conversation": {
    "id": "wa-905550001122",
    "contact": {
      "id": "905550001122",
      "name": "Postman Test",
      "phone": "+905550001122"
    }
  },
  "message": {
    "id": "wamid.postman-1",
    "type": "text",
    "text": "Postman ile gonderildi",
    "timestamp": "2026-12-09T12:00:00Z"
  }
}
```

Body (Instagram, handle ile):

```json
{
  "event": "message.received",
  "account": "@otelistanbul",
  "channel": "instagram",
  "conversation": {
    "id": "ig-17841400001",
    "contact": {
      "id": "17841400001",
      "name": "Instagram Test",
      "username": "ig_test"
    }
  },
  "message": {
    "id": "igmid.postman-1",
    "type": "text",
    "text": "Instagram uzerinden",
    "timestamp": "2026-12-09T12:05:00Z"
  }
}
```

`account` alanı `external_account_id` **veya** `account_identifier` ile eşleşir; eşleşen
integration'ın `user_id`'si konuşmanın sahibi olur. `account_id` de kabul edilir (Zernio'nun
gerçek alan adı).

`integration_id` verilirse hesap araması atlanır ve doğrudan o integration kullanılır (Postman'de
en pratik yol):

```json
{
  "event": "message.received",
  "integration_id": 1,
  "channel": "whatsapp",
  "conversation": {
    "id": "wa-intid-1",
    "contact": { "id": "905550009999", "name": "IntegrationId Test", "phone": "+905550009999" }
  },
  "message": {
    "id": "wamid.intid-1",
    "type": "text",
    "text": "integration_id ile gonderildi",
    "timestamp": "2026-12-09T14:00:00Z"
  }
}
```

`integration_id` → `integrations.id` → `integrations.user_id` → konuşmanın sahibi.

Yanıt `202 {"status":"queued"}`. Kayıt, kuyruk tüketildiğinde oluşur:

```bash
docker compose exec -u dev app php artisan webhooks:consume --once
```

### Doğrulama

- `php artisan test`: 103 test, 577 assertion.
- `pint --test`: temiz.
- Postman benzeri curl ile `account=+905551112233` → conversation #18, `account=@otelistanbul` → conversation #19.
- Aynı `message.external_id` iki kez gönderildiğinde tek kayıt (idempotent).

### Notlar

- `webhooks:consume` sürekli çalıştırılırsa kuyruğu sürekli tüketir; `--once` tek mesaj işler.
- Laravel Redis öneki (`laravel-database-`) Rust'ın yazdığı ham anahtarı gizler; bu yüzden
  `config/database.php` içinde öneksiz `webhooks` bağlantısı tanımlıdır.
- Cargo registry volume'u root sahipliğinde; derlemeler `CARGO_HOME=/var/www/rust/.cargo` kullanır.
