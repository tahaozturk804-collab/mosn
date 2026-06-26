<?php
// ============================================================
//  MonsterMC — Supabase Konfigürasyonu
//  Bu dosyayı düzenle, diğer hiçbir şeye dokunma
// ============================================================

define('SUPABASE_URL',         'https://kmvumklhxgkqxqtgozxb.supabase.co');       
define('SUPABASE_SERVICE_KEY', 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6ImttdnVta2xoeGdrcXhxdGdvenhiIiwicm9sZSI6InNlcnZpY2Vfcm9sZSIsImlhdCI6MTc4MDg1NTk2NiwiZXhwIjoyMDk2NDMxOTY2fQ.qmOzSmisEfAZWbLh_TDzn1L4NaOxHjD31e4ZGh_vdaM');                     // service_role key (Settings > API)
define('RESEND_API_KEY',       're_LZoRmSGH_2uis9iNrCTrYpSjbnTLtDRZp');

// PayTR (ödeme entegrasyonu)
define('PAYTR_MERCHANT_ID',   'PAYTR_ID_BURAYA');
define('PAYTR_MERCHANT_KEY',  'PAYTR_KEY_BURAYA');
define('PAYTR_MERCHANT_SALT', 'PAYTR_SALT_BURAYA');

// JWT imzalama anahtarı (rastgele uzun bir string yaz)
define('JWT_SECRET', 'gizli-string-abi-ocuz-abi');

// Session süresi (saniye) — 7 gün
define('SESSION_TTL', 60 * 60 * 24 * 7);

// Geliştirme modunda hataları göster
define('DEV_MODE', false);
