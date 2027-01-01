<?php
/*
 * baslat.php — Her sayfanın EN BAŞINDA dahil edilir.
 *
 * 1. Saat dilimini ayarlar.
 * 2. Oturumu (session) başlatır. session_start() sayfaya herhangi bir çıktı
 *    gönderilmeden önce çağrılmalıdır; bu yüzden en başta.
 * 3. Fonksiyon dosyalarını, ardından listeleri (data.php) dahil eder.
 *
 * Veriler MySQL veritabanında (hava_takip) saklanır: hesaplar, takip kayıtları,
 * bölge / il / ilçe listeleri, kategoriler ve uyarı türleri. Bağlantı ayarları
 * baglanti.php dosyasındadır. Oturumda yalnızca giriş yapan
 * kullanıcının bilgisi, form güvenlik anahtarı, tek seferlik mesajlar ve
 * bildirimler tutulur.
 */

date_default_timezone_set('Europe/Istanbul');

// Oturum çerezinin JavaScript ile okunmasını engelle
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

require_once __DIR__ . '/functions.php';   // önce fonksiyonlar (veritabanı bağlantısı dahil)
// Liste beklenmeyen alanlara liste gönderilirse sayfa hata vermesin (bkz. fonksiyonlar/genel.php)
$_GET    = girdileriDuzenle($_GET);
$_POST   = girdileriDuzenle($_POST);
$_COOKIE = girdileriDuzenle($_COOKIE);

require_once __DIR__ . '/data.php';        // sonra listeler (veritabanından okunur)

// Hesaplar: kullanicilar tablosundan okunur (bkz. fonksiyonlar/hesap.php)
$kullanicilar = hesaplariOku();
// Oturumdaki kullanıcı silinmişse çıkış yaptırılır; adı/rolü değiştiyse güncellenir.
oturumuTazele($kullanicilar);

// Dört mevsim teması: bugünün ayına göre (veya ?mevsim= önizlemesine göre) seçilir.
$mevsim = aktifMevsim();

// Dil: İngilizce seçildiyse sayfa çıktısı gönderilmeden önce çevrilir (bkz. fonksiyonlar/dil.php)
$dil = aktifDil();
if ($dil == 'en') {
    ob_start('sayfayiCevir');
}
