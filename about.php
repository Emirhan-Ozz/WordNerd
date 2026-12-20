<?php
require_once __DIR__ . '/config.php';

// a few live numbers for the "in numbers" strip
$stats = [
    'words_tr' => count(load_words('tr')['answers'] ?? []),
    'words_en' => count(load_words('en')['answers'] ?? []),
    'players'  => count(array_filter(read_json('users.json'), fn($u) => !is_guest_name($u['username'] ?? ''))),
    'games'    => count(read_json('scores.json')),
];
$fmt = fn(int $n) => number_format($n, 0, ',', '.');

page_header('nav_about', 'Hakkında', 'about.php');
?>
<div class="about-page">

<section class="card ab-hero">
    <div class="ab-hero-text">
        <p class="ab-kicker" data-i18n="ab_kicker">Türkçe + İngilizce kelime oyunu</p>
        <h2 class="ab-title">Word<span>Nerd</span></h2>
        <p class="ab-lead" data-i18n="ab_lead">Her gün yeni bir kelime, arkadaşlarınla canlı düellolar, zamana karşı yarış ve oynadıkça büyüyen bir kelime defteri. Hepsi tek bir sitede, iki dilde.</p>
        <div class="ab-cta">
            <a class="btn primary" href="index.php" data-i18n="ab_play">Hemen oyna</a>
            <a class="btn" href="leaderboard.php" data-i18n="nav_leaderboard">Liderlik</a>
        </div>
    </div>
    <div class="ab-hero-art">
        <?= nerdy_tag('wave', 'ab-nerdy') ?>
        <div class="ab-board" aria-hidden="true">
            <div><span class="tile absent">C</span><span class="tile present">R</span><span class="tile absent">A</span><span class="tile present">N</span><span class="tile present">E</span></div>
            <div><span class="tile absent">T</span><span class="tile present">R</span><span class="tile present">E</span><span class="tile present">N</span><span class="tile present">D</span></div>
            <div><span class="tile correct">N</span><span class="tile correct">E</span><span class="tile correct">R</span><span class="tile correct">D</span><span class="tile correct">Y</span></div>
        </div>
    </div>
</section>

<section class="ab-numbers" aria-label="Rakamlarla WordNerd">
    <div><b><?= $fmt($stats['words_tr']) ?></b><span data-i18n="ab_n_tr">Türkçe cevap kelimesi</span></div>
    <div><b><?= $fmt($stats['words_en']) ?></b><span data-i18n="ab_n_en">İngilizce cevap kelimesi</span></div>
    <div><b><?= $fmt($stats['players']) ?></b><span data-i18n="ab_n_players">kayıtlı oyuncu</span></div>
    <div><b><?= $fmt($stats['games']) ?></b><span data-i18n="ab_n_games">oynanmış oyun</span></div>
</section>

<section class="card ab-how">
    <h2 data-i18n="ab_how_title">Nasıl oynanır?</h2>
    <ol class="ab-steps">
        <li>
            <span class="ab-step-no">1</span>
            <div><b data-i18n="ab_step1_t">Bir kelime yaz</b><p data-i18n="ab_step1">5 harfli, gerçek bir kelime gir ve Enter'a bas. 6 hakkın var.</p></div>
        </li>
        <li>
            <span class="ab-step-no">2</span>
            <div><b data-i18n="ab_step2_t">Renklere bak</b>
                <p><span class="dot correct"></span> <span data-i18n="about_green">Yeşil: harf kelimede var ve yeri doğru.</span><br>
                   <span class="dot present"></span> <span data-i18n="about_yellow">Sarı: harf kelimede var ama yeri farklı.</span><br>
                   <span class="dot absent"></span> <span data-i18n="about_gray">Gri: harf kelimede yok.</span></p></div>
        </li>
        <li>
            <span class="ab-step-no">3</span>
            <div><b data-i18n="ab_step3_t">Daralt ve bul</b><p data-i18n="ab_step3">Gri harfler bir daha yazılamaz, aynı kelime iki kez denenemez. Bitince kelimenin anlamını görür, istersen deftere eklersin.</p></div>
        </li>
    </ol>
</section>

<section class="ab-grid">
    <article class="card ab-feature"><span class="ab-ico">📅</span><h3 data-i18n="mode_daily">Günlük</h3><p data-i18n="about_f_daily">Her gün herkes için aynı kelime, gece 00.00'da yenilenir.</p></article>
    <article class="card ab-feature"><span class="ab-ico">♾️</span><h3 data-i18n="mode_unlimited">Sınırsız</h3><p data-i18n="about_f_unlimited">İstediğin kadar oyna, her oyunda yeni kelime.</p></article>
    <article class="card ab-feature"><span class="ab-ico">🔒</span><h3 data-i18n="hard_mode">Zor mod</h3><p data-i18n="about_f_hard">Bulduğun harfleri sonraki tahminlerde kullanmak zorundasın.</p></article>
    <article class="card ab-feature"><span class="ab-ico">⏱️</span><h3 data-i18n="nav_timed">Zamanlı</h3><p data-i18n="about_f_timed">1 hazır tahminden yola çıkıp kelimeyi 3 hakta bul; kullanılmayan haklar ve arka arkaya bilmek ekstra puan, ilk hakta bilene +10 sn.</p></article>
    <article class="card ab-feature"><span class="ab-ico">⚔️</span><h3 data-i18n="challenges">Meydan okumalar</h3><p data-i18n="about_f_challenge">2-3 kişiyle canlı seri; rakibin tahtasını renklerle anlık görürsün.</p></article>
    <article class="card ab-feature"><span class="ab-ico">💬</span><h3 data-i18n="nav_chat">Sohbet</h3><p data-i18n="ab_f_chat">Günün kelimesi için spoiler korumalı yorumlar ve GIF paylaşılabilen genel sohbet.</p></article>
    <article class="card ab-feature"><span class="ab-ico">🏆</span><h3 data-i18n="nav_leaderboard">Liderlik</h3><p data-i18n="about_f_leaderboard">Günlük, sınırsız, meydan okuma ve zamanlı sıralamalar; 2 haftalık sezonlar ve ilk 3'e özel unvanlar.</p></article>
    <article class="card ab-feature"><span class="ab-ico">🎖️</span><h3 data-i18n="rewards">Ödüller</h3><p data-i18n="about_f_rewards">Kolay, orta ve zor başarımlarla açılan avatar parçaları ve unvanlar.</p></article>
    <article class="card ab-feature"><span class="ab-ico">📒</span><h3 data-i18n="nav_notebook">Kelime defteri</h3><p data-i18n="about_f_notebook">Öğrendiğin kelimeleri anlamlarıyla sakla.</p></article>
</section>

<section class="card ab-themes">
    <h2 data-i18n="ab_themes_title">Kendi görünümünü seç</h2>
    <p class="muted" data-i18n="ab_themes_text">Her temanın kendi hareketli sahnesi var. Birine tıkla, site anında değişsin.</p>
    <div class="ab-theme-list" id="abThemes"></div>
</section>

<section class="card ab-nerdy-card">
    <?= nerdy_tag('flick', 'ab-nerdy-small') ?>
    <div>
        <h2 data-i18n="ab_nerdy_title">Maskotumuz Nerdy</h2>
        <p data-i18n="ab_nerdy_text">Harf karesi gövdeli, gözlüklü Nerdy Blender'da modellendi ve canlandırıldı. Sen yazarken düşünür, doğru harfte zıplar, kazanınca sevinir; rengi de seçtiğin temaya bürünür.</p>
    </div>
</section>

<section class="ab-two">
    <div class="card">
        <h2 data-i18n="ab_tech_title">Nasıl yapıldı?</h2>
        <ul class="ab-tech">
            <li><b>PHP 8</b> <span data-i18n="ab_tech_php">sunucu tarafı, oturumlar ve oyun kuralları</span></li>
            <li><b>JSON</b> <span data-i18n="ab_tech_json">veritabanı yerine dosyalarda saklanan veriler</span></li>
            <li><b>JavaScript</b> <span data-i18n="ab_tech_js">kütüphanesiz; canlı tahtalar, sohbet ve animasyonlar</span></li>
            <li><b>CSS</b> <span data-i18n="ab_tech_css">11 tema ve hareketli sahneler</span></li>
            <li><b>Blender</b> <span data-i18n="ab_tech_blender">Nerdy'nin modeli ve animasyonları</span></li>
        </ul>
    </div>
    <div class="card ab-dev">
        <h2 data-i18n="about_dev_title">Geliştirici</h2>
        <div class="ab-dev-head">
            <span class="ab-dev-badge" aria-hidden="true">EÖ</span>
            <div><b>Emirhan Öz</b> <span class="muted">(Encorist)</span></div>
        </div>
        <p class="muted" data-i18n="about_dev">İzmir Ekonomi Üniversitesi Bilgisayar Programcılığı öğrencisi. WordNerd, İnternet Programcılığı II dersinin dönem projesi olarak başladı ve geliştirilmeye devam ediyor.</p>
        <a class="btn small" href="https://github.com/Emirhan-Ozz/WordNerd" target="_blank" rel="noopener">GitHub</a>
    </div>
</section>

</div>
<?php page_footer(['assets/js/about.js']); ?>
