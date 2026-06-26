# MonsterMC — Supabase + PHP Kurulum Rehberi

## Genel Mimari

```
[HTML Sitesi] → [api-client.js] → [PHP API] → [Supabase PostgreSQL]
                                            → [Resend (mail)]
                                            → [PayTR (ödeme)]
```

---

## ADIM 1 — Supabase Projesi Oluştur

1. [supabase.com](https://supabase.com) → **New Project**
2. Proje adı: `monstermc`, şifre: güçlü bir şey, region: **Frankfurt (EU Central)**
3. Proje oluşturulunca **Settings → API** sayfasına git
4. Şunları kopyala:
   - **Project URL** → `https://XXXXX.supabase.co`
   - **service_role** key (secret, gizli tut!)

---

## ADIM 2 — Tabloları Oluştur

1. Supabase dashboard → **SQL Editor** → **New Query**
2. `sql/01_schema.sql` dosyasının tamamını yapıştır
3. **Run** (F5) — hata çıkmazsa tamamdır

---

## ADIM 3 — Config Ayarları

`config/config.php` dosyasını aç ve doldur:

```php
define('SUPABASE_URL',         'https://XXXXX.supabase.co');   // Adım 1'den
define('SUPABASE_SERVICE_KEY', 'eyJhbGci...');                 // service_role key
define('RESEND_API_KEY',       're_LZoRmSGH_...');             // Resend API key (değişmedi)
define('PAYTR_MERCHANT_ID',    'PAYTR_ID');
define('PAYTR_MERCHANT_KEY',   'PAYTR_KEY');
define('PAYTR_MERCHANT_SALT',  'PAYTR_SALT');
define('JWT_SECRET',           'buraya-cok-uzun-rastgele-bir-string-yaz');
```

---

## ADIM 4 — Dosyaları Host'a Yükle

### Shared Hosting (cPanel) için:
```
public_html/
├── .htaccess              ← kökten kopyala
├── index.html
├── login.html
├── register.html
├── ... (diğer HTML'ler)
├── assets/
│   ├── css/
│   └── js/
│       ├── api-client.js  ← YENİ (önce yükle)
│       ├── app.js         ← mevcut (değişmedi)
│       └── ...
├── api/
│   ├── index.php          ← router
│   ├── auth/
│   ├── user/
│   ├── admin/
│   ├── news/
│   ├── support/
│   ├── store/
│   ├── applications/
│   └── payment/
└── config/
    ├── config.php
    └── db.php
```

### VPS için:
```bash
# Nginx örnek config
location /api/ {
    try_files $uri $uri/ /api/index.php?route=$1;
    fastcgi_pass unix:/run/php/php8.2-fpm.sock;
}
```

---

## ADIM 5 — HTML Dosyalarına api-client.js Ekle

Her HTML sayfasında `app.js`'den **ÖNCE** ekle:

```html
<!-- Her HTML'de head veya body sonunda -->
<script src="assets/js/api-client.js"></script>
<script src="assets/js/app.js"></script>
```

### Hangi dosyalara eklemek gerekiyor:
- `index.html`
- `login.html`
- `register.html`
- `verify-register.html`
- `panel.html`
- `profile.html`
- `cart.html`
- `market.html`
- `support.html`
- `applications.html`
- `forum.html`
- `updates.html`
- `kredi-yukle.html`

---

## ADIM 6 — PHP Gereksinim Kontrolü

Host'unda şunlar olmalı:
```
PHP >= 8.0
ext-curl    (Supabase HTTP çağrıları için)
ext-json    (zaten her yerde var)
mod_rewrite (Apache) veya try_files (Nginx)
```

Kontrol etmek için host'a şunu yükle:
```php
<?php phpinfo(); ?>
```

---

## ADIM 7 — Resend Mail Ayarı

Şu an `onboarding@resend.dev` kullanılıyor (test için yeterli ama sadece kendi e-postana gider).

Gerçek kullanım için:
1. [resend.com](https://resend.com) → **Domains** → Alan adını doğrula
2. `send_code.php` içindeki `from` satırını değiştir:
   ```php
   'from' => 'MonsterMC <noreply@SENINALANADIN.com>',
   ```

---

## ADIM 8 — Test Et

### 1. API erişimi:
```
https://siteniz.com/api/store/settings
```
`{"ok":true,"data":{...}}` dönmeli

### 2. Kayıt akışı:
- register.html → E-posta gir → "Kod Gönder"
- Mail gelecek → verify-register.html → kodu gir → login.html

### 3. Admin girişi:
- Kullanıcı adı: `admin`
- Şifre: `bizzikoadminn`

---

## Cloudflare Worker'ı Ne Yapacağız?

Worker artık **sadece mail** için kullanılıyordu. Artık PHP gönderiyor.

**Seçenek A:** Worker'ı tamamen kapat — `wrangler.toml` → sil
**Seçenek B:** `api-client.js` içindeki `API_BASE` değerini PHP URL'ye çevir, worker kalsın (Resend yedek olarak)

---

## Sık Karşılaşılan Hatalar

| Hata | Sebep | Çözüm |
|------|-------|-------|
| `500 Internal Server Error` | Config.php eksik/hatalı | Supabase URL ve key'i kontrol et |
| `404 Not found` | .htaccess çalışmıyor | `AllowOverride All` aktif mi? |
| `Giriş gerekli 401` | Token yok/süresi dolmuş | Tekrar login ol |
| `curl: (6) Could not resolve host` | Curl yok veya Supabase URL hatalı | PHP curl extension aktif mi? |
| Mail gelmiyor | Resend key hatalı | Resend dashboard'dan key'i kontrol et |

---

## Veri Göçü (Eski localStorage → Supabase)

Eğer mevcut kullanıcıların localStorage'da verisi varsa:

```javascript
// Tarayıcı konsolunda çalıştır
const users = JSON.parse(localStorage.getItem('monstermc_users') || '[]');
console.log(JSON.stringify(users));
```

Çıktıyı kopyala → Supabase SQL Editor'de INSERT ile ekle
**veya** Supabase dashboard → Table Editor → Import CSV

---

## Güvenlik Notları

- `config/config.php` dışarıdan erişilememeli → `.htaccess` ile blokla:
  ```apache
  <Files "config.php">
    Deny from all
  </Files>
  ```
- `JWT_SECRET` en az 32 karakter olsun
- `service_role` key'ini asla frontend'e koyma
- Production'da `DEV_MODE = false` olsun
