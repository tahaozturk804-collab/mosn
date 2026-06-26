/* ================================================================
   MonsterMC — API Client (localStorage → PHP/Supabase)
   Bu dosya app.js'den ÖNCE yüklenmeli
   <script src="assets/js/api-client.js"></script>
   <script src="assets/js/app.js"></script>
   ================================================================ */

const API_BASE = '/api';   // Aynı domain'de PHP, farklıysa tam URL yaz

// ── Token yönetimi ────────────────────────────────────────────
const MC = {
  getToken()  { return localStorage.getItem('mc_token'); },
  setToken(t) { localStorage.setItem('mc_token', t); },
  clearToken(){ localStorage.removeItem('mc_token'); localStorage.removeItem(CURRENT_KEY); },

  async req(method, path, body = null) {
    const opts = {
      method,
      headers: { 'Content-Type': 'application/json' },
    };
    const token = MC.getToken();
    if (token) opts.headers['Authorization'] = `Bearer ${token}`;
    if (body)  opts.body = JSON.stringify(body);

    try {
      const r    = await fetch(API_BASE + path, opts);
      const data = await r.json();
      return data;
    } catch (e) {
      return { ok: false, error: 'Sunucuya ulaşılamadı.' };
    }
  },

  get(path)         { return MC.req('GET',    path); },
  post(path, body)  { return MC.req('POST',   path, body); },
  put(path, body)   { return MC.req('PUT',    path, body); },
  del(path, body)   { return MC.req('DELETE', path, body); },
};

// ── Kullanıcı cache (sayfa yenileme arası) ────────────────────
let _cachedUser = null;

async function _fetchMe(force = false) {
  if (_cachedUser && !force) return _cachedUser;
  if (!MC.getToken()) return null;
  const r = await MC.get('/auth/me');
  if (!r.ok) { MC.clearToken(); return null; }
  _cachedUser = r.data;
  // localStorage'a da yaz — mevcut app.js fonksiyonları okuyabilsin
  _syncToLocalStorage(_cachedUser);
  return _cachedUser;
}

function _syncToLocalStorage(user) {
  if (!user) return;
  // app.js'deki getUsers / getCurrentUser fonksiyonları okusun diye
  const mapped = withUserDefaultsFromApi(user);
  const users  = JSON.parse(localStorage.getItem(USERS_KEY) || '[]');
  const idx    = users.findIndex(u => u.username === user.username);
  if (idx >= 0) users[idx] = mapped; else users.push(mapped);
  localStorage.setItem(USERS_KEY,   JSON.stringify(users));
  localStorage.setItem(CURRENT_KEY, user.username);
}

function withUserDefaultsFromApi(u) {
  return {
    username:      u.username || '',
    email:         u.email || '',
    phone:         u.phone || '',
    discord:       u.discord || '',
    password:      '',                    // hash tutulmuyor
    kredi:         Number(u.kredi) || 0,
    verified:      Boolean(u.verified),
    created:       u.registered_at ? new Date(u.registered_at).toLocaleString('tr-TR') : '',
    registeredAt:  u.registered_at ? new Date(u.registered_at).getTime() : 0,
    role:          u.role_id || 'oyuncu',
    avatar:        u.avatar || 'assets/img/alex-avatar.png',
    blocked:       Boolean(u.blocked),
    blockReason:   u.block_reason || '',
    subscriptions: u.subscriptions || [],
    orders:        u.orders || [],
    creditHistory: u.credit_history || [],
    applications:  u.applications || [],
    chest:         u.chest || [],
    logs:          u.logs || [],
    chestHistory:  u.chest_history || [],
    marketHistory: u.market_history || [],
    loginHistory:  u.login_history || [],
    cart:          u.cart || [],
    tickets:       u.tickets || [],
    totalSpent:    Number(u.total_spent) || 0,
    lastSeen:      u.last_seen || '',
  };
}

// ================================================================
//  AUTH — login / register / logout  (app.js'deki fonksiyonları override eder)
// ================================================================

// register() — register.html'deki form submit'i çağırır
async function register() {
  const username = document.getElementById('username')?.value.trim() || '';
  const email    = document.getElementById('email')?.value.trim() || '';
  const phone    = document.getElementById('phone')?.value.trim() || '';
  const password = document.getElementById('password')?.value || '';

  if (!username || !email || !password) {
    setRegisterMsg('Zorunlu alanları doldur.', false); return;
  }

  setRegisterMsg('Kontrol ediliyor...', true);
  const r = await MC.post('/auth/register', { username, email, phone, password });
  if (!r.ok) { setRegisterMsg(r.error || 'Kayıt başarısız.', false); return; }

  setRegisterMsg('Kayıt başarılı! Giriş sayfasına yönlendiriliyorsun...', true);
  setTimeout(() => { location.href = 'login.html'; }, 800);
}

// Kayıt formunda "kod gönder" butonu
async function sendRegisterCode() {
  const emailEl = document.getElementById('email');
  const email   = emailEl ? emailEl.value.trim() : '';
  if (!email) { setRegisterMsg('Önce e-posta gir.', false); return; }

  setRegisterMsg('Kod gönderiliyor...', true);
  const r = await MC.post('/auth/send-code', { email });
  if (!r.ok) { setRegisterMsg(r.error || 'Kod gönderilemedi.', false); return; }

  // verify-register.html'e yönlendir
  savePendingRegister({ username: document.getElementById('username')?.value.trim() || '', email, phone: document.getElementById('phone')?.value.trim() || '', password: document.getElementById('password')?.value || '', createdAt: Date.now() });
  location.href = `verify-register.html?email=${encodeURIComponent(email)}`;
}

// OTP mail gönder
async function sendOtpEmail(email) {
  const r = await MC.post('/auth/send-code', { email });
  return r;
}

// OTP doğrula
async function verifyOtpCode(email, code) {
  const r = await MC.post('/auth/verify-code', { email, code });
  return r;
}

// login() — login.html
async function login() {
  const username = document.getElementById('username')?.value.trim() || '';
  const password = document.getElementById('password')?.value || '';

  if (!username || !password) { showToast('Kullanıcı adı ve şifre gerekli', false); return; }

  const r = await MC.post('/auth/login', { username, password });
  if (!r.ok) {
    if (r.error && r.error.includes('banlandı')) { location.href = 'banned.html'; return; }
    showToast(r.error || 'Giriş başarısız', false); return;
  }

  MC.setToken(r.data.token);
  _cachedUser = null;
  // localStorage'ı da güncelle (app.js uyumu)
  localStorage.setItem(CURRENT_KEY, r.data.username);
  location.href = 'index.html';
}

// logout()
function logout() {
  MC.post('/auth/logout');
  MC.clearToken();
  _cachedUser = null;
  location.href = 'login.html';
}

// ================================================================
//  getCurrentUser — ASYNC versiyonu (API'den)
//  Mevcut app.js getCurrentUser() sync'tir; aşağıdaki yeni versiyonu
//  çağırmanız gerekebilir: await getCurrentUserAsync()
// ================================================================
async function getCurrentUserAsync() {
  return await _fetchMe();
}

// protect() — yetkisiz erişim engelle
async function protectAsync() {
  const u = await _fetchMe();
  if (!u) { location.href = 'login.html'; return null; }
  if (u.blocked) { location.href = 'banned.html'; return null; }
  return u;
}

// ================================================================
//  KREDİ
// ================================================================
async function addKrediAPI(amount, note = '') {
  const r = await MC.post('/admin/users/kredi', { username: _cachedUser?.username, amount, note });
  if (r.ok) { _cachedUser = null; await _fetchMe(true); }
  return r;
}

async function spendKrediAPI(amount, note = '') {
  const r = await MC.post('/user/kredi/spend', { amount, note });
  if (r.ok) { _cachedUser = null; await _fetchMe(true); }
  return r;
}

// ================================================================
//  SEPET
// ================================================================
async function addToCartAPI(name, price, days, opts = {}) {
  const r = await MC.post('/user/cart', { name, price, days, ...opts });
  if (r.ok) { _cachedUser = null; await _fetchMe(true); }
  return r;
}

async function clearCartAPI() {
  const r = await MC.del('/user/cart');
  if (r.ok && _cachedUser) { _cachedUser.cart = []; _syncToLocalStorage(_cachedUser); }
  return r;
}

// ================================================================
//  STORE
// ================================================================
async function checkoutAPI(couponCode = '') {
  return await MC.post('/store/checkout', { coupon_code: couponCode });
}

async function checkCouponAPI(code, items) {
  return await MC.post('/store/coupon/check', { code, items });
}

async function redeemGiftAPI(code) {
  return await MC.post('/store/gift/redeem', { code });
}

// ================================================================
//  DESTEK
// ================================================================
async function createTicketAPI(category_id, subject, message) {
  return await MC.post('/support/tickets/create', { category_id, subject, message });
}

async function replyTicketAPI(ticket_id, message) {
  return await MC.post('/support/tickets/reply', { ticket_id, message });
}

async function closeTicketAPI(ticket_id) {
  return await MC.post('/support/tickets/close', { ticket_id });
}

// ================================================================
//  HABERLER
// ================================================================
async function getNewsAPI() {
  const r = await MC.get('/news');
  return r.ok ? r.data : [];
}

// ================================================================
//  ADMİN
// ================================================================
async function adminGetUsersAPI() {
  const r = await MC.get('/admin/users');
  return r.ok ? r.data : [];
}

async function adminBlockUserAPI(username, blocked, reason = '') {
  return await MC.post('/admin/users/block', { username, blocked, reason });
}

async function adminDeleteUserAPI(username) {
  return await MC.post('/admin/users/delete', { username });
}

async function adminSetRoleAPI(username, role) {
  return await MC.post('/admin/users/role', { username, role });
}

async function adminSendKrediAPI(username, amount, note = '') {
  return await MC.post('/admin/users/kredi', { username, amount, note });
}

async function adminSendChestAPI(username, name, days) {
  return await MC.post('/admin/users/chest', { username, name, days });
}

async function getAuditLogAPI() {
  const r = await MC.get('/admin/audit');
  return r.ok ? r.data : [];
}

// ================================================================
//  BAŞVURULAR
// ================================================================
async function submitApplicationAPI(formData) {
  return await MC.post('/applications/submit', { form_data: formData });
}

async function reviewApplicationAPI(id, status, note = '') {
  return await MC.post('/applications/review', { id, status, note });
}

// ================================================================
//  PROFIL
// ================================================================
async function saveProfileAPI(data) {
  return await MC.post('/user/update', data);
}

// ================================================================
//  Sayfa yüklenince token kontrolü — tüm sayfalarda çalışır
// ================================================================
(async function initSession() {
  const token = MC.getToken();
  if (!token) return;
  // Token varsa kullanıcıyı çek ve localStorage'ı senkronize et
  await _fetchMe();
})();
