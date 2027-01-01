-- =====================================================================
--  HavaTakip veritabanı — 7/8: 07_gorunum.sql
--  takip_listesi görünümü (VIEW): kayıtlar id yerine adlarla
--
--  Dosyalar numara sırasıyla içe aktarılır (01 → 08).
--  Hepsi bir arada: proje klasöründeki kurulum.sql
-- =====================================================================

USE hava_takip;

-- ---------------------------------------------------------------------
-- 7) Okunabilir liste (VIEW): id'ler yerine adlar
--    phpMyAdmin'de soldaki "takip_listesi" görünümüne tıklayınca
--    kayıtlar kullanıcı adı, il, ilçe, kategori ve uyarılarıyla görünür.
-- ---------------------------------------------------------------------
CREATE VIEW takip_listesi AS
SELECT
    t.id,
    k.kullanici_adi,
    k.ad_soyad,
    i.ad                         AS il,
    COALESCE(c.ad, 'İl merkezi') AS ilce,
    t.baslik,
    kt.ad                        AS kategori,
    IF(t.durum = 'aktif', 'Aktif', 'Duraklatıldı') AS durum,
    (SELECT GROUP_CONCAT(u.ad ORDER BY u.id SEPARATOR ', ')
       FROM takip_uyarilari tu
       JOIN uyari_turleri u ON u.id = tu.uyari_turu_id
      WHERE tu.takip_id = t.id)  AS uyarilar,
    t.yagis_esigi,
    t.aciklama,
    t.eklenme,
    t.guncelleme
FROM takipler t
JOIN kullanicilar k  ON k.id  = t.kullanici_id
JOIN iller i         ON i.id  = t.il_id
LEFT JOIN ilceler c  ON c.id  = t.ilce_id
JOIN kategoriler kt  ON kt.id = t.kategori_id;
