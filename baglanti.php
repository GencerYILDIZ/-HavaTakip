<?php
/*
 * baglanti.php — MySQL veritabanı bağlantısı (PDO)
 *
 * Bağlantı kodu yalnızca bu dosyadadır. Her sayfa baslat.php'yi, o da functions.php'yi
 * çağırır; functions.php ilk iş olarak bu dosyayı yükler. Böylece bütün sayfalar aynı
 * bağlantıyı kullanır:
 *
 *   sayfa (ör. takip.php) → baslat.php → functions.php → baglanti.php → vt()
 *
 * Bağlantı PDO ile kurulur:
 *   - Hata olursa PDOException fırlatılır (ERRMODE_EXCEPTION) ve aşağıdaki hata sayfası gösterilir.
 *   - Sonuçlar ilişkisel dizi olarak gelir (FETCH_ASSOC): $satir['baslik'] gibi.
 *   - Sorgular hazırlanmış ifadeyle (prepare + execute) çalışır; bkz. fonksiyonlar/veritabani.php → vtSorgu().
 *
 * Veritabanı kurulumu: proje klasöründeki kurulum.sql dosyası phpMyAdmin'de "İçe aktar" ile yüklenir.
 */

/* ------------------------------------------------------------
 * BAĞLANTI AYARLARI — XAMPP'ın varsayılan değerleri.
 * MySQL'de root parolası koyduysanız VT_PAROLA'ya yazın.
 * ---------------------------------------------------------- */
const VT_SUNUCU    = 'localhost';
const VT_AD        = 'hava_takip';
const VT_KULLANICI = 'root';
const VT_PAROLA    = '';

/**
 * Veritabanı bağlantısını döndürür. Bağlantı sayfa başına bir kez kurulur
 * (static değişken), sonraki çağrılarda aynı bağlantı kullanılır.
 * Bağlanılamazsa anlaşılır bir hata sayfası gösterilir ve sayfa durur.
 */
function vt()
{
    static $baglanti = null;
    if ($baglanti === null) {
        try {
            $baglanti = new PDO(
                'mysql:host=' . VT_SUNUCU . ';dbname=' . VT_AD . ';charset=utf8mb4',
                VT_KULLANICI,
                VT_PAROLA,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $hata) {
            vtHataSayfasi($hata);
        }
    }
    return $baglanti;
}

/**
 * Veritabanına bağlanılamadığında gösterilen sayfa.
 * Sık karşılaşılan iki durum: MySQL çalışmıyor ya da hava_takip veritabanı hiç kurulmamış.
 */
function vtHataSayfasi($hata)
{
    http_response_code(500);
    $kod = (int)$hata->getCode();
    if ($kod == 1049) {
        $neden = '"' . VT_AD . '" veritabanı bulunamadı. phpMyAdmin\'de proje klasöründeki '
               . '<code>kurulum.sql</code> dosyasını "İçe aktar" ile yükleyin.';
    } elseif ($kod == 2002) {
        $neden = 'MySQL sunucusuna ulaşılamadı. XAMPP Control Panel\'de MySQL\'i başlatın.';
    } elseif ($kod == 1045) {
        $neden = 'MySQL kullanıcı adı veya parolası hatalı. baglanti.php dosyasındaki '
               . 'VT_KULLANICI ve VT_PAROLA ayarlarını kontrol edin.';
    } else {
        $neden = 'Veritabanı bağlantısı kurulamadı.';
    }
    echo '<!DOCTYPE html><html lang="tr"><head><meta charset="UTF-8"><title>Veritabanı hatası — HavaTakip</title>'
       . '<meta name="viewport" content="width=device-width, initial-scale=1.0"></head>'
       . '<body style="font-family:system-ui,sans-serif;max-width:640px;margin:60px auto;padding:0 16px;line-height:1.6;color:#0b1f3a">'
       . '<h1 style="font-size:24px">Veritabanına bağlanılamadı</h1><p>' . $neden . '</p>'
       . '<p style="color:#667">Hata kodu: ' . $kod . '</p></body></html>';
    exit;
}
