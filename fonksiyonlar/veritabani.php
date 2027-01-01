<?php
/*
 * fonksiyonlar/veritabani.php
 * Sorgu yardımcıları ve veritabanından okunan sabit listeler.
 * Bağlantının kendisi (ayarlar ve vt() fonksiyonu) proje klasöründeki baglanti.php dosyasındadır.
 *
 * Tüm sorgular hazırlanmış ifade (prepare + execute) ile çalışır; kullanıcıdan gelen
 * değerler sorgu metnine eklenmez, "?" yer tutucularıyla ayrı gönderilir (SQL enjeksiyonuna karşı).
 */

/**
 * Sorguyu hazırlar, değerleri gönderir ve sonucu (PDOStatement) döndürür.
 * Örnek: vtSorgu('SELECT * FROM takipler WHERE id = ?', [3])->fetch();
 */
function vtSorgu($sql, $degerler = [])
{
    $ifade = vt()->prepare($sql);
    $ifade->execute($degerler);
    return $ifade;
}

/**
 * Bir sabit tablodaki satırın id'sini "kod" sütunundan bulur (yoksa null).
 * Örnek: kodaGoreId('iller', 'trabzon') → 57
 * Tablo adı sorguya doğrudan yazıldığı için yalnızca izin verilen tablolar kabul edilir.
 */
function kodaGoreId($tablo, $kod)
{
    if (!in_array($tablo, ['bolgeler', 'iller', 'kategoriler', 'uyari_turleri'], true)) {
        return null;
    }
    $id = vtSorgu('SELECT id FROM ' . $tablo . ' WHERE kod = ?', [$kod])->fetchColumn();
    return $id === false ? null : (int)$id;
}

/* ------------------------------------------------------------
 * SABİT LİSTELER (bölgeler, iller, ilçeler, kategoriler, uyarı türleri)
 * Sayfalar bu listeleri 2. haftadan beri dizi olarak kullanır; aynı biçimde
 * döndürülür, böylece sayfaların geri kalanı değişmeden çalışır.
 * ---------------------------------------------------------- */

/**
 * 7 bölge ve illeri:
 *   ['karadeniz' => ['ad' => 'Karadeniz', 'aciklama' => '...',
 *                    'iller' => ['trabzon' => ['ad' => 'Trabzon', 'lat' => 41.0, 'lon' => 39.72], ...]], ...]
 */
function bolgeleriOku()
{
    $bolgeler  = [];
    $bolgeKodu = [];   // bolge id → kod (illeri doğru bölgeye yerleştirmek için)
    foreach (vtSorgu('SELECT id, kod, ad, aciklama FROM bolgeler ORDER BY id') as $b) {
        $bolgeler[$b['kod']] = ['ad' => $b['ad'], 'aciklama' => $b['aciklama'], 'iller' => []];
        $bolgeKodu[$b['id']] = $b['kod'];
    }
    foreach (vtSorgu('SELECT bolge_id, kod, ad, enlem, boylam FROM iller ORDER BY id') as $il) {
        $bolgeler[$bolgeKodu[$il['bolge_id']]]['iller'][$il['kod']] = [
            'ad'  => $il['ad'],
            'lat' => (float)$il['enlem'],
            'lon' => (float)$il['boylam'],
        ];
    }
    return $bolgeler;
}

/**
 * İlçe adları, il koduna göre: ['adana' => ['Aladağ', 'Ceyhan', ...], ...]
 */
function ilceleriOku()
{
    $ilceler = [];
    $sql = 'SELECT i.kod AS il, c.ad
              FROM ilceler c
              JOIN iller i ON i.id = c.il_id
             ORDER BY c.id';
    foreach (vtSorgu($sql) as $satir) {
        $ilceler[$satir['il']][] = $satir['ad'];
    }
    return $ilceler;
}

/**
 * kod => ad listesi (kategoriler veya uyari_turleri): ['ev' => 'Ev', 'is' => 'İş / Okul', ...]
 */
function secenekleriOku($tablo)
{
    if (!in_array($tablo, ['kategoriler', 'uyari_turleri'], true)) {
        return [];
    }
    $liste = [];
    foreach (vtSorgu('SELECT kod, ad FROM ' . $tablo . ' ORDER BY id') as $satir) {
        $liste[$satir['kod']] = $satir['ad'];
    }
    return $liste;
}
