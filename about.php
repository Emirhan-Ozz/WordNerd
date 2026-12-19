<?php
require_once __DIR__ . '/config.php';

page_header('nav_about', 'Hakkında', 'about.php');
?>
<section class="card about">
    <h2 data-i18n="about_title">WordNerd hakkında</h2>
    <p class="about-lead" data-i18n="about_intro">WordNerd, Türkçe ve İngilizce oynanabilen bir kelime tahmin oyunudur. 5 harfli gizli kelimeyi 6 denemede bulmaya çalışırsın; her tahminden sonra harflerin rengi sana ipucu verir.</p>

    <div class="about-demo" aria-hidden="true">
        <span class="tile correct">K</span><span class="tile present">A</span><span class="tile absent">L</span><span class="tile absent">E</span><span class="tile correct">M</span>
    </div>
    <ul class="about-legend">
        <li><span class="dot correct"></span> <span data-i18n="about_green">Yeşil: harf kelimede var ve yeri doğru.</span></li>
        <li><span class="dot present"></span> <span data-i18n="about_yellow">Sarı: harf kelimede var ama yeri farklı.</span></li>
        <li><span class="dot absent"></span> <span data-i18n="about_gray">Gri: harf kelimede yok.</span></li>
    </ul>

    <h3 data-i18n="about_goal_title">Amaç</h3>
    <p data-i18n="about_goal">Kelime dağarcığını oyun oynarken geliştirmek, iki dilde pratik yapmak ve arkadaşlarınla yarışmak. Oyun bitince kelimenin anlamı gösterilir; öğrendiğin kelimeleri tek tıkla kelime defterine ekleyip sonra tekrar edebilirsin.</p>

    <h3 data-i18n="about_features_title">Neler var?</h3>
    <ul class="about-features">
        <li><b data-i18n="mode_daily">Günlük</b> · <span data-i18n="about_f_daily">Her gün herkes için aynı kelime, gece 00.00'da yenilenir.</span></li>
        <li><b data-i18n="mode_unlimited">Sınırsız</b> · <span data-i18n="about_f_unlimited">İstediğin kadar oyna, her oyunda yeni kelime.</span></li>
        <li><b data-i18n="hard_mode">Zor mod</b> · <span data-i18n="about_f_hard">Bulduğun harfleri sonraki tahminlerde kullanmak zorundasın.</span></li>
        <li><b data-i18n="nav_timed">Zamanlı</b> · <span data-i18n="about_f_timed">1-2 hazır tahminden yola çıkıp kelimeyi 2 hakta bul; ilk hakta bilene +10 sn, arka arkaya bilene artan seri puanı.</span></li>
        <li><b data-i18n="challenges">Meydan okumalar</b> · <span data-i18n="about_f_challenge">2-3 kişiyle canlı seri; rakibin tahtasını renklerle anlık görürsün.</span></li>
        <li><b data-i18n="nav_leaderboard">Liderlik</b> · <span data-i18n="about_f_leaderboard">Günlük, sınırsız, meydan okuma ve zamanlı sıralamalar; 2 haftalık sezonlar ve ilk 3'e özel unvanlar.</span></li>
        <li><b data-i18n="rewards">Ödüller</b> · <span data-i18n="about_f_rewards">Kolay, orta ve zor başarımlarla açılan avatar parçaları ve unvanlar.</span></li>
        <li><b data-i18n="nav_notebook">Kelime defteri</b> · <span data-i18n="about_f_notebook">Öğrendiğin kelimeleri anlamlarıyla sakla.</span></li>
        <li><b data-i18n="theme">Tema</b> · <span data-i18n="about_f_themes">7 tema, renk körü modu, Türkçe ve İngilizce arayüz.</span></li>
    </ul>

    <h3 data-i18n="about_dev_title">Geliştirici</h3>
    <div class="about-dev">
        <div>
            <b>Emirhan Öz</b> <span class="muted">(Encorist)</span>
            <p class="muted small" data-i18n="about_dev">İzmir Ekonomi Üniversitesi Bilgisayar Programcılığı öğrencisi. WordNerd, İnternet Programcılığı II dersinin dönem projesi olarak başladı ve geliştirilmeye devam ediyor.</p>
        </div>
        <a class="btn small" href="https://github.com/Emirhan-Ozz/WordNerd" target="_blank" rel="noopener">GitHub</a>
    </div>
</section>
<?php page_footer(); ?>
