<?php
// POST /api/payment/paytr/sync
// Artık gerek yok — callback direkt Supabase'e yazar.
// Geriye dönük uyumluluk için boş yanıt döner.
json_ok(['amount' => 0]);
