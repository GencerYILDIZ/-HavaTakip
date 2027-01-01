-- =====================================================================
--  HavaTakip veritabanı — 4/8: 04_secenekler.sql
--  Sabit veriler: takip kategorileri ve uyarı türleri
--
--  Dosyalar numara sırasıyla içe aktarılır (01 → 08).
--  Hepsi bir arada: proje klasöründeki kurulum.sql
-- =====================================================================

USE hava_takip;

-- ---------------------------------------------------------------------
-- 4) Sabit veriler (INSERT): kategoriler ve uyarı türleri
-- ---------------------------------------------------------------------

INSERT INTO kategoriler (kod, ad) VALUES          -- id: 1 ev, 2 is, 3 aile, 4 seyahat, 5 diger
    ('ev', 'Ev'),
    ('is', 'İş / Okul'),
    ('aile', 'Aile'),
    ('seyahat', 'Seyahat'),
    ('diger', 'Diğer');

INSERT INTO uyari_turleri (kod, ad) VALUES        -- id: 1 yagis, 2 don, 3 ruzgar, 4 sicak
    ('yagis', 'Yağış'),
    ('don', 'Don / buzlanma'),
    ('ruzgar', 'Kuvvetli rüzgâr'),
    ('sicak', 'Aşırı sıcak');
