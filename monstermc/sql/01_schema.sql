-- ============================================================
--  MonsterMC — Supabase PostgreSQL Schema
--  Supabase SQL Editor'e kopyala ve çalıştır
-- ============================================================

-- Uzantılar
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";
CREATE EXTENSION IF NOT EXISTS "pgcrypto";

-- ────────────────────────────────────────────────────────────
-- ROLLER
-- ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS roles (
  id          TEXT PRIMARY KEY,               -- "kurucu", "admin", "oyuncu"
  name        TEXT NOT NULL,
  priority    INT  NOT NULL DEFAULT 0,
  staff       BOOLEAN NOT NULL DEFAULT FALSE,
  permissions JSONB NOT NULL DEFAULT '[]'     -- ["*"] veya ["applications:manage"]
);

INSERT INTO roles (id, name, priority, staff, permissions) VALUES
  ('kurucu', 'Kurucu', 99, TRUE,  '["*"]'),
  ('admin',  'Admin',  50, TRUE,  '["applications:manage","updates:manage"]'),
  ('yayinci','Yayıncı', 8, TRUE,  '[]'),
  ('oyuncu', 'Oyuncu',  0, FALSE, '[]')
ON CONFLICT (id) DO NOTHING;

-- ────────────────────────────────────────────────────────────
-- KULLANICILAR
-- ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
  id              UUID    PRIMARY KEY DEFAULT uuid_generate_v4(),
  username        TEXT    UNIQUE NOT NULL,
  email           TEXT    UNIQUE NOT NULL,
  phone           TEXT    NOT NULL DEFAULT '',
  discord         TEXT    NOT NULL DEFAULT '',
  password_hash   TEXT    NOT NULL,            -- bcrypt hash
  kredi           NUMERIC(12,2) NOT NULL DEFAULT 0,
  verified        BOOLEAN NOT NULL DEFAULT FALSE,
  role_id         TEXT    NOT NULL DEFAULT 'oyuncu' REFERENCES roles(id),
  avatar          TEXT    NOT NULL DEFAULT 'assets/img/alex-avatar.png',
  blocked         BOOLEAN NOT NULL DEFAULT FALSE,
  block_reason    TEXT    NOT NULL DEFAULT '',
  total_spent     NUMERIC(12,2) NOT NULL DEFAULT 0,
  last_seen       TIMESTAMPTZ,
  registered_at   TIMESTAMPTZ NOT NULL DEFAULT NOW(),

  -- JSON kolonlar (büyük array veriler için)
  subscriptions   JSONB NOT NULL DEFAULT '[]',
  credit_history  JSONB NOT NULL DEFAULT '[]',
  chest           JSONB NOT NULL DEFAULT '[]',
  chest_history   JSONB NOT NULL DEFAULT '[]',
  market_history  JSONB NOT NULL DEFAULT '[]',
  login_history   JSONB NOT NULL DEFAULT '[]',
  logs            JSONB NOT NULL DEFAULT '[]',
  cart            JSONB NOT NULL DEFAULT '[]'
);

-- Admin seed (şifre: bizzikoadminn)
INSERT INTO users (username, email, password_hash, role_id, verified)
VALUES (
  'admin',
  'admin@monstermc.net',
  crypt('bizzikoadminn', gen_salt('bf')),
  'kurucu',
  TRUE
) ON CONFLICT (username) DO NOTHING;

-- ────────────────────────────────────────────────────────────
-- OTP (e-posta doğrulama)
-- ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS otp_codes (
  id         UUID    PRIMARY KEY DEFAULT uuid_generate_v4(),
  email      TEXT    NOT NULL,
  code       TEXT    NOT NULL,
  expires_at TIMESTAMPTZ NOT NULL,
  used       BOOLEAN NOT NULL DEFAULT FALSE,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS otp_email_idx ON otp_codes(email);

-- ────────────────────────────────────────────────────────────
-- HABERLER
-- ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS news (
  id         UUID    PRIMARY KEY DEFAULT uuid_generate_v4(),
  title      TEXT    NOT NULL,
  content    TEXT    NOT NULL DEFAULT '',
  category   TEXT    NOT NULL DEFAULT 'Genel',
  author     TEXT    NOT NULL DEFAULT 'admin',
  pinned     BOOLEAN NOT NULL DEFAULT FALSE,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ────────────────────────────────────────────────────────────
-- ADMIN AUDİT LOGU
-- ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS admin_audit (
  id         UUID    PRIMARY KEY DEFAULT uuid_generate_v4(),
  actor      TEXT    NOT NULL,
  summary    TEXT    NOT NULL,
  detail     TEXT    NOT NULL DEFAULT '',
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ────────────────────────────────────────────────────────────
-- DESTEK KATEGORİLERİ
-- ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS support_categories (
  id               TEXT PRIMARY KEY,
  name             TEXT NOT NULL,
  role_permissions JSONB NOT NULL DEFAULT '{}'
);

INSERT INTO support_categories (id, name) VALUES
  ('odul-talep',      'Ödül Talep'),
  ('ban-itiraz',      'Ban İtiraz'),
  ('mute-itiraz',     'Mute İtiraz'),
  ('hile-kullanimi',  'Hile Kullanımı'),
  ('yetkili-sikayet', 'Yetkili Şikayet'),
  ('uygunsuz-mesaj',  'Uygunsuz Mesaj Kullanımı'),
  ('iade-konulari',   'İade Konuları')
ON CONFLICT (id) DO NOTHING;

-- ────────────────────────────────────────────────────────────
-- DESTEK BİLETLERİ
-- ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS support_tickets (
  id          UUID    PRIMARY KEY DEFAULT uuid_generate_v4(),
  user_id     UUID    REFERENCES users(id) ON DELETE CASCADE,
  username    TEXT    NOT NULL,
  category_id TEXT    REFERENCES support_categories(id),
  subject     TEXT    NOT NULL,
  status      TEXT    NOT NULL DEFAULT 'open',   -- open, closed
  messages    JSONB   NOT NULL DEFAULT '[]',
  created_at  TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at  TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ────────────────────────────────────────────────────────────
-- HIZLI YANITLAR
-- ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS support_quick_replies (
  id      UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
  title   TEXT NOT NULL,
  content TEXT NOT NULL
);

-- ────────────────────────────────────────────────────────────
-- DESTEK MODÜL AYARLARI (tek satır)
-- ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS support_settings (
  id                   INT PRIMARY KEY DEFAULT 1,
  message_template     TEXT NOT NULL DEFAULT 'Değerli %username%,%message%%servername% Destek Ekibi',
  email_on_reply       BOOLEAN NOT NULL DEFAULT FALSE,
  max_active_unlimited BOOLEAN NOT NULL DEFAULT TRUE,
  max_active           INT NOT NULL DEFAULT 3
);
INSERT INTO support_settings DEFAULT VALUES ON CONFLICT DO NOTHING;

-- ────────────────────────────────────────────────────────────
-- MAĞAZA: KATEGORİLER
-- ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS store_categories (
  id         UUID    PRIMARY KEY DEFAULT uuid_generate_v4(),
  name       TEXT    NOT NULL,
  sort_order INT     NOT NULL DEFAULT 0
);

-- ────────────────────────────────────────────────────────────
-- MAĞAZA: ÜRÜNLER
-- ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS store_products (
  id           UUID    PRIMARY KEY DEFAULT uuid_generate_v4(),
  category_id  UUID    REFERENCES store_categories(id) ON DELETE SET NULL,
  name         TEXT    NOT NULL,
  description  TEXT    NOT NULL DEFAULT '',
  price        NUMERIC(12,2) NOT NULL DEFAULT 0,
  days         INT     NOT NULL DEFAULT 0,
  stock        INT,                              -- NULL = sınırsız
  role_to_give TEXT    NOT NULL DEFAULT '',
  publisher_id UUID,
  active       BOOLEAN NOT NULL DEFAULT TRUE,
  sort_order   INT     NOT NULL DEFAULT 0,
  extra        JSONB   NOT NULL DEFAULT '{}'     -- ek alanlar
);

-- ────────────────────────────────────────────────────────────
-- MAĞAZA: YAYINCILA R
-- ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS store_publishers (
  id          UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
  name        TEXT NOT NULL,
  description TEXT NOT NULL DEFAULT '',
  avatar      TEXT NOT NULL DEFAULT ''
);

-- ────────────────────────────────────────────────────────────
-- MAĞAZA: KUPONLAR
-- ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS store_coupons (
  id               UUID    PRIMARY KEY DEFAULT uuid_generate_v4(),
  code             TEXT    UNIQUE NOT NULL,
  discount_percent NUMERIC(5,2) NOT NULL DEFAULT 0,
  apply_all        BOOLEAN NOT NULL DEFAULT TRUE,
  product_ids      JSONB   NOT NULL DEFAULT '[]',
  min_payment      NUMERIC(12,2) NOT NULL DEFAULT 0,
  usage_limit      INT,                          -- NULL = sınırsız
  per_customer     INT,
  never_expiry     BOOLEAN NOT NULL DEFAULT TRUE,
  expiry           DATE,
  used_count       INT NOT NULL DEFAULT 0,
  usage_by_user    JSONB NOT NULL DEFAULT '{}'
);

-- ────────────────────────────────────────────────────────────
-- MAĞAZA: SİPARİŞLER
-- ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS store_orders (
  id          UUID    PRIMARY KEY DEFAULT uuid_generate_v4(),
  user_id     UUID    REFERENCES users(id) ON DELETE SET NULL,
  username    TEXT    NOT NULL,
  items       JSONB   NOT NULL DEFAULT '[]',
  total       NUMERIC(12,2) NOT NULL DEFAULT 0,
  coupon_code TEXT    NOT NULL DEFAULT '',
  discount    NUMERIC(12,2) NOT NULL DEFAULT 0,
  status      TEXT    NOT NULL DEFAULT 'completed',
  created_at  TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ────────────────────────────────────────────────────────────
-- MAĞAZA: HEDİYE KODLARI
-- ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS store_gifts (
  id          UUID    PRIMARY KEY DEFAULT uuid_generate_v4(),
  code        TEXT    UNIQUE NOT NULL,
  reward_type TEXT    NOT NULL DEFAULT 'kredi',  -- kredi, chest
  amount      NUMERIC(12,2) NOT NULL DEFAULT 0,
  item_name   TEXT    NOT NULL DEFAULT '',
  item_days   INT     NOT NULL DEFAULT 0,
  used        BOOLEAN NOT NULL DEFAULT FALSE,
  used_by     TEXT,
  used_at     TIMESTAMPTZ
);

-- ────────────────────────────────────────────────────────────
-- MAĞAZA: HEDİYE KULLANIM LOGU
-- ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS gift_redeem_log (
  id         UUID    PRIMARY KEY DEFAULT uuid_generate_v4(),
  username   TEXT    NOT NULL,
  code       TEXT    NOT NULL,
  reward     TEXT    NOT NULL DEFAULT '',
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ────────────────────────────────────────────────────────────
-- MAĞAZA: TOPLU İNDİRİM (tek satır JSON)
-- ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS store_bulk_discount (
  id     INT PRIMARY KEY DEFAULT 1,
  config JSONB NOT NULL DEFAULT '{}'
);
INSERT INTO store_bulk_discount DEFAULT VALUES ON CONFLICT DO NOTHING;

-- ────────────────────────────────────────────────────────────
-- MAĞAZA: AYARLAR (tek satır)
-- ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS store_settings (
  id           INT PRIMARY KEY DEFAULT 1,
  server_name  TEXT NOT NULL DEFAULT 'MonsterMC',
  server_ip    TEXT NOT NULL DEFAULT 'play.monstermc.net',
  currency     TEXT NOT NULL DEFAULT 'TL',
  logo         TEXT NOT NULL DEFAULT '',
  extra        JSONB NOT NULL DEFAULT '{}'
);
INSERT INTO store_settings DEFAULT VALUES ON CONFLICT DO NOTHING;

-- ────────────────────────────────────────────────────────────
-- MAĞAZA: SUNUCULAR
-- ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS store_servers (
  id          UUID    PRIMARY KEY DEFAULT uuid_generate_v4(),
  name        TEXT    NOT NULL,
  description TEXT    NOT NULL DEFAULT '',
  active      BOOLEAN NOT NULL DEFAULT TRUE
);

-- ────────────────────────────────────────────────────────────
-- BAŞVURULAR (yetkili başvuruları)
-- ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS staff_applications (
  id          UUID    PRIMARY KEY DEFAULT uuid_generate_v4(),
  username    TEXT    NOT NULL,
  user_id     UUID    REFERENCES users(id) ON DELETE SET NULL,
  form_data   JSONB   NOT NULL DEFAULT '{}',
  status      TEXT    NOT NULL DEFAULT 'pending', -- pending, approved, rejected
  reviewer    TEXT,
  review_note TEXT    NOT NULL DEFAULT '',
  created_at  TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  reviewed_at TIMESTAMPTZ
);

-- ────────────────────────────────────────────────────────────
-- ROW LEVEL SECURITY — Hepsini kapat (PHP service_role ile erişir)
-- ────────────────────────────────────────────────────────────
ALTER TABLE roles               DISABLE ROW LEVEL SECURITY;
ALTER TABLE users               DISABLE ROW LEVEL SECURITY;
ALTER TABLE otp_codes           DISABLE ROW LEVEL SECURITY;
ALTER TABLE news                DISABLE ROW LEVEL SECURITY;
ALTER TABLE admin_audit         DISABLE ROW LEVEL SECURITY;
ALTER TABLE support_categories  DISABLE ROW LEVEL SECURITY;
ALTER TABLE support_tickets     DISABLE ROW LEVEL SECURITY;
ALTER TABLE support_quick_replies DISABLE ROW LEVEL SECURITY;
ALTER TABLE support_settings    DISABLE ROW LEVEL SECURITY;
ALTER TABLE store_categories    DISABLE ROW LEVEL SECURITY;
ALTER TABLE store_products      DISABLE ROW LEVEL SECURITY;
ALTER TABLE store_publishers    DISABLE ROW LEVEL SECURITY;
ALTER TABLE store_coupons       DISABLE ROW LEVEL SECURITY;
ALTER TABLE store_orders        DISABLE ROW LEVEL SECURITY;
ALTER TABLE store_gifts         DISABLE ROW LEVEL SECURITY;
ALTER TABLE gift_redeem_log     DISABLE ROW LEVEL SECURITY;
ALTER TABLE store_bulk_discount DISABLE ROW LEVEL SECURITY;
ALTER TABLE store_settings      DISABLE ROW LEVEL SECURITY;
ALTER TABLE store_servers       DISABLE ROW LEVEL SECURITY;
ALTER TABLE staff_applications  DISABLE ROW LEVEL SECURITY;
