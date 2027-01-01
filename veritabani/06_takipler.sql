-- =====================================================================
--  HavaTakip veritabanı — 6/8: 06_takipler.sql
--  Örnek takip kayıtları (14 kayıt) ve kayıtların uyarıları
--
--  Dosyalar numara sırasıyla içe aktarılır (01 → 08).
--  Hepsi bir arada: proje klasöründeki kurulum.sql
-- =====================================================================

USE hava_takip;

-- ---------------------------------------------------------------------
-- 6) Örnek takip kayıtları (INSERT) — 14 kayıt, 6 kullanıcıya dağıtılmış
--    Sayılar ilgili tabloların id'leridir; satır sonundaki not hangi kayıt
--    olduğunu gösterir (kayıt no: kullanıcı · il / ilçe).
-- ---------------------------------------------------------------------
INSERT INTO takipler
    (kullanici_id, il_id, ilce_id, baslik, kategori_id, durum, yagis_esigi, aciklama, eklenme, guncelleme)
VALUES
    (2, 6, 89, 'Ev', 1, 'aktif', 60, 'Sabah vapura binmeden önce bakıyorum.', '2026-10-20 08:15:00', NULL), -- 1: ayse_kaya · İstanbul / Kadıköy
    (2, 6, 101, 'İş yeri', 2, 'aktif', 50, 'Ofis Mecidiyeköy''de, yağmurda yol uzuyor.', '2026-10-20 08:20:00', NULL), -- 2: ayse_kaya · İstanbul / Şişli
    (2, 57, 740, 'Annemler', 3, 'aktif', 70, '', '2026-10-22 12:05:00', '2026-11-04 18:40:00'), -- 3: ayse_kaya · Trabzon / Akçaabat
    (3, 29, 410, 'Okul', 2, 'aktif', 50, 'Kampüs yolu kışın buz tutuyor.', '2026-10-21 19:40:00', NULL), -- 4: mehmet_demir · Ankara / Çankaya
    (3, 65, 827, 'Kayak hafta sonu', 4, 'aktif', 50, 'Palandöken için kar ve rüzgâr durumu.', '2026-10-24 10:00:00', NULL), -- 5: mehmet_demir · Erzurum / Palandöken
    (3, 36, 506, 'Dedemin bahçesi', 3, 'pasif', 50, 'Kiraz ağaçları için don uyarısı.', '2026-10-28 16:25:00', '2026-11-15 09:10:00'), -- 6: mehmet_demir · Konya / Ereğli
    (4, 15, 219, 'Ev', 1, 'aktif', 50, '', '2026-10-23 19:10:00', NULL), -- 7: zeynep_celik · İzmir / Bornova
    (4, 18, 273, 'Yaz tatili', 4, 'pasif', 50, 'Temmuzda gideceğiz, şimdilik duraklattım.', '2026-10-23 21:30:00', NULL), -- 8: zeynep_celik · Muğla / Bodrum
    (4, 31, 454, 'Kampüs', 2, 'aktif', 40, 'Sabah 8 dersleri için.', '2026-11-01 07:55:00', NULL), -- 9: zeynep_celik · Eskişehir / Tepebaşı
    (5, 3, 40, 'Ev', 1, 'aktif', 60, '', '2026-10-26 10:50:00', NULL), -- 10: emre_yilmaz · Bursa / Nilüfer
    (5, 53, 693, 'Babaannem', 3, 'aktif', 80, 'Çay hasadı zamanı yağışı takip ediyoruz.', '2026-10-27 20:15:00', NULL), -- 11: emre_yilmaz · Rize / Çayeli
    (6, 21, 324, 'Ev', 1, 'aktif', 50, '', '2026-11-02 21:20:00', NULL), -- 12: elif_arslan · Antalya / Muratpaşa
    (6, 37, 531, 'Kapadokya gezisi', 4, 'aktif', 50, 'Balon turu rüzgâra bağlı.', '2026-11-03 09:30:00', '2026-11-20 22:05:00'), -- 13: elif_arslan · Nevşehir / Ürgüp
    (1, 29, NULL, 'Merkez ofis', 2, 'aktif', 60, 'Sunucu odası klima kontrolü için.', '2026-10-19 09:05:00', NULL); -- 14: admin · Ankara / il merkezi

-- Kayıtların uyarıları (24 satır): (takip_id, uyari_turu_id)
-- uyari_turu_id: 1 yağış, 2 don, 3 rüzgâr, 4 sıcak
INSERT INTO takip_uyarilari (takip_id, uyari_turu_id) VALUES
    (1, 1),
    (1, 3),
    (2, 1),
    (3, 1),
    (3, 3),
    (4, 2),
    (4, 1),
    (5, 2),
    (5, 3),
    (6, 2),
    (6, 4),
    (7, 4),
    (7, 3),
    (8, 4),
    (9, 2),
    (9, 1),
    (10, 1),
    (11, 1),
    (11, 3),
    (12, 4),
    (13, 3),
    (13, 2),
    (14, 2),
    (14, 1);
