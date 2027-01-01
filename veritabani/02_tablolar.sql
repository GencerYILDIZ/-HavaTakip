-- =====================================================================
--  HavaTakip veritabanı — 2/8: 02_tablolar.sql
--  8 tabloyu, birincil ve yabancı anahtarlarıyla oluşturur (eski tabloları siler)
--
--  Dosyalar numara sırasıyla içe aktarılır (01 → 08).
--  Hepsi bir arada: proje klasöründeki kurulum.sql
-- =====================================================================

USE hava_takip;

-- ---------------------------------------------------------------------
-- 2) Tablolar
--    Her tabloda id: birincil anahtar ve otomatik artan (AUTO_INCREMENT).
--    "kod" sütunları sitenin adres çubuğunda kullandığı anahtarlardır
--    (ör. il.php?il=trabzon&ilce=akcaabat).
-- ---------------------------------------------------------------------

-- Tekrar kurulumda eski tabloları sil (yabancı anahtarlar silme sırasını
-- kısıtlamasın diye kontrol geçici olarak kapatılır)
SET FOREIGN_KEY_CHECKS = 0;
DROP VIEW  IF EXISTS takip_listesi;
DROP TABLE IF EXISTS takip_uyarilari, takipler, kullanicilar, ilceler, iller, bolgeler, kategoriler, uyari_turleri;
SET FOREIGN_KEY_CHECKS = 1;

-- 7 coğrafi bölge
CREATE TABLE bolgeler (
    id       TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    kod      VARCHAR(20)      NOT NULL,
    ad       VARCHAR(30)      NOT NULL,
    aciklama VARCHAR(150)     NOT NULL DEFAULT '',
    PRIMARY KEY (id),
    UNIQUE KEY uq_bolge_kod (kod)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_turkish_ci
  COMMENT = 'Türkiye''nin 7 coğrafi bölgesi';

-- 81 il; her il bir bölgeye bağlıdır
CREATE TABLE iller (
    id       TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    bolge_id TINYINT UNSIGNED NOT NULL,
    kod      VARCHAR(30)      NOT NULL,
    ad       VARCHAR(30)      NOT NULL,
    enlem    DECIMAL(7,4)     NOT NULL,
    boylam   DECIMAL(7,4)     NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_il_kod (kod),
    KEY idx_il_bolge (bolge_id),
    CONSTRAINT fk_il_bolge FOREIGN KEY (bolge_id) REFERENCES bolgeler (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_turkish_ci
  COMMENT = '81 il ve merkez koordinatları';

-- 973 ilçe; her ilçe bir ile bağlıdır. Aynı ilçe adı farklı illerde
-- olabildiği için (ör. Kemalpaşa: İzmir ve Artvin) kod il içinde benzersizdir.
CREATE TABLE ilceler (
    id     SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    il_id  TINYINT UNSIGNED  NOT NULL,
    kod    VARCHAR(40)       NOT NULL,
    ad     VARCHAR(40)       NOT NULL,
    enlem  DECIMAL(7,4)      NOT NULL,
    boylam DECIMAL(7,4)      NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_ilce_il_kod (il_id, kod),
    CONSTRAINT fk_ilce_il FOREIGN KEY (il_id) REFERENCES iller (id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_turkish_ci
  COMMENT = '973 ilçe ve merkez koordinatları';

-- Takip kategorileri (Ev, İş / Okul, Aile, Seyahat, Diğer)
CREATE TABLE kategoriler (
    id  TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    kod VARCHAR(20)      NOT NULL,
    ad  VARCHAR(30)      NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_kategori_kod (kod)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_turkish_ci;

-- Uyarı türleri (Yağış, Don / buzlanma, Kuvvetli rüzgâr, Aşırı sıcak)
CREATE TABLE uyari_turleri (
    id  TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    kod VARCHAR(20)      NOT NULL,
    ad  VARCHAR(30)      NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_uyari_kod (kod)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_turkish_ci;

-- Site hesapları. Parola açık yazılmaz; PHP password_hash() ile üretilen
-- bcrypt özeti (60 karakter) saklanır.
CREATE TABLE kullanicilar (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kullanici_adi VARCHAR(20)  NOT NULL,
    ad_soyad      VARCHAR(50)  NOT NULL,
    eposta        VARCHAR(80)  NOT NULL,
    parola        VARCHAR(255) NOT NULL,
    rol           ENUM('admin', 'kullanici') NOT NULL DEFAULT 'kullanici',
    kayit_tarihi  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_kullanici_adi (kullanici_adi),
    UNIQUE KEY uq_eposta (eposta)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_turkish_ci
  COMMENT = 'Site hesapları';

-- ANA KAYIT TABLOSU: kullanıcıların takip ettiği yerler
CREATE TABLE takipler (
    id           INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    kullanici_id INT UNSIGNED      NOT NULL,              -- kaydın sahibi
    il_id        TINYINT UNSIGNED  NOT NULL,
    ilce_id      SMALLINT UNSIGNED NULL DEFAULT NULL,     -- NULL = il merkezi takip edilir
    baslik       VARCHAR(40)       NOT NULL,              -- takip adı, 2–40 karakter
    kategori_id  TINYINT UNSIGNED  NOT NULL,
    durum        ENUM('aktif', 'pasif') NOT NULL DEFAULT 'aktif',  -- pasif = Duraklatıldı
    yagis_esigi  TINYINT UNSIGNED  NOT NULL DEFAULT 50,   -- yağış ihtimali eşiği (%)
    aciklama     VARCHAR(200)      NOT NULL DEFAULT '',
    eklenme      DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    guncelleme   DATETIME          NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_takip_kullanici (kullanici_id, kategori_id, durum),  -- Takip Listem + filtre
    KEY idx_takip_il (il_id),
    KEY idx_takip_ilce (ilce_id),
    KEY idx_takip_kategori (kategori_id),
    CONSTRAINT chk_yagis_esigi CHECK (yagis_esigi BETWEEN 10 AND 100),
    -- Kullanıcı silinince kayıtları da silinir
    CONSTRAINT fk_takip_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_takip_il FOREIGN KEY (il_id) REFERENCES iller (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    -- İlçe kaldırılırsa kayıt il merkezini takip etmeye devam eder
    CONSTRAINT fk_takip_ilce FOREIGN KEY (ilce_id) REFERENCES ilceler (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_takip_kategori FOREIGN KEY (kategori_id) REFERENCES kategoriler (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_turkish_ci
  COMMENT = 'Kullanıcıların takip ettiği il / ilçe kayıtları';

-- Bir takip kaydında hangi uyarıların açık olduğu (çoka-çok ilişki)
CREATE TABLE takip_uyarilari (
    takip_id      INT UNSIGNED     NOT NULL,
    uyari_turu_id TINYINT UNSIGNED NOT NULL,
    PRIMARY KEY (takip_id, uyari_turu_id),               -- aynı uyarı bir kayıtta bir kez
    KEY idx_tu_uyari (uyari_turu_id),
    CONSTRAINT fk_tu_takip FOREIGN KEY (takip_id) REFERENCES takipler (id)
        ON UPDATE CASCADE ON DELETE CASCADE,             -- kayıt silinince uyarıları da silinir
    CONSTRAINT fk_tu_uyari FOREIGN KEY (uyari_turu_id) REFERENCES uyari_turleri (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_turkish_ci;
