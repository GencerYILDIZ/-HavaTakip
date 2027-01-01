-- =====================================================================
--  HavaTakip veritabanı — 5/8: 05_kullanicilar.sql
--  Örnek kullanıcılar (6 hesap)
--
--  Dosyalar numara sırasıyla içe aktarılır (01 → 08).
--  Hepsi bir arada: proje klasöründeki kurulum.sql
-- =====================================================================

USE hava_takip;

-- ---------------------------------------------------------------------
-- 5) Örnek kullanıcılar (INSERT)
--    Örnek parolalar: admin → Admin123, diğer hesaplar → Deneme123
--    Kayıt sahipliği testi için iki test hesabı: ayse_kaya ve mehmet_demir
--    (farklı kayıtları vardır; bkz. TESTLER.md)
--    (veritabanında yalnızca bcrypt özetleri saklanır)
--    id: 1 admin, 2 ayse_kaya, 3 mehmet_demir, 4 zeynep_celik, 5 emre_yilmaz, 6 elif_arslan
-- ---------------------------------------------------------------------
INSERT INTO kullanicilar (kullanici_adi, ad_soyad, eposta, parola, rol, kayit_tarihi) VALUES
    ('admin', 'Selin Aydın', 'selin.aydin@ornek.com', '$2y$10$fp8ZwOGQ9f0JbN809cVDkeR77MiPktQMRJm4MXWz1OxPTM5O27NU.', 'admin', '2026-10-19 09:00:00'),
    ('ayse_kaya', 'Ayşe Kaya', 'ayse.kaya@ornek.com', '$2y$10$kIkIhKNP9n1lz0aDpYe2l.eyePH2HFmBBY1racTDqIXWWZLWgtZsu', 'kullanici', '2026-10-20 08:12:00'),
    ('mehmet_demir', 'Mehmet Demir', 'mehmet.demir@ornek.com', '$2y$10$kIkIhKNP9n1lz0aDpYe2l.eyePH2HFmBBY1racTDqIXWWZLWgtZsu', 'kullanici', '2026-10-21 14:30:00'),
    ('zeynep_celik', 'Zeynep Çelik', 'zeynep.celik@ornek.com', '$2y$10$kIkIhKNP9n1lz0aDpYe2l.eyePH2HFmBBY1racTDqIXWWZLWgtZsu', 'kullanici', '2026-10-23 19:05:00'),
    ('emre_yilmaz', 'Emre Yılmaz', 'emre.yilmaz@ornek.com', '$2y$10$kIkIhKNP9n1lz0aDpYe2l.eyePH2HFmBBY1racTDqIXWWZLWgtZsu', 'kullanici', '2026-10-26 10:47:00'),
    ('elif_arslan', 'Elif Arslan', 'elif.arslan@ornek.com', '$2y$10$kIkIhKNP9n1lz0aDpYe2l.eyePH2HFmBBY1racTDqIXWWZLWgtZsu', 'kullanici', '2026-11-02 21:18:00');
