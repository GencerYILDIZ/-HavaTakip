<?php
/*
 * data.php — Uygulamanın kullandığı listeler
 *
 * 4. haftadan itibaren veriler MySQL veritabanındadır (hava_takip):
 *   bölgeler, iller ve ilçeler    → bolgeler, iller, ilceler tabloları
 *   kategoriler, uyarı türleri    → kategoriler, uyari_turleri tabloları
 *   kullanıcı hesapları           → kullanicilar tablosu      (fonksiyonlar/hesap.php)
 *   takip kayıtları ve uyarıları  → takipler, takip_uyarilari (fonksiyonlar/takip.php)
 *
 * Bu dosya sabit listeleri veritabanından okuyup sayfaların 2. haftadan beri kullandığı
 * dizilere yerleştirir (bkz. fonksiyonlar/veritabani.php):
 *
 *   $bolgeler['karadeniz']['iller']['trabzon'] = ['ad' => 'Trabzon', 'lat' => ..., 'lon' => ...]
 *   $ilceler['trabzon']                        = ['Akçaabat', 'Araklı', ...]
 *   $kategoriler                               = ['ev' => 'Ev', 'is' => 'İş / Okul', ...]
 *   $uyariTurleri                              = ['yagis' => 'Yağış', ...]
 *
 * Anahtarlar (karadeniz, trabzon, akcaabat...) adres çubuğunda kullanılır:
 *   il.php?il=trabzon&ilce=akcaabat
 */

$bolgeler     = bolgeleriOku();
$ilceler      = ilceleriOku();
$kategoriler  = secenekleriOku('kategoriler');
$uyariTurleri = secenekleriOku('uyari_turleri');

// Takip kaydının durumu. Veritabanında takipler.durum sütunu ENUM('aktif', 'pasif') olarak tanımlıdır.
$durumlar = [
    'aktif' => 'Aktif',
    'pasif' => 'Duraklatıldı',
];
