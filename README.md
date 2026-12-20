# WordNerd

Türkçe ve İngilizce kelime tahmin oyunu. Amaç, 5 harfli gizli kelimeyi 6 denemede bulmak. Oyuncular skorlarını biriktirir, birbirine meydan okur ve öğrendikleri kelimeleri kendi **kelime defterine** kaydeder.

İzmir Ekonomi Üniversitesi, İnternet Programcılığı II dersi projesi · Emirhan Öz

**Teknolojiler:** PHP, HTML, CSS, JavaScript (fetch), JSON dosyaları. Framework ve veritabanı kullanılmadı.

**Canlı site:** <https://wordnerd.gamer.free> (InfinityFree). Değerlendirilen sürüm bu depodaki koddur; canlı site aynı kodun yayındaki kopyasıdır.

## Özellikler

- **Kelime defteri (CRUD):** kelime, dil, anlam ve not ekleme, listeleme, arama, düzenleme ve silme. Her kaydın değişmeyen bir `id` değeri vardır; herkes sadece kendi kayıtlarını görür ve değiştirir. Kelimeler büyük harfe çevrilerek saklanır (Türkçede i → İ). Oyun sonunda kelime, anlamıyla birlikte tek tıkla deftere eklenebilir.
- **Oyun:** günlük kelime, sınırsız mod, zor mod, oyun sonunda kelimenin sözlük anlamı.
- **Tahmin kuralları:** her modda aynı kelime ikinci kez denenemez ve gri çıkmış (kelimede olmayan) bir harf tekrar yazılamaz; klavyede bu harfler soluk, kesik çizgili ve üstü çizili görünür. Kural hem tarayıcıda hem sunucuda (`repeat_rule_error()`) kontrol edilir; zamanlı modda hazır ipucu satırları da sayılır.
- **Sohbet:** [sohbet.php](sohbet.php) iki odadan oluşur. *Günün kelimesi* her dil ve gün için ayrı yorum akışıdır; o günün kelimesini bitirmeyen oyuncu akışı bulanık ve spoiler uyarısıyla görür ("Yine de göster" ile açabilir) ve yorum yazamaz. Cevabı içeren mesajlar (ı/i farkı gözetmeden) otomatik olarak spoiler olarak gizlenir. *Genel sohbet* herkese açıktır. Mesajlar "Spoiler" işaretlenebilir, Giphy/Tenor linkiyle GIF paylaşılabilir (`config.local.php`'ye `GIPHY_KEY` yazılırsa GIF araması da açılır). Misafirler okur ama yazamaz, küfür filtresi ve 2 saniyelik bekleme vardır; mesajını sahibi ve admin silebilir. Veri `data/chat.json` ([api/sohbet.php](api/sohbet.php), [includes/chat.php](includes/chat.php), [assets/js/sohbet.js](assets/js/sohbet.js)). Sayfa ve API adlarında "chat" kelimesi yok, çünkü InfinityFree adresinde "chat" geçen istekleri 403 ile engelliyor. Günlük oyunun sonuç penceresindeki "Yorumlar" düğmesi o günün yorumlarına götürür.
- **Hesap:** kayıt, kullanıcı girişi, admin girişi, misafir girişi, kullanıcı adı ve şifre değiştirme, kurtarma koduyla "Şifremi unuttum", hesap silme, çıkış.
- **Sosyal:** profil ve avatar, kolay, orta ve zor seviyelerde 30 başarım ve ödülleri (unvan, saç stili, şapka, gözlük, kıyafet, arka plan, hareketli profil arka planı), günlük, sınırsız ve meydan okuma liderlik tabloları, takip, bildirimler. Profil sağ üstteki avatardan, kelime defteri profil sayfasındaki düğmeden açılır.
- **Zamanlı mod:** her kelimede tahtada 1 hazır tahmin ve tek boş satır gelir; cevaplar en yaygın 1200 kelimeden seçilir ve sunucu ipucunu, çok sayıda yeşil/sarı harf verecek ve ona uyan en fazla 3 aday kalacak şekilde seçer (`timed_clues()`). Kelime başına 3 hak vardır (yanlış tahmin renkleriyle görünüp silinir, renkler klavyede kalır), ilk hakta bilene +10 sn eklenir; arka arkaya bilinen kelimeler 1, 2, 3, 4, 5 puan getirir (en fazla 5), kullanılmayan her hak +1 puan daha ekler, bilinmeyen kelimede seri sıfırlanır. 1 ve 2 dakikalık modların ayrı liderlik tabloları vardır; skorlar `data/timed_v2.json`'da ([timed.php](timed.php), [api/timed.php](api/timed.php), [includes/timed.php](includes/timed.php)).
- **Sezonlar:** 28 Aralık 2026 pazartesi S0 ile başlar; S0 test sezonudur (her yerde "S0 (Test)" yazar, ödüller diğer sezonlarla aynıdır), sonra S1, S2… gelir. Her sezon 2 hafta sürer. Sezon bitince ilk istekte `settle_seasons()` her tablonun (günlük, sınırsız, meydan okuma, zamanlı 1 ve 2 dk) ilk 3'ünü bulur; kazananlara o sezona özel unvan ("S0 Test Günlük birincisi", "S1 Günlük birincisi"), bildirim ve altın/gümüş/bronz başarımı verilir ([includes/seasons.php](includes/seasons.php)).
- **Üst menü kısayolları:** zilin üzerine gelince son 5 bildirim açılır ("Tümünü gör" bildirimler sayfasına gider), dişlinin üzerine gelince açılan menüde renk körü modu (aç/kapa düğmesi) ve arayüz dili doğrudan değiştirilir, altında ayar bölümleri ve en altta Çıkış listelenir; telefonda dişliye dokununca aynı menü açılır. Giriş yapmamışlar ve misafirler için bu iki düğme üst çubukta kalır. Dil düğmesi sayfanın o anki dilini (TR/EN) gösterir. Admin girişten sonra yönetim paneline değil oyun ekranına gelir.
- **Ayarlar sayfası:** solda bölüm listesi, sağda iki sütunlu kartlar (kullanıcı adı, şifre, kurtarma kodu, diğer cihazlar, hesabı silme); telefonda tek sütun.
- **Giriş güvenliği:** aynı kullanıcı adına 4. hatalı girişte uyarı çıkar, 5. hatada hesap 1 saat kilitlenir (`data/login_attempts.json`).
- **Paylaşım kartı:** sonuç ekranındaki "Kartı paylaş" temaya uygun renkli bir PNG üretir; telefonda paylaşım menüsünü açar, bilgisayarda panoya kopyalar.
- **Meydan okuma:** 2-3 oyuncuyla tek tur, 3 tur, 5 tur veya sınırsız seri. Oyuncu "Meydan okumadan çekil" ile seriden ayrılabilir; çekilen seriyi kaybeder, tek rakip kaldıysa galibiyet otomatik ona gider, 3 kişilikte kalan ikisi oynamaya devam eder (`forfeit_challenge()`). Telefonda rakiplerin tahtaları klavyenin altına iner, kendi tahtan ve klavyen birlikte görünür. Canlıdır: biri katılınca sayfa yenilenmeden oyun başlar, herkesin tahtası (harfler gizli, sadece renkler) yan yana ve anlık görünür. Misafirler meydan okuma oluşturamaz, sadece linkle katılabilir.
- **Yönetim paneli:** kelime ekleme, düzenleme ve silme, sözlük kontrolü, kullanıcılar, skorlar, yedekleme ve geri yükleme. Admin için her sayfanın sağ altında durur; üzerine gelince bölümler açılır.
- **Canlı meydan okuma:** rakibin tahtası renklerle, o an yazdığı harf sayısı da dolu kutularla canlı görünür (harfler gizli).
- **Canlı arama:** kullanıcı aramasında ve yönetim panelindeki kelime aramasında harf yazdıkça öneriler daralır (örneğin `bre` → BREAD, BREAK).
- **Uygunsuz kelime engeli:** küfür ve hakaret içeren kelimeler tahmin olarak, kullanıcı adında, kelime defterinde ve kelime listesinde kabul edilmez (`includes/banned.php`).
- **Profil arka planları:** profil kartının arkasında temaya uyumlu 12 hareketli arka plan; 9'u açık, 3'ü (Kutup ışığı, Yıldızlar, Alev) başarımla açılır. Avatar düzenleyiciden seçilir.
- **Profil menüsü:** avatarın üzerine gelince (telefonda dokununca) puanınla birlikte Profilim, Avatarı düzenle, Ödüller, İstatistiklerim, Meydan okumalar, Kelime defteri ve Takipçilerim bağlantıları hareketli emojileriyle açılır; `profile.php#avatar` avatar düzenleyiciyi doğrudan açar.
- **Sohbet penceresi:** her sayfanın sol altında "💬 Sohbet" düğmesi durur; tıklayınca küçük bir sohbet penceresi açılır (Genel sohbet / Günün kelimesi TR / EN seçilebilir), mesajlar yalnızca pencere açıkken sorgulanır. Pencerenin köşesindeki düğme tam sohbet sayfasını açar; üst menüde ayrıca Sohbet bağlantısı yoktur. Sayfa ve pencere aynı kodu kullanır (`WN.chat(root)`, `chat_ui()`).
- **Zamanlı mod düğmesi:** oyun ekranında Zor mod'un yanında "⏱️ Zamanlı" olarak durur, üst menüde yer almaz.
- **Sonuç penceresi:** düğmeler iki sütunlu düzenli bir ızgarada, her birinin hareketli bir emojisi var (kopyalayınca ✅ olur).
- **Hakkında sayfası:** [about.php](about.php) giriş yapmadan da açılır; her sayfanın altındaki "WordNerd · Made by Emirhan Öz" yazısı buraya götürür. Tanıtım, canlı rakamlar (kelime, oyuncu ve oyun sayısı), nasıl oynanır, modlar, tıklayınca siteyi anında değiştiren tema listesi ([assets/js/about.js](assets/js/about.js)), Nerdy, kullanılan teknolojiler ve geliştirici bölümlerinden oluşur.
- **Giriş ekranı:** giriş ve kayıt sayfalarında solda site tanıtımı (Hakkında), sağda form durur; telefonda form üstte, tanıtım altta.
- **Maskot Nerdy:** harf karesi gövdeli, gözlüklü maskot. Blender'da modellendi ve canlandırıldı (`design/nerdy/`: `nerdy.py` model, `anim.py` animasyonlar, `arender.py` kare kare çizim). Sitede 7 animasyon (bekleme, el sallama, düşünme, zıplama, sevinç, üzüntü ve logoda/giriş ekranında yaslanıp göz kırparak rastgele bir harfi havaya atıp yakalama) saniyede 24 karelik şeritler olarak CSS ile oynatılır; gövdesi `mask-image` + `mix-blend-mode: multiply` ile boyanır; her temanın kendi iki tonlu Nerdy paleti vardır (`--nerdy-a`, `--nerdy-b`; örneğin Neon'da pembe-mor, Granit'te çelik mavisi, Yıldız Tozu'nda orkide-pembe) ve renk bu iki ton arasında yavaşça akar. Blender çıktısında gövde beyaz olduğu için yeni renkler için yeniden çizim gerekmez. Logoda, giriş ekranında, oyun tahtasının yanında (yazarken düşünür, doğru harfte zıplar, kazanınca sevinir, kaybedince üzülür) ve sonuç penceresinde görünür. Aksesuarlar Blender dosyasında ayrı koleksiyonlardadır.
- **Arayüz:** 11 tema (Klasik Koyu ve #590283 morunu temel alan Yıldız Tozu dahil); Klasik ve Klasik Koyu dışındakilerin hareketli sahneleri var (Okyanus'ta üç katmanlı dalgalar, martılar ve tahtanın iki yanında zıplayan balıklar — %2 ihtimalle bir martı balığı kapar; Toprak'ta katmanlı kanyon tepeleri ve düz çöl zemininde yuvarlanan çalılar, Orman'da sallanan çamlar ve uçuşan yapraklar, Granit'te bulut, şimşek ve çisenti, Retro Dalga'da ışık izli araba, Neon'da ışık motoru, Altın paralar ve parıltılar, Yıldız Tozu'nda #590283 moru ile pembe arasında yavaşça gidip gelen, iki yanı simetrik gökyüzü, bir kısmı hızlı geçen 24 kayan pembe yıldız ve hafifçe parıldayan toz), Türkçe/İngilizce dil seçimi, renk körü modu, mobil görünüm (telefonda üst menü kaydırılabilir tek satır, simgeler logonun yanında).

## Kurulum (XAMPP)

1. Projeyi indir ve klasörü `C:\xampp\htdocs\WordNerd` olarak yerleştir.
   ```
   cd C:\xampp\htdocs
   git clone https://github.com/Emirhan-Ozz/WordNerd.git
   ```
2. XAMPP Control Panel'den **Apache**'yi başlat. MySQL gerekmez.
3. Tarayıcıda aç: <http://localhost/WordNerd/>

Apache 80 dışında bir portta çalışıyorsa portu adrese ekle, örneğin `http://localhost:8080/WordNerd/`. MAMP'ta klasör `htdocs` içine konur, varsayılan adres `http://localhost:8888/WordNerd/` olur.

Proje PHP 8 ile çalışır (8.5 ile denendi). Ayrı bir kurulum veya ayar dosyası yoktur; eksik veri dosyaları kendiliğinden oluşur.

## Giriş

**Deneme hesabı** (sadece bu projeye aittir):

| Kullanıcı adı | Şifre | Rol |
|---|---|---|
| `GoncaHocam` | `php7227` | Oyuncu |

- Deneme hesabı ilk sayfa açılışında kendiliğinden oluşur. `config.php` içindeki `DEMO_USERS` listesinden gelir; şifresi değiştirilemez ve hesap silinemez.
- **Yeni kullanıcı:** Giriş ekranındaki **Kayıt ol** bağlantısıyla birkaç saniyede hesap açılır. Kullanıcı adı 3-20 karakter, şifre en az 6 karakter olmalıdır. Kayıttan sonra bir kez **kurtarma kodu** gösterilir.
- **Şifremi unuttum:** Giriş ekranındaki bağlantıdan kullanıcı adı ve kurtarma koduyla yeni şifre belirlenir. Kod tek kullanımlıktır; kullanılınca yenisi gösterilir. Ayarlardan da yeni kod alınabilir. Kodun kendisi değil, hashi saklanır; bir oturumda 15 dakikada en fazla 5 yanlış deneme yapılabilir.
- **Oturum zaman aşımı:** Kullanıcı ya da yönetici 30 dakika hiçbir işlem yapmazsa oturum kendiliğinden kapanır ve giriş sayfasında "30 dakika işlem yapmadığın için oturumun kapandı" yazar. Süre `config.php` içindeki `IDLE_TIMEOUT` ile değiştirilir. Sunucu her istekte son işlem zamanını (`$_SESSION['seen']`) tutar; meydan okumanın arka plandaki otomatik yoklaması işlem sayılmaz. Açık bırakılan sayfa da 30 dakika sonra kendini yenileyip giriş sayfasına düşer.
- **Ayarlar:** kullanıcılar adlarını ve şifrelerini değiştirebilir. Ad değişince skorlar, takipler, defter, bildirimler ve meydan okumalar da yeni adla güncellenir. Yönetici şifresini değiştirebilir ama adını değiştiremez; demo hesabı sabittir.
- **Admin:** Giriş ekranındaki **Admin girişi** sekmesi sadece yönetici hesaplarını kabul eder. Yöneticiler `config.php` içindeki `ADMINS` listesindedir ve oyunu normal kullanıcı gibi de oynayabilir. Yönetici şifresi ayarlardan değiştirilebilir; `config.php` içindeki hash değiştirilirse şifre o değere döner (unutulan yönetici şifresi bu şekilde sıfırlanır).

Yeni admin eklemek için önce şifrenin hash değeri üretilir, sonra listeye bir satır eklenir:

```
C:\xampp\php\php.exe -r "echo password_hash('yeni-sifre', PASSWORD_DEFAULT);"
```

```php
define('ADMINS', [
    'Encorist'  => '...',
    'YeniAdmin' => 'üretilen hash',
]);
```

Şifreler düz metin saklanmaz: `password_hash` ile hashlenir, girişte `password_verify` ile doğrulanır.

### Sunucuya özel ayarlar (isteğe bağlı)

Hosting gibi bir sunucuda farklı admin veya demo hesabı kullanmak için `config.local.example.php` dosyası `config.local.php` adıyla kopyalanır ve içindeki değerler değiştirilir. Bu dosya `.gitignore` ile depo dışında tutulur. Tanımlanan `ADMINS` ve `DEMO_USERS` listeleri `config.php` içindekilerin yerine geçer. Yerelde çalıştırmak için bu dosyaya gerek yoktur.

## Veriler

Bütün veriler `data/` klasöründeki JSON dosyalarında tutulur ve sadece PHP tarafından okunup yazılır.

| Dosya | İçerik |
|---|---|
| `data/users.json` | Kullanıcılar, şifre ve kurtarma kodu hashleri, takip listeleri |
| `data/notebook.json` | Kelime defteri kayıtları |
| `data/scores.json` | Oyun sonuçları |
| `data/challenges.json` | Meydan okumalar, tur sonuçları ve süren turların tahminleri |
| `data/notifications.json` | Bildirimler |
| `data/definitions.json` | Sözlük önbelleği |
| `data/daily.json` | Bugünün günlük kelimeleri |
| `data/words/` | Türkçe ve İngilizce kelime listeleri |

- `data/` ve `includes/` klasörleri `.htaccess` ile tarayıcıdan erişime kapalıdır.
- Bir JSON dosyası bozulursa üzerine yazılmaz, hangi dosyanın okunamadığı ekranda gösterilir.
- Kullanıcı verileri `.gitignore` ile depo dışında tutulur; depoda sadece kelime listeleri vardır.

Örnek kelime defteri kaydı:

```json
{
    "id": "d9c3049ea088",
    "username": "ornek_oyuncu",
    "lang": "tr",
    "word": "ELMA",
    "meaning": "Bir meyve",
    "note": "",
    "created_at": "2026-12-08T17:00:00+03:00",
    "updated_at": null
}
```

Örnek kullanıcı kaydı (hash değerleri kısaltıldı):

```json
{
    "username": "ornek_oyuncu",
    "password": "$2y$10$...",
    "recovery": "$2y$10$...",
    "role": "user",
    "created_at": "2026-12-08T17:00:00+03:00",
    "following": ["GoncaHocam"]
}
```

`password` ve `recovery` alanlarında şifrenin ve kurtarma kodunun kendisi değil, `password_hash()` çıktısı durur. Yönetici ve demo hesaplarında ayrıca `fixed_hash` alanı vardır; `config.php` içindeki hashin en son ne zaman uygulandığını tutar.

## localStorage

Aşağıdaki tercihler tarayıcıda saklanır ve site yeniden açıldığında uygulanır:

| Anahtar | Tercih |
|---|---|
| `wn_theme` | Tema |
| `wn_ui_lang` | Arayüz dili |
| `wn_colorblind` | Renk körü modu |
| `wn_game_settings` | Oyun dili, modu ve zor mod |
| `wn_lb_filter`, `wn_profile_*` | Liderlik ve profil filtreleri |
| `wn_daily_*` | O günkü günlük oyunun tahminleri (her kullanıcı için ayrı) |

Şifre, şifre hashi ve giriş yetkisi localStorage'da tutulmaz; giriş durumu PHP session ile yönetilir.

## Kod nasıl çalışıyor?

Her sayfa önce `config.php` dosyasını yükler. Bu dosya ayarları tanımlar, session'ı başlatır ve `includes/` içindeki fonksiyonları dahil eder. Sayfalar isteği karşılayıp HTML üretir, asıl işi `includes/` içindeki fonksiyonlar yapar.

```
Tarayıcı → sayfa (.php) → giriş ve CSRF kontrolü → doğrulama → includes/ fonksiyonu → data/*.json
```

### Kelime defteri (CRUD)

Sayfa: [notebook.php](notebook.php) · Fonksiyonlar: [includes/notebook.php](includes/notebook.php)

| İşlem | Fonksiyon | Ne yapar? |
|---|---|---|
| Ekleme | `add_note()` | Rastgele bir `id` üretir, kaydı listenin sonuna ekler. |
| Listeleme | `notes_of()` | Sadece giriş yapan kullanıcının kayıtlarını, en yeni üstte olacak şekilde getirir. |
| Güncelleme | `update_note()` | Kaydı `id` ile bulur ve aynı kaydı değiştirir, kopya oluşturmaz. |
| Arama | `search_notes()` | Kelime, anlam ve notta büyük/küçük harf ayırmadan arar. |
| Silme | `delete_note()` | Kaydı `id` ile bulup çıkarır, diğer kayıtlar kalır. |

Bir kelime eklenirken sırayla şunlar olur:

1. Form, veriyi POST ile `notebook.php` sayfasına gönderir.
2. `require_member()` giriş yapılmış mı diye bakar. Misafirler bu sayfayı kullanamaz.
3. `check_csrf()` isteğin gerçekten sitedeki formdan geldiğini doğrular.
4. `note_input()` alanları temizler, `validate_note()` boş, çok uzun veya uygunsuz değerleri ve geçersiz dili yakalar.
5. Hata varsa kayıt yapılmaz; form, yazılanlar silinmeden hata mesajıyla tekrar gösterilir.
6. Hata yoksa `add_note()` kelimeyi seçilen dilin kurallarıyla büyük harfe çevirir (`kalem` → `KALEM`), kaydı hazırlar ve `write_json()` dosyaya yazar.
7. Sayfa yönlendirilir. `flash()` ile bırakılan başarı mesajını `page_header()` bir kez gösterir. Yönlendirme sayesinde sayfa yenilenince aynı kayıt ikinci kez eklenmez.

**Oyun sonundaki "Deftere ekle" düğmesi:** `game.js` kelimeyi ve sözlükteki ilk anlamı `fetch` ile [api/notebook.php](api/notebook.php) adresine gönderir. API aynı `validate_note()` ve `add_note()` fonksiyonlarını kullanır, sonucu JSON olarak döndürür. Kelime aynı dilde zaten defterdeyse (büyük/küçük harf fark etmez) `note_exists()` bunu yakalar ve tekrar eklenmez. Sözlükte anlam bulunamadıysa defter sayfası, kelime forma yazılmış halde açılır.

### Kayıt, giriş ve çıkış

Fonksiyonlar: [includes/auth.php](includes/auth.php)

- **Kayıt:** `register_user()` bilgileri kontrol eder ve şifreyi `password_hash()` ile hashleyip `users.json` dosyasına yazar.
- **Giriş:** `login_user()` kullanıcıyı bulur, şifreyi `password_verify()` ile doğrular ve kullanıcı adını session'a yazar. Admin girişinde hesabın rolüne de bakılır.
- **Koruma:** `require_login()` giriş yapmayanı giriş sayfasına gönderir. `require_member()` misafirleri, `require_admin()` yönetici olmayanlara o anki temayla bir 403 sayfası gösterir ("HOP nereye kardeşim, burası admin girişi!"); misafirlere ayrıca kayıt butonu çıkar. Girişten sonra `landing_page()` yönetici olmayanı admin sayfası yerine ana sayfaya yollar.
- **Çıkış:** `logout_user()` session'ı temizler, korunan sayfalar tekrar kapanır.
- **Sabit hesaplar:** `sync_accounts()` kullanıcı dosyasını `config.php` içindeki `ADMINS` ve `DEMO_USERS` listeleriyle eşitler: eksik hesabı ekler ve rolünü düzeltir. Demo hesabının şifresi her zaman listedeki şifredir. Yönetici şifresi ise sadece `config.php` içindeki hash değiştiğinde ona döner (`fixed_hash` alanıyla takip edilir); böylece yönetici şifresini ayarlardan da değiştirebilir.

### Şifremi unuttum ve hesap ayarları

Sayfalar: [forgot.php](forgot.php), [settings.php](settings.php) · Fonksiyonlar: [includes/account.php](includes/account.php)

- **Kurtarma kodu:** Site e-posta gönderemediği için şifre sıfırlama kurtarma koduyla yapılır. `new_recovery_code()` `random_bytes()` ile `XXXX-XXXX-XXXX` biçiminde bir kod üretir. Kod ekranda bir kez gösterilir, dosyaya sadece `password_hash()` ile hashi yazılır. Kayıttan hemen sonra ve ayarlardaki "Yeni kurtarma kodu oluştur" düğmesiyle (mevcut şifre sorulur) kod alınır.
- **Sıfırlama:** `reset_password()` kullanıcı adını ve kodu `password_verify()` ile kontrol eder, yeni şifreyi hashleyip yazar. Kullanılan kod geçersiz olur, yerine yeni kod gösterilir. Kullanıcı adı yanlış da olsa kod yanlış da olsa aynı mesaj çıkar; böylece hangi kullanıcı adlarının var olduğu anlaşılmaz. Kod tahmin edilmesin diye bir oturumda 15 dakikada en fazla 5 yanlış deneme yapılabilir.
- **Kullanıcı adı değiştirme:** `change_username()` mevcut şifreyi ister, yeni adı kayıttaki kurallarla (`username_error()`) kontrol eder. `rename_everywhere()` adın geçtiği bütün dosyaları günceller: kullanıcılar ve takip listeleri, skorlar, kelime defteri, bildirimler ve meydan okumalar. Session'daki ad da değişir, oturum kapanmaz.
- **Şifre değiştirme:** `change_password()` mevcut şifreyi doğrular, yeni şifre en az 6 karakter ve iki kez aynı yazılmış olmalıdır.
- **Sabit hesaplar:** Demo hesabının şifresi ve adı değiştirilemez, hesap silinemez. Yönetici şifresini değiştirebilir ama adını değiştiremez ve hesabını silemez.

### Canlı meydan okuma

Sayfalar: [challenges.php](challenges.php), [challenge.php](challenge.php) · API: [api/challenge.php](api/challenge.php) · Arayüz: [assets/js/challenge.js](assets/js/challenge.js) · Kurallar: [includes/challenges.php](includes/challenges.php)

1. Bir oyuncu meydan okuma oluşturur ve arkadaşını davet eder (en fazla 3 oyuncu). Misafirler meydan okuma oluşturamaz.
2. Herkes katılana kadar `next_round()` tur vermez; meydan okuma sayfası "bekleniyor" durumunda kalır.
3. `challenge.js` her 2,5 saniyede bir `api/challenge.php` adresine `fetch` ile sorar (polling). Cevaptaki `version` değeri `challenge_version()` ile hesaplanır ve katılan oyuncu, davet veya biten tur olunca değişir. Değişince sayfa kendini yeniler; son oyuncu da katıldıysa herkes doğrudan oyun ekranına geçer. F5'e gerek kalmaz.
4. Oyun ekranında her tahmin `api/game.php` üzerinden `record_live()` ile `challenges.json` dosyasına, yazılan harf sayısı da `api/typing.php` ile `typing.json` dosyasına yazılır. Oyun ekranı "long polling" kullanır: istek, son gördüğü durumun özetini (`since`) gönderir; `api/challenge.php` bir değişiklik olana kadar (en fazla 12 saniye) cevabı bekletir ve değişiklik olur olmaz döner. Böylece rakibin yazdığı harfler neredeyse anında görünür, boşta beklerken de daha az istek gider. PHP'nin yerleşik sunucusunda (`php -S`) bekletme kapalıdır, normal aralıklı sorguya döner.
5. API başkalarının tahminlerini harf olarak göndermez; sadece `evaluate_guess()` ile hesaplanan renkleri (yeşil, sarı, gri) gönderir. Bu yüzden rakibin kelimesi tarayıcıda görünmez ve kopya çekilemez.
6. Tur bitince sonuç `record_round()` ile kaydedilir. Seri bitince kazanan herkesin ekranında gösterilir.

Tahminler sunucuda saklandığı için oyuncu tur ortasında çıkış yapıp tekrar girse de tur kaldığı yerden devam eder; turu silip yeniden başlayamaz.

### Canlı arama önerileri

API: [api/search.php](api/search.php) · Arayüz: [assets/js/suggest.js](assets/js/suggest.js)

`data-suggest` özelliği olan arama kutularına (üstteki kullanıcı araması, arama sayfası ve admin panelindeki kelime araması) harf yazıldıkça `suggest.js` 150 ms bekleyip `api/search.php` adresine sorar ve sonuçları kutunun altında listeler. Önce aranan harflerle başlayan, sonra içinde geçen sonuçlar gelir (`bre` → BREAD, BREAK, BREED…). Ok tuşları ve Enter ile seçim yapılır. Kelime önerileri sadece yöneticiye verilir, diğer kullanıcılar `err_forbidden` alır; böylece cevap listesi oyunculara açılmaz.

### Uygunsuz kelime engeli

Fonksiyonlar: [includes/banned.php](includes/banned.php)

- `BANNED_WORDS` listesindeki kelimeler kelime listelerinden çıkarıldı. Tahmin olarak yazılırsa `apply_guess()` "Bu kelime kullanılamaz." uyarısı verir; admin bu kelimeleri listeye ekleyemez.
- `contains_banned()` kullanıcı adında ve kelime defteri kayıtlarında (kelime, anlam, not) küfür köklerini arar. Kökler, başka masum kelimelerin içinde geçmeyecek şekilde seçildi (örneğin "götürmek" ve "nazik" engellenmez).

### CSS ve JS önbelleği

`asset_url()` CSS ve JS adreslerinin sonuna dosyanın son değişme zamanını ekler (`style.css?v=1797117871`). Dosya güncellenince adres değişir ve tarayıcı önbellekteki eski dosya yerine yenisini indirir; kullanıcının önbelleği temizlemesi gerekmez.

### JSON okuma ve yazma

Fonksiyonlar: [includes/storage.php](includes/storage.php)

- `read_json()` dosya yoksa boş liste döndürür. Dosya var ama bozuksa hata verir, böylece bozuk dosyanın üzerine boş liste yazılmaz.
- `write_json()` veriyi JSON'a çevirip yazar. `LOCK_EX`, iki isteğin dosyaya aynı anda yazmasını önler. Yazma başarısız olursa hata verir ve kullanıcı "Kaydedilemedi" mesajını görür.

### Oyun

Arayüz: [assets/js/game.js](assets/js/game.js) · API: [api/game.php](api/game.php) · Kurallar: [includes/game.php](includes/game.php)

1. Oyuncu kelimeyi yazar, `game.js` tahmini `fetch` ile `api/game.php` adresine gönderir.
2. `apply_guess()` kelimenin uzunluğunu, listede olup olmadığını ve zor mod kurallarını kontrol eder.
3. `evaluate_guess()` renkleri bulur. Önce doğru yerdeki harfleri yeşil yapar, sonra kalan harflerden sarıları işaretler. Bu sıra sayesinde aynı harf fazladan sarı olmaz.
4. Sonuç JSON olarak döner ve `game.js` tahtayı boyar.

Gizli kelime session'da, yani sunucuda durur; oyun bitene kadar tarayıcıya gönderilmez. Günlük kelime `daily_word()` içinde tarihten hesaplanır ve `daily.json` dosyasına kaydedilir. Bu yüzden aynı gün herkese aynı kelime çıkar ve admin kelime listesini değiştirse bile o günün kelimesi değişmez.

Puan `game_points()` ile hesaplanır: 1. denemede 6, 6. denemede 1 puan, zor modda +1.

### Tercihlerin saklanması

Tema değişince [assets/js/common.js](assets/js/common.js) seçimi `localStorage` içine yazar. Sayfa açılırken [includes/layout.php](includes/layout.php) içindeki kısa script bu değeri okuyup temayı uygular. Script sayfanın başında olduğu için önce varsayılan tema görünüp sonra değişmez.

### Sık sorulan sorular

**HTML'de `required` varken PHP'de neden tekrar kontrol var?**
HTML kontrolü tarayıcıda çalışır ve atlatılabilir. Sunucudaki kontrol atlatılamaz.

**Aynı adlı iki kayıt karışır mı?**
Hayır. Düzenleme ve silme kelimeye veya liste sırasına göre değil, `id` değerine göre yapılır.

**Bir kullanıcı başkasının kaydını silebilir mi?**
Hayır. Kayıt aranırken hem `id` hem kullanıcı adı kontrol edilir. Başkasının kaydı "bulunamadı" sayılır.

**Hash ile şifreleme aynı şey mi?**
Değil. Şifrelenen veri anahtarla geri açılabilir, hash geri çevrilemez. Girişte hash çözülmez, yazılan şifre hash ile karşılaştırılır.

**CSRF kontrolü ne işe yarar?**
Başka bir sitenin, giriş yapmış kullanıcı adına gizlice form göndermesini engeller. Her formda session'a özel bir anahtar bulunur ve sunucu bunu karşılaştırır.

**`e()` fonksiyonu neden her yerde var?**
Kullanıcının yazdığı metni `htmlspecialchars()` ile güvenli hale getirir. Böylece deftere yazılan `<script>` çalışmaz, düz yazı olarak görünür.

**Session ile localStorage farkı nedir?**
Session verisi sunucuda durur ve giriş bilgisi için kullanılır. localStorage tarayıcıdadır ve kullanıcı değiştirebilir, bu yüzden sadece tema gibi tercihler için kullanılır.

**Meydan okuma nasıl canlı oluyor, neden WebSocket yok?**
Tarayıcı sunucuya "yeni bir şey var mı?" diye sorar (polling); oyun ekranında sunucu, değişiklik olana kadar cevabı kısa süre bekletir (long polling). WebSocket, PHP'nin sürekli açık kalan ayrı bir sunucu sürecini gerektirir; XAMPP ve ücretsiz hostingde bu yoktur. Polling, normal PHP ile her ortamda çalışır.

**Rakibin tahminlerini tarayıcıdan (F12) görebilir miyim?**
Hayır. API başkalarının tahminleri için sadece renkleri gönderir; kelimeler sunucuda kalır. Cevap kelime de oyun bitene kadar tarayıcıya gönderilmez.

**Kurtarma kodu e-posta yerine ne kadar güvenli?**
Kod 12 karakterlik rastgele bir değerdir ve dosyada şifre gibi hashlenmiş durur. Tek kullanımlıktır ve deneme sayısı sınırlıdır. Eksi yanı, kodunu kaybeden kullanıcının yöneticiden yardım istemesi gerekir.

**Kullanıcı adı değişince eski skorlar ve takipler kaybolur mu?**
Hayır. `rename_everywhere()` adın geçtiği bütün JSON dosyalarını yeni adla günceller.

**Neden veritabanı yerine JSON?**
Projenin boyutu için yeterlidir ve ek kurulum gerektirmez. Çok kullanıcılı gerçek bir sitede veritabanı daha uygun olurdu.

## Sunumda denenebilecekler

1. **Giriş:** `GoncaHocam` / `php7227` ile giriş. Yanlış şifrede hata mesajı çıkar.
2. **Kelime defteri:** kelime ekle, ara, düzenle, sil. Boş alan ve uygunsuz kelime gönderince hata mesajı çıkar. Aynı adlı iki kayıt eklenip biri düzenlendiğinde diğeri değişmez.
3. **Oyun:** günlük ve sınırsız mod, Türkçe ve İngilizce. Oyun sonunda kelimenin anlamı ve "Deftere ekle" düğmesi.
4. **Canlı meydan okuma:** iki ayrı tarayıcıda (örneğin biri gizli pencere) iki hesapla giriş yapılır. Biri meydan okuma gönderir, diğeri kabul eder; iki ekran da yenilemeden oyuna geçer ve tahtalar canlı ilerler.
5. **Canlı arama:** üstteki arama kutusuna birkaç harf yazınca kullanıcı önerileri çıkar.
6. **Yetki:** demo hesabıyla `admin.php` açılınca temalı 403 sayfası çıkar. `data/users.json` adresi tarayıcıdan açılamaz.
7. **localStorage:** tema veya dil değiştirilip sayfa kapatılıp açılınca seçim korunur.

## Bilinen eksikler

- Kelime anlamları TDK ve Free Dictionary API'den gelir. İnternet yoksa oyun çalışır ama yeni anlamlar gösterilemez.
- Veriler JSON dosyalarında olduğu için proje, aynı anda çok sayıda kullanıcının yazdığı bir ortam için tasarlanmamıştır.
- E-posta gönderilmediği için şifre sıfırlama kurtarma koduyla yapılır; kodunu kaybeden kullanıcıya yönetici yardımcı olur.
- Meydan okumalar birkaç saniyede bir sunucuya sorularak (polling) canlı tutulur; anlık bağlantı (WebSocket) kullanılmadı.

## Klasör yapısı

```
WordNerd/
├── index.php            Oyun ekranı
├── login.php            Kullanıcı girişi ve admin girişi
├── register.php         Kayıt (yeni hesaplar oyuncu olur, yöneticiler config.php içindeki ADMINS listesindedir)
├── logout.php           Çıkış
├── guest.php            Misafir girişi (GuestXXXX)
├── profile.php          Profil, avatar, ödüller, istatistikler
├── leaderboard.php      Liderlik tabloları (günlük, sınırsız, meydan okuma)
├── about.php            Hakkında sayfası (tanıtım, rakamlar, modlar, temalar, geliştirici); giriş ekranındaki kısa tanıtım includes/about.php
├── timed.php            Zamanlı mod (1 ve 2 dakika)
├── search.php           @kullanıcı arama
├── follow.php           Takip et / takipten çık
├── follows.php          Takipçi ve takip edilen listeleri
├── challenges.php       Meydan okuma oluşturma ve listeler
├── challenge.php        Meydan okuma serisi: skor, turlar, katılma, canlı tahtalar
├── notifications.php    Bildirimler
├── sohbet.php           Sohbet: günün kelimesi yorumları ve genel sohbet
├── notebook.php         Kelime defteri (ekleme, listeleme, düzenleme, silme)
├── settings.php         Hesap ayarları (kullanıcı adı, şifre, kurtarma kodu, hesabı silme)
├── forgot.php           Şifremi unuttum (kurtarma koduyla yeni şifre)
├── api/typing.php       Meydan okumada kaç harf yazıldığını bildirir (harfler gönderilmez)
├── admin.php            Yönetim paneli (kelimeler, sözlük, kullanıcılar, yedekleme, skorlar)
├── router.php           Sadece php -S için erişim kuralları
├── config.php           Ayarlar, session, include'lar
├── config.local.example.php  Sunucuya özel ayarlar için örnek (config.local.php olarak kopyalanır)
├── api/
│   ├── game.php         Oyun API'si (start, guess)
│   ├── define.php       Kelime anlamı API'si
│   ├── search.php       Canlı arama önerileri (kullanıcılar, admin için kelimeler)
│   ├── challenge.php    Meydan okumanın canlı durumu (oyuncular, tahtaların renkleri)
│   ├── sohbet.php       Sohbet mesajlarını okuma, gönderme, silme
│   └── notebook.php     Oyundan deftere kelime ekleme API'si
├── includes/
│   ├── helpers.php      e(), lower(), upper(), letters(), json_response()
│   ├── storage.php      read_json(), write_json()
│   ├── words.php        Kelime listeleri, günlük/rastgele kelime
│   ├── auth.php         Kayıt, giriş, yetki, CSRF
│   ├── game.php         Renk hesaplama, zor mod, oyun durumu
│   ├── scores.php       Skor kaydı, filtreleme, istatistik
│   ├── rewards.php      Avatar, seri, puan, ödüller, liderlik
│   ├── social.php       Takip sistemi ve kullanıcı arama
│   ├── notifications.php Bildirimler
│   ├── challenges.php   Meydan okuma serileri (Bo1/Bo3/Bo5/Sınırsız, 2-3 oyuncu, canlı ilerleme)
│   ├── notebook.php     Kelime defteri kayıtları ve doğrulama
│   ├── chat.php         Sohbet odaları, GIF linki doğrulama, spoiler
│   ├── account.php      Şifre, kullanıcı adı, kurtarma kodu, hesap silme
│   ├── banned.php       Uygunsuz kelime listesi ve kontrolü
│   ├── backup.php       Yedekleme ve geri yükleme
│   ├── dictionary.php   TDK ve Free Dictionary API, önbellek
│   ├── filters.php      Dil/zaman filtre formu
│   ├── about.php        Tanıtım içeriği (Hakkında, giriş ve kayıt ekranı)
│   └── layout.php       Ortak üst bar ve alt bilgi
├── data/                (tarayıcıdan erişime kapalı)
│   ├── users.json
│   ├── scores.json
│   ├── definitions.json
│   ├── daily.json       Bugünün günlük kelimeleri
│   ├── challenges.json
│   ├── notifications.json
│   ├── notebook.json    Kelime defteri kayıtları (ilk kayıtta oluşur)
│   ├── backups/         Sunucudaki otomatik yedekler
│   └── words/words_{tr|en}_5.json
└── assets/
    ├── css/style.css    10 tema: Klasik, Okyanus, Neon, Granit, Toprak, Yakut, Orman ve Klasik Koyu ve hareketli arka planlı Retro Dalga, Altın
    └── js/
        ├── i18n.js      TR/EN arayüz çevirileri
        ├── common.js    Tema, arayüz dili, filtre hafızası (localStorage)
        ├── avatar.js    SVG avatar çizimi
        ├── suggest.js   Arama kutularında canlı öneri listesi
        ├── challenge.js Canlı meydan okuma tahtaları
        ├── game.js      Tahta, klavye, API istekleri, paylaşma
        └── profile.js   Avatar düzenleyici
```
