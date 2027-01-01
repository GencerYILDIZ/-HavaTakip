-- =====================================================================
--  HavaTakip veritabanı — 1/8: 01_veritabani.sql
--  Veritabanını oluşturur (hava_takip, utf8mb4_turkish_ci)
--
--  Bu klasördeki dosyalar numara sırasıyla içe aktarılır (01 → 08).
--  Hepsi bir arada: proje klasöründeki kurulum.sql
-- =====================================================================
--
--  Kullanım (XAMPP):
--    1) XAMPP Control Panel'de Apache ve MySQL'i başlatın.
--    2) http://localhost/phpmyadmin adresini açın.
--    3) Üst menüden "İçe aktar" → 01_veritabani.sql → "İçe aktar";
--       ardından 02, 03, ... 08 dosyalarını aynı şekilde sırayla içe aktarın.
--  02_tablolar.sql eski tabloları silip yeniden kurduğu için kurulum tekrar yapılabilir.
--
--  TABLOLAR VE İLİŞKİLER
--
--    bolgeler (7) ──< iller (81) ──< ilceler (973)
--                        │              │
--    kullanicilar ──< takipler >────────┘ (ilçe boş olabilir = il merkezi)
--                        │  └──> kategoriler
--                        │
--                        └──< takip_uyarilari >── uyari_turleri
--
--    ──<  : bire-çok ilişki (ör. bir kullanıcının birden çok takip kaydı olur)
--    takip_uyarilari : takipler ile uyari_turleri arasındaki çoka-çok ilişki
--                      (bir kayıtta birden çok uyarı, bir uyarı birçok kayıtta)
--
--  Tablolar ve sütunlar sitedeki verilerden alınmıştır:
--    bolgeler, iller, ilceler, kategoriler, uyari_turleri → data.php dizileri
--    ilçe koordinatları → veri/ilce-merkezleri.json
--    kullanicilar → veri/kullanicilar.json alanları (adSoyad, eposta, rol, parola, kayitTarihi)
--    takipler     → $_SESSION'daki takip kaydı (fonksiyonlar/takip.php → takipDogrula())
-- =====================================================================
-- ---------------------------------------------------------------------
-- 1) Veritabanı
--    utf8mb4_turkish_ci: Türkçe karakterler doğru saklanır ve Türkçe
--    alfabe sırasına göre sıralanır (ör. Çanakkale, Ç harfinde gelir).
-- ---------------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS hava_takip
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_turkish_ci;

USE hava_takip;
