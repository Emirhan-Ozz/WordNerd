<?php
// Örnek sunucu ayarları. Kullanmak için bu dosyayı config.local.php adıyla kopyala ve değerleri değiştir.
// config.local.php GitHub'a gönderilmez (.gitignore). İçinde tanımlanan listeler config.php'dekilerin yerine geçer.
//
// Şifre hashi üretmek için:
//   C:\xampp\php\php.exe -r "echo password_hash('yeni-sifre', PASSWORD_DEFAULT);"

define('ADMINS', [
    'YoneticiAdi' => 'buraya-password_hash-ciktisi',
]);

define('DEMO_USERS', [
    'DemoHesap' => 'buraya-password_hash-ciktisi',
]);
