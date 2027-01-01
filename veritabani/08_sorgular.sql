-- =====================================================================
--  HavaTakip veritabanı — 8/8: 08_sorgular.sql
--  Kontrol sorguları (SELECT): tüm kayıtlar, id ile kayıt
--
--  Dosyalar numara sırasıyla içe aktarılır (01 → 08).
--  Hepsi bir arada: proje klasöründeki kurulum.sql
-- =====================================================================

USE hava_takip;

-- ---------------------------------------------------------------------
-- 8) Kontrol sorguları (SELECT)
-- ---------------------------------------------------------------------

-- 8a) Tüm takip kayıtları → 14 satır
SELECT * FROM takipler ORDER BY id;

-- 8b) Belirli bir id'ye sahip kayıt → yalnızca id = 3 (Ayşe Kaya · Trabzon / Akçaabat "Annemler")
SELECT * FROM takipler WHERE id = 3;

-- 8c) Aynı kayıt, ilişkili tablolardan adlarıyla birlikte
SELECT * FROM takip_listesi WHERE id = 3;

-- 8d) Bir kullanıcının kayıtları (Takip Listem sayfasının sorgusu)
SELECT * FROM takip_listesi WHERE kullanici_adi = 'mehmet_demir' ORDER BY id;
