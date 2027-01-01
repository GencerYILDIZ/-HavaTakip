# 🧪 HavaTakip — Test Senaryoları (TESTLER.md)

Bu dosyada ekleme, güncelleme, silme, arama, arama ile filtrenin birlikte kullanılması ve iki hesap arasındaki
erişim denemelerinin **adımları** ve **sonuçları** yer alır. 7. bölümde güvenlik testleri vardır.

**Testler iki şekilde yapılmıştır:**

1. **Otomatik test:** 0–6. bölümlerdeki 44 adımın ve 7. bölümdeki 29 güvenlik testinin hepsi, bir tarayıcıyı kendiliğinden kullanan test betiğiyle (Playwright)
   çalıştırılmıştır. Bu ortamda aynı tabloların **SQLite** kopyası ve örnek hava verisi kullanılmıştır. Son çalıştırma:
   1 Ocak 2027, 44 / 44 ve 29 / 29 başarılı. phpMyAdmin yazan adımlarda aynı sorgu test veritabanında çalıştırılmıştır.
2. **Elle test:** XAMPP (Apache + PHP 8 + MySQL/MariaDB) üzerinde, Brave tarayıcıda yapılmıştır. Ekran görüntüsü alınan
   adımlar: 0.1, 0.2, 1.5, 3.1, 3.2, 4.1, 4.3, 5.4, 5.6, 5.7, 5.8, 6.1, 6.3, 6.7. Bu adımlar tablolarda
   **✅ XAMPP** ile gösterilmiştir.

**Test hesapları** (yalnızca bu proje için oluşturulmuş örnek hesaplardır, gerçek kişi ve parola değildir):

| Hesap | Kullanıcı adı | Parola | Kendi kayıtları |
|---|---|---|---|
| Hesap A | `ayse_kaya` | `Deneme123` | 1 Ev (İstanbul / Kadıköy), 2 İş yeri (İstanbul / Şişli), 3 Annemler (Trabzon / Akçaabat) |
| Hesap B | `mehmet_demir` | `Deneme123` | 4 Okul (Ankara / Çankaya), 5 Kayak hafta sonu (Erzurum / Palandöken), 6 Dedemin bahçesi (Konya / Ereğli, duraklatılmış) |

> Numaralar `takipler` tablosundaki `id` değerleridir (`kurulum.sql` ile kurulduğunda).
> Testlere başlamadan önce `kurulum.sql` yeniden içe aktarılırsa veritabanı bu ilk hâline döner.

**Sonuç sütunu:** ✅ otomatik testte beklenen sonuç alındı · ✅ XAMPP: ayrıca XAMPP'ta elle denendi · ❌ alınmadı.

---

## 0. Kurulum (temiz veritabanı)

| # | Adımlar | Beklenen sonuç | Sonuç |
|---|---|---|---|
| 0.1 | phpMyAdmin'de `hava_takip` veritabanı varsa silinir; **İçe aktar** → `kurulum.sql` | 8 tablo oluşur; `kullanicilar` 6, `takipler` 14 satır | ✅ XAMPP |
| 0.2 | `SELECT kullanici_adi, parola FROM kullanicilar;` | Parolalar açık metin değil, `$2y$…` ile başlayan özet (password_hash) | ✅ XAMPP |
| 0.3 | Tarayıcıda proje adresi açılır | Ana sayfa hatasız açılır; bölgeler ve hava durumu görünür | ✅ |

## 1. Giriş, çıkış ve giriş zorunluluğu

| # | Adımlar | Beklenen sonuç | Sonuç |
|---|---|---|---|
| 1.1 | Giriş yapmadan `takip.php` açılır | Giriş sayfasına yönlendirilir: "Bu sayfayı görmek için giriş yapmalısınız." | ✅ |
| 1.2 | Giriş yapmadan `ekle.php?id=1` açılır | Giriş sayfasına yönlendirilir | ✅ |
| 1.3 | `ayse_kaya` + yanlış parola ile giriş denenir | "Kullanıcı adı veya parola hatalı. (Kalan deneme hakkı: 4)" — giriş yapılmaz (password_verify) | ✅ |
| 1.4 | `ayse_kaya` / `Deneme123` ile giriş yapılır | Giriş yapılır; navbar'da kullanıcı adı ve Takip Listem görünür | ✅ |
| 1.5 | Navbar › **Çıkış** → ardından `takip.php` açılır | "Çıkış yaptınız." mesajı; `takip.php` giriş sayfasına yönlendirir | ✅ XAMPP |

## 2. Ekleme (INSERT)

| # | Adımlar | Beklenen sonuç | Sonuç |
|---|---|---|---|
| 2.1 | Hesap A ile giriş → **+ Yeni takip ekle** → il Rize, ilçe Ardeşen, ad "Yayla evi", kategori Aile, Yağış (%65) + Kuvvetli rüzgâr, açıklama yazılır → **Takibe ekle** | "Yayla evi" takip listenize eklendi; kayıt listede en üstte | ✅ |
| 2.2 | Takip Listem sayfası yeniden açılır (F5) | Kayıt hâlâ listede (MySQL'den okunuyor) | ✅ |
| 2.3 | phpMyAdmin: `SELECT * FROM takipler ORDER BY id DESC LIMIT 1;` | Yeni satır; `kullanici_id` = 2 (Hesap A, oturumdaki kullanıcı) | ✅ |
| 2.4 | Form, **takip adı boş** bırakılarak gönderilir | "Takip adı boş bırakılamaz." — kayıt oluşmaz, diğer seçimler formda kalır | ✅ |
| 2.5 | Takip adına `<b>deneme</b>` yazılıp kaydedilir | Listede etiket olarak değil düz yazı olarak görünür (htmlspecialchars) | ✅ |

## 3. Güncelleme (UPDATE)

| # | Adımlar | Beklenen sonuç | Sonuç |
|---|---|---|---|
| 3.1 | "Yayla evi" kartında **⚙ Düzenle** | `ekle.php?id=…`; form kaydın mevcut bilgileriyle dolu gelir | ✅ XAMPP |
| 3.2 | Ad "Yayla evi 2" yapılır, Kuvvetli rüzgâr kaldırılıp Don / buzlanma seçilir → **Değişiklikleri kaydet** | "… kaydı güncellendi."; kartta yeni ad ve uyarılar | ✅ XAMPP |
| 3.3 | Sayfa yeniden açılır | Değişiklik kalıcı; kartın altında "Düzenlendi: tarih, saat" | ✅ |
| 3.4 | Düzenlemede takip adı silinip kaydedilir | Hata mesajı; kayıt değişmez | ✅ |
| 3.5 | Kartta **Duraklatıldı** düğmesi | "… duraklatıldı."; kart soluk, sayaçta Duraklatıldı +1 | ✅ |

## 4. Silme (DELETE) ve geçersiz id

| # | Adımlar | Beklenen sonuç | Sonuç |
|---|---|---|---|
| 4.1 | "Yayla evi 2" kartında **🗑 Sil** → onay | "… takip listesinden silindi."; kayıt ve uyarıları silinir | ✅ XAMPP |
| 4.2 | Adres çubuğuna `sil.php?id=1` yazılır (GET) | Hiçbir şey silinmez; listeye dönülür (silme yalnızca POST) | ✅ |
| 4.3 | `ekle.php?id=abc` açılır | "Geçersiz kayıt numarası. Düzenlemek için listeden bir kayıt seçin." | ✅ XAMPP |
| 4.4 | `ekle.php?id=9999` açılır | "Düzenlenecek kayıt bulunamadı. Silinmiş olabilir." | ✅ |

## 5. Arama, filtre ve sıralama

Hesap B (`mehmet_demir`) ile giriş yapılır (3 kayıt).

| # | Adımlar | Beklenen sonuç | Sonuç |
|---|---|---|---|
| 5.1 | **Ara:** "kayak" → **Uygula** | Yalnızca "Kayak hafta sonu" · "1 / 3 kayıt gösteriliyor · Arama: "kayak"" | ✅ |
| 5.2 | **Ara:** "Çankaya" (ilçe adı) | Yalnızca "Okul" | ✅ |
| 5.3 | Arama boş, **Kategori:** Aile | Yalnızca "Dedemin bahçesi" | ✅ |
| 5.4 | **Arama + filtre birlikte:** "bahçe" + Kategori Aile | "Dedemin bahçesi" (1 kayıt) | ✅ XAMPP |
| 5.5 | **Arama + filtre birlikte:** "bahçe" + Durum Aktif | Sonuç yok: ""bahçe" aramasına ve seçili filtrelere uyan kayıt bulunamadı." | ✅ |
| 5.6 | **Ara:** "xyz" | ""xyz" aramasına uyan kayıt bulunamadı." + "Aramayı ve filtreleri temizle" | ✅ XAMPP |
| 5.7 | **Sırala:** Eklenme tarihi: eskiden yeniye | Sıra: Okul → Kayak hafta sonu → Dedemin bahçesi | ✅ XAMPP |
| 5.8 | **Sırala:** Eklenme tarihi: yeniden eskiye | Sıra: Dedemin bahçesi → Kayak hafta sonu → Okul | ✅ XAMPP |
| 5.9 | **Sırala:** Kayıt no: küçükten büyüğe / büyükten küçüğe | 4, 5, 6 / 6, 5, 4 | ✅ |
| 5.10 | 5.4 uygulandıktan sonra forma bakılır | Ara kutusunda "bahçe", Kategori'de Aile, Sırala'da seçilen değer seçili kalır | ✅ |
| 5.11 | Adres çubuğunda `takip.php?sirala=xyz` | "Geçersiz sıralama seçeneği yok sayıldı."; varsayılan sıralama | ✅ |
| 5.12 | **Ara:** `' OR 1=1 --` | Sonuç yok; hata çıkmaz (hazırlanan sorgu) | ✅ |

## 6. İki hesap arasında erişim denemeleri (kayıt sahipliği)

| # | Adımlar | Beklenen sonuç | Sonuç |
|---|---|---|---|
| 6.1 | Hesap A ile giriş → Takip Listem | Yalnızca kendi 3 kaydı (1, 2, 3); Hesap B'nin kayıtları görünmez | ✅ XAMPP |
| 6.2 | Hesap A → **Ara:** "okul" | Hesap B'nin "Okul" kaydı aramada çıkmaz | ✅ |
| 6.3 | Hesap A → Hesap B'nin kaydının düzenleme adresi `ekle.php?id=4` açılır | "Düzenlenecek kayıt bulunamadı." — form açılmaz | ✅ XAMPP |
| 6.4 | Hesap A → tarayıcı geliştirici araçlarıyla kendi kartının Sil formundaki gizli `id` değeri **4** yapılıp gönderilir | "Silinecek kayıt bulunamadı." — 4 numaralı kayıt silinmez | ✅ |
| 6.5 | Hesap A → aynı şekilde Duraklat formunda `id` **4** yapılıp gönderilir | "Kayıt bulunamadı." — kaydın durumu değişmez | ✅ |
| 6.6 | Hesap A → kendi kaydının düzenleme formunda gizli `id` **4** yapılıp kaydedilir | "Düzenlenecek kayıt bulunamadı." — 4 numaralı kayıt değişmez | ✅ |
| 6.7 | phpMyAdmin: `SELECT * FROM takipler WHERE id = 4;` | Kayıt aynen duruyor (ad, durum, güncelleme zamanı değişmemiş) | ✅ XAMPP |
| 6.8 | Hesap A → yeni kayıt formuna geliştirici araçlarıyla `kullanici_id=3` alanı eklenip gönderilir | Kayıt yine Hesap A'ya (`kullanici_id` = 2) eklenir; kimlik oturumdan alınır | ✅ |
| 6.9 | Çıkış → Hesap B ile giriş → `ekle.php?id=1` (Hesap A'nın kaydı) | "Düzenlenecek kayıt bulunamadı." | ✅ |
| 6.10 | Hesap B → Takip Listem | Yalnızca kendi kayıtları (4, 5, 6) | ✅ |

**Neden çalışıyor?** Kayıtlar her zaman oturumdaki kullanıcıya göre okunur (`WHERE k.kullanici_adi = ?`), güncelleme
ve silme sorguları `WHERE id = ? AND kullanici_id = ?` koşuluyla çalışır ve `kullanici_id` formdan değil oturumdan
alınır (`takipSahibiId()`). Başka bir kullanıcının kaydı "bulunamadı" olarak görünür; kaydın var olup olmadığı da
belli edilmez.

> Not: **Yönetici** (`admin`) Yönetim panelinden tüm kayıtları görebilir ve silebilir; bu bilinçli bir yetkidir ve
> yukarıdaki testler normal kullanıcı hesaplarıyla yapılmıştır.

---

## 7. Güvenlik testleri

Yalnızca projenin yerel test kopyasında, saldırı isteklerini gönderen bir betikle yapılmıştır. SQL injection denemelerinde
kullanılan metinlerden bazıları: `' OR '1'='1`, `admin' -- `, `' UNION SELECT 1,2,3,4,5,6,7 -- `, `'; DROP TABLE takipler; -- `.

| # | Deneme | Beklenen sonuç | Sonuç |
|---|---|---|---|
| G1.1 | 9 SQL metni giriş formunun kullanıcı adı alanında | Giriş yapılmaz, hata sayfası çıkmaz | ✅ |
| G1.2 | Aynı metinler `admin` hesabının parola alanında | Giriş yapılmaz | ✅ |
| G1.3 | Aynı metinler `takip.php` adresinde: `ara`, `kategori`, `durum`, `sirala` | Başkasının kaydı görünmez; aramada sonuç çıkmaz | ✅ |
| G1.4 | Aynı metinler `ekle.php?id=` adresinde | Form açılmaz, listeye dönülür | ✅ |
| G1.5 | Aynı metinler `sil.php` ve `durum.php` `id` alanında | Hiçbir kayıt silinmez / değişmez | ✅ |
| G1.6 | Aynı metinler ekleme formunun il, ilçe, kategori, durum, uyarı ve eşik alanlarında | Kayıt oluşmaz | ✅ |
| G1.7 | Aynı metinler takip adı ve açıklamada | Düz metin olarak kaydedilir; tablolar ve diğer kayıtlar değişmez | ✅ |
| G1.8 | Aynı metinler `il.php`, `index.php`, `ikonlar.php` adreslerinde | Sayfa hata vermez | ✅ |
| G1.9 | Aynı metinler kayıt formunda | Hesap oluşmaz | ✅ |
| G2.1 | Takip adı ve açıklamaya `<script>`, `<img onerror>`, `<svg onload>` | Liste, ana sayfa, form ve yönetim panelinde kod çalışmaz | ✅ |
| G2.2 | Aynı kodlar arama, filtre, il, `geri` adresinde ve giriş / kayıt formlarında | Kod sayfaya etiket olarak yazılmaz | ✅ |
| G2.3 | Aynı kayıtlar İngilizce sayfada | Kod çalışmaz | ✅ |
| G2.4 | Ad soyad alanına `<img onerror>` | Hesabım ve yönetim panelinde kod çalışmaz | ✅ |
| G3.1 | 10 form isteği CSRF anahtarı olmadan, boş ve yanlış anahtarla | Hiçbir veri değişmez, oturum kapanmaz | ✅ |
| G3.2 | Başka bir oturumun anahtarıyla silme | Kayıt silinmez | ✅ |
| G3.3 | Silme, durum, çıkış, hesap silme ve tema işlemleri GET ile | Hiçbir şey değişmez | ✅ |
| G4.1 | Yönetici sayfaları girişsiz ve normal hesapla | Yönlendirilir, içerik gönderilmez | ✅ |
| G4.2 | Normal hesap, geçerli anahtarla hesap silme / rol değiştirme / tema isteği gönderir | Reddedilir | ✅ |
| G4.3 | Normal hesap başkasının kaydını siler, düzenler, duraklatır | Kayıt değişmez | ✅ |
| G4.4 | Kayıt ol ve Hesabım formlarına `rol=admin` eklenir | Rol "kullanıcı" kalır | ✅ |
| G5.1 | Girişten önceki oturum kimliği girişten sonra kullanılır (oturum sabitleme) | Kimlik yenilenmiştir, eskisi giriş yapmış sayılmaz | ✅ |
| G5.2 | Oturum çerezinin ayarları | `HttpOnly` ve `SameSite=Lax` | ✅ |
| G5.3 | Çıkıştan sonra eski oturum kimliği | Giriş sayfasına yönlendirilir | ✅ |
| G5.4 | 5 hatalı giriş, ardından doğru parola | 60 saniye boyunca giriş kabul edilmez (kilit oturuma bağlıdır) | ✅ |
| G5.5 | Var olan ve olmayan kullanıcı adıyla hatalı giriş | Aynı mesaj gösterilir | ✅ |
| G6.1 | `geri`, `donus` ve Referer ile 10 dış adres (`//…`, `javascript:` …) | Dış siteye yönlendirilmez | ✅ |
| G7.1 | Metin beklenen bütün alanlara liste (`alan[]=x`) | Sayfa hata vermez | ✅ (önce ❌) |
| G7.2 | Sınır dışı değerler: eşik 9 / 101 / -50, 41 karakter ad, başka ilin ilçesi | Kayıt oluşmaz | ✅ |
| G8.1 | `kullanicilar.parola` sütunu | Hepsi `$2y$…` özeti | ✅ |

**G7.1 hakkında:** İlk denemede sayfalar "Fatal error" verip dosya yolunu gösterdi. `girdileriDuzenle()` fonksiyonu eklendi
(`fonksiyonlar/genel.php`, `baslat.php`'de çağrılır) ve bütün testler yeniden çalıştırıldı.

Kapsam ve bilinen sınırlar için: [README.md](README.md) › Ek D.
