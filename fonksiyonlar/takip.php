<?php
/*
 * fonksiyonlar/takip.php
 * Takip listesi: kullanıcıya özel kayıtları okuma, ekleme, güncelleme, silme,
 * doğrulama, filtreleme ve sayma fonksiyonları.
 *
 * Kayıtlar MySQL'de iki tabloda tutulur:
 *   takipler        : kaydın kendisi (sahibi, il, ilçe, ad, kategori, durum, eşik, açıklama, tarihler)
 *   takip_uyarilari : kayıtta seçili uyarılar (bir kayıtta birden çok uyarı → ayrı tablo)
 * Tablolar il, ilçe, kategori ve kullanıcıyı id ile tutar; sayfalar ise 2. haftadan beri
 * kodlarla çalışır. Bu dosya ikisi arasında çeviri yapar. Sayfalara giden kayıt biçimi:
 *   [3 => ['id' => 3, 'il' => 'trabzon', 'ilce' => 'akcaabat', 'baslik' => 'Annemler',
 *          'kategori' => 'aile', 'durum' => 'aktif', 'uyarilar' => ['yagis', 'ruzgar'],
 *          'yagisEsigi' => 70, 'aciklama' => '', 'eklenme' => '2026-10-22 12:05', 'guncelleme' => null]]
 *   ('ilce' boşsa il merkezi takip edilir; tabloda ilce_id NULL'dır.)
 */

/**
 * READ — Bir kullanıcının tüm takip kayıtları (id'ye göre dizi; kaydı yoksa boş dizi).
 *
 * Aynı sayfada liste birkaç kez gerekir (navbar sayacı, bildirimler, sayfanın kendisi);
 * veritabanına her seferinde sorulmasın diye sonuç sayfa boyunca saklanır (static).
 * Kayıt eklenince / değişince / silinince $yenile = true ile yeniden okunur.
 */
function kullaniciListesi($kullaniciAdi, $yenile = false)
{
    static $onbellek = [];
    if (!$yenile && isset($onbellek[$kullaniciAdi])) {
        return $onbellek[$kullaniciAdi];
    }

    // 1) Kayıtlar: id'ler JOIN ile kodlara çevrilir (ilçe seçilmemişse LEFT JOIN boş döner)
    $sql = 'SELECT t.id, i.kod AS il, c.kod AS ilce, t.baslik, kt.kod AS kategori, t.durum,
                   t.yagis_esigi, t.aciklama, t.eklenme, t.guncelleme
              FROM takipler t
              JOIN kullanicilar k  ON k.id  = t.kullanici_id
              JOIN iller i         ON i.id  = t.il_id
              LEFT JOIN ilceler c  ON c.id  = t.ilce_id
              JOIN kategoriler kt  ON kt.id = t.kategori_id
             WHERE k.kullanici_adi = ?
             ORDER BY t.id';
    $liste = [];
    foreach (vtSorgu($sql, [$kullaniciAdi]) as $satir) {
        $liste[(int)$satir['id']] = [
            'id'         => (int)$satir['id'],
            'il'         => $satir['il'],
            'ilce'       => $satir['ilce'] ?? '',
            'baslik'     => $satir['baslik'],
            'kategori'   => $satir['kategori'],
            'durum'      => $satir['durum'],
            'uyarilar'   => [],
            'yagisEsigi' => (int)$satir['yagis_esigi'],
            'aciklama'   => $satir['aciklama'],
            'eklenme'    => substr($satir['eklenme'], 0, 16),   // "2026-10-22 12:05"
            'guncelleme' => $satir['guncelleme'] === null ? null : substr($satir['guncelleme'], 0, 16),
        ];
    }

    // 2) Uyarılar: kullanıcının tüm kayıtlarınınki tek sorguyla alınıp kayıtlara dağıtılır
    $sql = 'SELECT tu.takip_id, u.kod
              FROM takip_uyarilari tu
              JOIN uyari_turleri u ON u.id = tu.uyari_turu_id
              JOIN takipler t      ON t.id = tu.takip_id
              JOIN kullanicilar k  ON k.id = t.kullanici_id
             WHERE k.kullanici_adi = ?
             ORDER BY tu.takip_id, u.id';
    foreach (vtSorgu($sql, [$kullaniciAdi]) as $satir) {
        $liste[(int)$satir['takip_id']]['uyarilar'][] = $satir['kod'];
    }

    $onbellek[$kullaniciAdi] = $liste;
    return $liste;
}

/**
 * Formdan gelen ham veriyi doğrular.
 *
 * Dönüş: ['hatalar' => [...], 'veri' => [...]]
 *   hatalar : alan adı => hata mesajı (boşsa form geçerlidir)
 *   veri    : temizlenmiş, kaydedilmeye hazır değerler
 */
function takipDogrula($girdi, $bolgeler, $kategoriler, $durumlar, $uyariTurleri, $mevcutKayitlar, $ilceler = [])
{
    $hatalar = [];

    // Gelen değerleri al ve baştaki/sondaki boşlukları temizle
    $il        = trim($girdi['il'] ?? '');
    $ilce      = trim($girdi['ilce'] ?? '');
    $baslik    = trim($girdi['baslik'] ?? '');
    $kategori  = trim($girdi['kategori'] ?? '');
    $durum     = trim($girdi['durum'] ?? '');
    $aciklama  = trim($girdi['aciklama'] ?? '');
    $esikMetin = trim($girdi['yagisEsigi'] ?? '');

    // Onay kutuları seçilmezse hiç gönderilmez; gelen değer dizi değilse boş dizi kabul et
    $uyarilar = $girdi['uyarilar'] ?? [];
    if (!is_array($uyarilar)) {
        $uyarilar = [];
    }

    // 1) İl: zorunlu ve listede olmalı
    if ($il === '') {
        $hatalar['il'] = 'Lütfen takip etmek istediğiniz ili seçin.';
    } elseif (ilBul($bolgeler, $il) === null) {
        $hatalar['il'] = 'Geçersiz bir il seçildi.';
    }

    // 1b) İlçe: isteğe bağlı (boş = il merkezi); seçildiyse o ilin ilçelerinden biri olmalı
    if ($ilce == 'merkez') {
        $ilce = '';
    }
    if ($ilce !== '' && !isset($hatalar['il']) && !isset(ilceListesi($ilceler, $il)[$ilce])) {
        $hatalar['ilce'] = 'Seçilen ilçe bu ile ait değil. Lütfen ilçeyi yeniden seçin.';
    }

    // 2) Başlık: zorunlu, 2–40 karakter
    if ($baslik === '') {
        $hatalar['baslik'] = 'Takip adı boş bırakılamaz.';
    } elseif (mb_strlen($baslik) < 2) {
        $hatalar['baslik'] = 'Takip adı en az 2 karakter olmalıdır.';
    } elseif (mb_strlen($baslik) > 40) {
        $hatalar['baslik'] = 'Takip adı en fazla 40 karakter olabilir (şu an ' . mb_strlen($baslik) . ').';
    } else {
        // Aynı yer (il + ilçe) için aynı adla ikinci bir kayıt olmasın
        foreach ($mevcutKayitlar as $kayit) {
            if ($kayit['il'] == $il && ($kayit['ilce'] ?? '') == $ilce && mb_strtolower($kayit['baslik']) == mb_strtolower($baslik)) {
                $hatalar['baslik'] = 'Bu yer için "' . $baslik . '" adıyla zaten bir takip kaydınız var.';
                break;
            }
        }
    }

    // 3) Kategori ve durum: zorunlu ve izin verilen değerlerden biri olmalı
    if ($kategori === '') {
        $hatalar['kategori'] = 'Lütfen bir kategori seçin.';
    } elseif (!isset($kategoriler[$kategori])) {
        $hatalar['kategori'] = 'Geçersiz bir kategori seçildi.';
    }

    if ($durum === '') {
        $hatalar['durum'] = 'Lütfen takibin durumunu seçin.';
    } elseif (!isset($durumlar[$durum])) {
        $hatalar['durum'] = 'Geçersiz bir durum seçildi.';
    }

    // 4) Uyarılar: her biri listede olmalı; aktif takipte en az bir uyarı seçilmeli
    $temizUyarilar = [];
    foreach ($uyarilar as $u) {
        if (isset($uyariTurleri[$u])) {
            $temizUyarilar[] = $u;
        } else {
            $hatalar['uyarilar'] = 'Geçersiz bir uyarı türü seçildi.';
        }
    }
    if (!isset($hatalar['uyarilar']) && $durum == 'aktif' && count($temizUyarilar) == 0) {
        $hatalar['uyarilar'] = 'Aktif bir takip için en az bir uyarı türü seçin.';
    }

    // 5) Yağış eşiği: yağış uyarısı seçildiyse 10–100 arası tam sayı olmalı
    $yagisEsigi = 50;
    if (in_array('yagis', $temizUyarilar)) {
        if ($esikMetin === '') {
            $hatalar['yagisEsigi'] = 'Yağış uyarısı için bir eşik değeri girin.';
        } else {
            $sayi = filter_var($esikMetin, FILTER_VALIDATE_INT, ['options' => ['min_range' => 10, 'max_range' => 100]]);
            if ($sayi === false) {
                $hatalar['yagisEsigi'] = 'Yağış eşiği 10 ile 100 arasında bir tam sayı olmalıdır.';
            } else {
                $yagisEsigi = $sayi;
            }
        }
    }

    // 6) Açıklama: isteğe bağlı, en fazla 200 karakter
    if (mb_strlen($aciklama) > 200) {
        $hatalar['aciklama'] = 'Açıklama en fazla 200 karakter olabilir (şu an ' . mb_strlen($aciklama) . ').';
    }

    return [
        'hatalar' => $hatalar,
        'veri'    => [
            'il'         => $il,
            'ilce'       => $ilce,
            'baslik'     => $baslik,
            'kategori'   => $kategori,
            'durum'      => $durum,
            'uyarilar'   => $temizUyarilar,
            'yagisEsigi' => $yagisEsigi,
            'aciklama'   => $aciklama,
        ],
    ];
}

/**
 * Kaydın sahibi olacak kullanıcının numarası (takipler.kullanici_id).
 * Kullanıcı kendi kaydında işlem yapıyorsa numara OTURUMDAN alınır (formdan gelmez,
 * değiştirilemez). Yalnızca yönetici başka bir kullanıcının kaydını sildiğinde
 * (yönetim paneli) o kullanıcının numarası veritabanından bulunur.
 */
function takipSahibiId($kullaniciAdi)
{
    global $kullanicilar;
    $oturum = aktifKullanici();
    if ($oturum !== null && $oturum['kullaniciAdi'] === $kullaniciAdi && aktifKullaniciId() > 0) {
        return aktifKullaniciId();
    }
    return (int)($kullanicilar[$kullaniciAdi]['id'] ?? 0);
}

/**
 * Kaydın sütun değerleri: formdaki kodlar (il, ilçe, kategori) tablo id'lerine çevrilir.
 * Dönüş: ['il_id' => 57, 'ilce_id' => 740 veya null, 'kategori_id' => 3]
 */
function takipKimlikleri($veri)
{
    $ilId    = kodaGoreId('iller', $veri['il']);
    $ilceId  = null;
    if ($veri['ilce'] !== '') {
        $bulunan = vtSorgu('SELECT id FROM ilceler WHERE il_id = ? AND kod = ?', [$ilId, $veri['ilce']])->fetchColumn();
        $ilceId  = $bulunan === false ? null : (int)$bulunan;
    }
    return ['il_id' => $ilId, 'ilce_id' => $ilceId, 'kategori_id' => kodaGoreId('kategoriler', $veri['kategori'])];
}

/**
 * Kaydın uyarılarını takip_uyarilari tablosuna yazar (önce eskiler silinir).
 */
function takipUyarilariniYaz($takipId, $uyarilar)
{
    vtSorgu('DELETE FROM takip_uyarilari WHERE takip_id = ?', [$takipId]);
    foreach ($uyarilar as $kod) {
        vtSorgu('INSERT INTO takip_uyarilari (takip_id, uyari_turu_id) VALUES (?, ?)',
                [$takipId, kodaGoreId('uyari_turleri', $kod)]);
    }
}

/**
 * CREATE — Doğrulanmış kaydı takipler tablosuna ekler ve yeni kaydın id'sini döndürür.
 * Kayıt ve uyarıları tek işlem (transaction) olarak yazılır: biri başarısız olursa hiçbiri kalmaz.
 */
function takipEkle($kullaniciAdi, $veri)
{
    $k = takipKimlikleri($veri);

    $sql = 'INSERT INTO takipler
                (kullanici_id, il_id, ilce_id, baslik, kategori_id, durum, yagis_esigi, aciklama, eklenme)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)';

    vt()->beginTransaction();
    try {
        vtSorgu($sql, [
            takipSahibiId($kullaniciAdi), $k['il_id'], $k['ilce_id'], $veri['baslik'],
            $k['kategori_id'], $veri['durum'], $veri['yagisEsigi'], $veri['aciklama'], date('Y-m-d H:i:s'),
        ]);
        $id = (int)vt()->lastInsertId();
        takipUyarilariniYaz($id, $veri['uyarilar']);
        vt()->commit();
    } catch (PDOException $hata) {
        vt()->rollBack();
        throw $hata;
    }

    kullaniciListesi($kullaniciAdi, true);
    return $id;
}

/**
 * UPDATE — Doğrulanmış yeni değerleri mevcut kaydın üzerine yazar (ekle.php?id=… düzenleme formu).
 * Kaydın numarası ve eklenme tarihi değişmez; düzenlenme zamanı 'guncelleme' sütununa yazılır.
 * Kayıt yoksa ya da başka bir kullanıcınınsa false döner.
 */
function takipGuncelle($kullaniciAdi, $id, $veri)
{
    if (!isset(kullaniciListesi($kullaniciAdi)[$id])) {
        return false;
    }
    $k = takipKimlikleri($veri);

    $sql = 'UPDATE takipler
               SET il_id = ?, ilce_id = ?, baslik = ?, kategori_id = ?, durum = ?,
                   yagis_esigi = ?, aciklama = ?, guncelleme = ?
             WHERE id = ? AND kullanici_id = ?';

    vt()->beginTransaction();
    try {
        vtSorgu($sql, [
            $k['il_id'], $k['ilce_id'], $veri['baslik'], $k['kategori_id'], $veri['durum'],
            $veri['yagisEsigi'], $veri['aciklama'], date('Y-m-d H:i:s'),
            $id, takipSahibiId($kullaniciAdi),
        ]);
        takipUyarilariniYaz($id, $veri['uyarilar']);
        vt()->commit();
    } catch (PDOException $hata) {
        vt()->rollBack();
        throw $hata;
    }

    kullaniciListesi($kullaniciAdi, true);
    return true;
}

/**
 * DELETE — Kullanıcının bir kaydını siler. Kaydın uyarıları da silinir
 * (takip_uyarilari tablosundaki yabancı anahtar ON DELETE CASCADE).
 * Silinen kaydı döndürür; kayıt yoksa ya da başka bir kullanıcınınsa null döner.
 */
function takipSil($kullaniciAdi, $id)
{
    $liste = kullaniciListesi($kullaniciAdi);
    if (!isset($liste[$id])) {
        return null;
    }
    vtSorgu('DELETE FROM takipler WHERE id = ? AND kullanici_id = ?', [$id, takipSahibiId($kullaniciAdi)]);
    kullaniciListesi($kullaniciAdi, true);
    return $liste[$id];
}

/**
 * UPDATE — Bir kaydın durumunu değiştirir (Aktif ⇄ Duraklatıldı).
 * Dönüş: true (değişti) · null (kayıt yok) · 'uyari-yok' (aktif kayıtta en az bir uyarı olmalı)
 */
function takipDurumDegistir($kullaniciAdi, $id, $durum)
{
    $liste = kullaniciListesi($kullaniciAdi);
    if (!isset($liste[$id])) {
        return null;
    }
    // Ekleme formundaki kural burada da geçerli: aktif bir takipte en az bir uyarı seçili olmalı
    if ($durum == 'aktif' && count($liste[$id]['uyarilar']) == 0) {
        return 'uyari-yok';
    }
    vtSorgu('UPDATE takipler SET durum = ?, guncelleme = ? WHERE id = ? AND kullanici_id = ?',
            [$durum, date('Y-m-d H:i:s'), $id, takipSahibiId($kullaniciAdi)]);
    kullaniciListesi($kullaniciAdi, true);
    return true;
}

/* ----------------------------------------------------------------------
 * ARAMA, FİLTRE VE SIRALAMA (4. hafta) — MySQL'de yapılır
 * -------------------------------------------------------------------- */

/**
 * Sıralama seçenekleri kodda önceden belirlenir (beyaz liste).
 * Adres çubuğundan yalnızca anahtar gelir (?sirala=eski); ORDER BY'a yazılan SQL parçası
 * kullanıcıdan değil bu diziden alınır. Listede olmayan bir değer gelirse varsayılan kullanılır.
 */
const TAKIP_SIRALAMALARI = [
    'yeni'      => ['ad' => 'Eklenme tarihi: yeniden eskiye', 'sql' => 't.eklenme DESC, t.id DESC'],
    'eski'      => ['ad' => 'Eklenme tarihi: eskiden yeniye', 'sql' => 't.eklenme ASC, t.id ASC'],
    'id_azalan' => ['ad' => 'Kayıt no: büyükten küçüğe',      'sql' => 't.id DESC'],
    'id_artan'  => ['ad' => 'Kayıt no: küçükten büyüğe',      'sql' => 't.id ASC'],
];
const TAKIP_VARSAYILAN_SIRALAMA = 'yeni';

/**
 * Kullanıcının kayıtlarında kelimeyle arar, kategori / duruma göre süzer ve sıralar.
 * Hepsi tek bir SELECT sorgusunda yapılır; boş bırakılan ölçüt uygulanmaz.
 *
 *   $aranan   : takip adı, açıklama, il veya ilçe adında geçen kelime (ör. "ev", "Trabzon")
 *   $kategori : kategori kodu ('ev', 'is' …) ya da ''
 *   $durum    : 'aktif', 'pasif' ya da ''
 *   $siralama : TAKIP_SIRALAMALARI anahtarı
 *
 * Kayıt sahibi sunucuda kontrol edilir: WHERE k.kullanici_adi = ? (oturumdaki kullanıcı).
 * Dönüş: sıralı kayıt dizisi [id => kayıt] (kullaniciListesi() biçiminde, uyarılarıyla).
 */
function takipAra($kullaniciAdi, $aranan, $kategori, $durum, $siralama)
{
    $kosullar = ['k.kullanici_adi = ?'];
    $degerler = [$kullaniciAdi];

    if ($aranan !== '') {
        // % ve _ LIKE'ta özel karakterdir; kullanıcı yazdıysa düz karakter olarak aransın
        $kalip = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $aranan) . '%';
        $kosullar[] = "(t.baslik LIKE ? ESCAPE '!' OR t.aciklama LIKE ? ESCAPE '!'
                        OR i.ad LIKE ? ESCAPE '!' OR c.ad LIKE ? ESCAPE '!')";
        array_push($degerler, $kalip, $kalip, $kalip, $kalip);
    }
    if ($kategori !== '') {
        $kosullar[] = 'kt.kod = ?';
        $degerler[] = $kategori;
    }
    if ($durum !== '') {
        $kosullar[] = 't.durum = ?';
        $degerler[] = $durum;
    }
    $siralamaSql = (TAKIP_SIRALAMALARI[$siralama] ?? TAKIP_SIRALAMALARI[TAKIP_VARSAYILAN_SIRALAMA])['sql'];

    $sql = 'SELECT t.id
              FROM takipler t
              JOIN kullanicilar k  ON k.id  = t.kullanici_id
              JOIN iller i         ON i.id  = t.il_id
              LEFT JOIN ilceler c  ON c.id  = t.ilce_id
              JOIN kategoriler kt  ON kt.id = t.kategori_id
             WHERE ' . implode(' AND ', $kosullar) . '
             ORDER BY ' . $siralamaSql;

    // Bulunan id'ler, sorgudaki sırayla kaydın tüm bilgileriyle (uyarılar dahil) döndürülür
    $tumu  = kullaniciListesi($kullaniciAdi);
    $sonuc = [];
    foreach (vtSorgu($sql, $degerler) as $satir) {
        $id = (int)$satir['id'];
        if (isset($tumu[$id])) {
            $sonuc[$id] = $tumu[$id];
        }
    }
    return $sonuc;
}

/**
 * Toplam, duruma göre ve kategoriye göre kayıt sayılarını hesaplar.
 * Dönüş: ['toplam' => 7, 'durum' => ['aktif' => 5, 'pasif' => 2], 'kategori' => ['ev' => 1, ...]]
 */
function takipSayaclari($kayitlar, $kategoriler, $durumlar)
{
    $sayac = ['toplam' => count($kayitlar), 'durum' => [], 'kategori' => []];

    // Önce her değeri 0 ile başlat, böylece hiç kaydı olmayanlar da 0 görünür
    foreach ($durumlar as $kod => $ad) {
        $sayac['durum'][$kod] = 0;
    }
    foreach ($kategoriler as $kod => $ad) {
        $sayac['kategori'][$kod] = 0;
    }

    foreach ($kayitlar as $kayit) {
        $sayac['durum'][$kayit['durum']]++;
        $sayac['kategori'][$kayit['kategori']]++;
    }
    return $sayac;
}

/**
 * Bir takip kaydının kullanıcının seçtiği uyarılara göre bugün tetiklenen uyarılarını bulur.
 * $hava: bolgeHavaGetir() sonucundaki tek bir konumun verisi.
 * Duraklatılmış kayıtlarda uyarı üretilmez.
 */
function takipUyarilari($kayit, $hava)
{
    $sonuc = [];
    if ($kayit['durum'] != 'aktif' || $hava === null) {
        return $sonuc;
    }

    $g      = $hava['daily'];
    $yagis  = $g['precipitation_probability_max'][0] ?? 0;
    $enDus  = $g['temperature_2m_min'][0];
    $enYuk  = $g['temperature_2m_max'][0];
    $ruzgar = $g['wind_speed_10m_max'][0] ?? 0;

    foreach ($kayit['uyarilar'] as $u) {
        if ($u == 'yagis' && $yagis >= $kayit['yagisEsigi']) {
            $sonuc[] = ['tur' => 'semsiye', 'metin' => 'Bugün yağış ihtimali %' . $yagis . ' (eşiğiniz %' . $kayit['yagisEsigi'] . ').'];
        } elseif ($u == 'don' && $enDus <= 0) {
            $sonuc[] = ['tur' => 'soguk', 'metin' => 'Gece sıcaklık ' . round($enDus) . '°, don riski var.'];
        } elseif ($u == 'ruzgar' && $ruzgar >= 40) {
            $sonuc[] = ['tur' => 'ruzgar', 'metin' => 'Kuvvetli rüzgâr bekleniyor (' . round($ruzgar) . ' km/s).'];
        } elseif ($u == 'sicak' && $enYuk >= 32) {
            $sonuc[] = ['tur' => 'sicak', 'metin' => 'Sıcaklık ' . round($enYuk) . '° olacak, aşırı sıcak.'];
        }
    }
    return $sonuc;
}

/**
 * "2026-10-24 10:00" → "24 Ekim, 10:00"
 */
function eklenmeTarihi($zaman)
{
    return kisaTarih($zaman) . ', ' . date('H:i', strtotime($zaman));
}

/* ----------------------------------------------------------------------
 * Takip kaydının yeri (il veya ilçe)
 * -------------------------------------------------------------------- */

/**
 * Kaydın gösterilecek yer adı: "Çankaya, Ankara" ya da yalnızca "Ankara".
 */
function takipYerAdi($kayit, $bolgeler, $ilceler)
{
    $ilBilgi = ilBul($bolgeler, $kayit['il']);
    $ilAdi   = $ilBilgi['il']['ad'] ?? $kayit['il'];
    $ilce    = $kayit['ilce'] ?? '';
    if ($ilce === '') {
        return $ilAdi;
    }
    $ilceAdi = ilceListesi($ilceler, $kayit['il'])[$ilce] ?? '';
    return $ilceAdi !== '' ? $ilceAdi . ', ' . $ilAdi : $ilAdi;
}

/**
 * Kaydın hava durumu sayfasının adresi: il.php?il=ankara&ilce=cankaya
 */
function takipAdresi($kayit)
{
    $ilce = $kayit['ilce'] ?? '';
    return 'il.php?il=' . $kayit['il'] . ($ilce !== '' ? '&ilce=' . $ilce : '');
}

/**
 * bolgeHavaGetir() için kaydın konumu: ['ad' => ..., 'lat' => ..., 'lon' => ...].
 * İlçe seçildiyse ilçenin koordinatı (önbellekten / geocoding), bulunamazsa il merkezi kullanılır.
 * İl geçersizse null.
 */
function takipKonumu($kayit, $bolgeler, $ilceler)
{
    $ilBilgi = ilBul($bolgeler, $kayit['il']);
    if ($ilBilgi === null) {
        return null;
    }
    $konum = $ilBilgi['il'];
    $ilce  = $kayit['ilce'] ?? '';
    if ($ilce !== '') {
        $ilceKonum = ilceKonumu($kayit['il'], $ilce, $bolgeler, $ilceler);
        if ($ilceKonum !== null) {
            $konum['lat'] = $ilceKonum['lat'];
            $konum['lon'] = $ilceKonum['lon'];
        }
        $konum['ad'] = takipYerAdi($kayit, $bolgeler, $ilceler);
    }
    return $konum;
}

