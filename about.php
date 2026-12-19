<?php
require_once __DIR__ . '/config.php';

page_header('nav_about', 'Hakkında', 'about.php');
?>
<section class="card about">
    <?php about_intro(); ?>
</section>
<?php page_footer(); ?>
