<?php
require_once __DIR__ . '/config.php';
$me   = require_member();
$name = $me['username'];

function notebook_back(string $msgKey, string $type = 'success'): void
{
    flash($msgKey, $type);
    header('Location: notebook.php');
    exit;
}

$error  = null;
$editId = get_text('edit');
$form   = ['word' => '', 'meaning' => '', 'note' => '', 'lang' => 'tr'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id     = post_text('id');

    if (!check_csrf()) {
        notebook_back('err_csrf', 'error');
    }
    if (!in_array($action, ['add', 'update', 'delete'], true)) {
        notebook_back('err_bad_request', 'error');
    }
    if ($action !== 'add' && find_note($id, $name) === null) {
        notebook_back('err_not_found', 'error');
    }

    if ($action === 'delete') {
        delete_note($id, $name) ? notebook_back('msg_note_deleted') : notebook_back('err_not_found', 'error');
    }

    $form   = note_input($_POST);
    $error  = validate_note($form);
    $editId = $action === 'update' ? $id : '';
    if ($error === null) {
        $ok = $action === 'add' ? add_note($name, $form) : update_note($id, $name, $form);
        if ($ok) {
            notebook_back($action === 'add' ? 'msg_note_added' : 'msg_note_updated');
        }
        $error = 'err_not_found';
    }
} elseif ($editId !== '') {
    $form = find_note($editId, $name);
    if ($form === null) {
        notebook_back('err_not_found', 'error');
    }
    $form['lang'] ??= 'tr';
} else {
    $form = note_input($_GET); // oyundan gelen kelime forma hazır yazılır
}

$q     = trim(get_text('q'));
$all   = notes_of($name);
$notes = $q === '' ? $all : search_notes($all, $q);

page_header('nav_notebook', 'Kelime defteri', 'notebook.php');
?>
<section class="card">
    <?php if ($editId !== ''): ?>
        <h2 data-i18n="note_edit_title">Kaydı düzenle</h2>
    <?php else: ?>
        <h2 data-i18n="note_add_title">Yeni kelime ekle</h2>
    <?php endif; ?>
    <?= alert_box($error) ?>
    <form method="post" action="notebook.php" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $editId !== '' ? 'update' : 'add' ?>">
        <input type="hidden" name="id" value="<?= e($editId) ?>">
        <label><span data-i18n="lang">Dil</span>
            <select name="lang">
                <option value="tr" <?= $form['lang'] === 'tr' ? 'selected' : '' ?> data-i18n="lang_tr">Türkçe</option>
                <option value="en" <?= $form['lang'] === 'en' ? 'selected' : '' ?> data-i18n="lang_en">İngilizce</option>
            </select></label>
        <label><span data-i18n="word">Kelime</span>
            <input name="word" value="<?= e($form['word']) ?>" required maxlength="<?= NOTE_WORD_MAX ?>"></label>
        <label><span data-i18n="meaning">Anlamı</span>
            <input name="meaning" value="<?= e($form['meaning']) ?>" required maxlength="<?= NOTE_MEANING_MAX ?>"></label>
        <label><span data-i18n="note_optional">Not (isteğe bağlı)</span>
            <input name="note" value="<?= e($form['note']) ?>" maxlength="<?= NOTE_TEXT_MAX ?>"></label>
        <div class="dialog-actions">
            <?php if ($editId !== ''): ?>
                <button class="btn primary" data-i18n="save">Kaydet</button>
                <a class="btn ghost" href="notebook.php" data-i18n="cancel">Vazgeç</a>
            <?php else: ?>
                <button class="btn primary" data-i18n="add">Ekle</button>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="card">
    <div class="card-head">
        <h2 data-i18n="nav_notebook">Kelime defteri</h2>
        <form method="get" class="filters">
            <input name="q" value="<?= e($q) ?>" placeholder="Ara" data-i18n-placeholder="search" aria-label="Ara">
            <button class="btn small" data-i18n="search">Ara</button>
        </form>
    </div>
    <?php if (!$all): ?>
        <p class="muted" data-i18n="notes_empty">Henüz kayıt eklenmedi.</p>
    <?php elseif (!$notes): ?>
        <p class="muted" data-i18n="notes_no_match">Uygun kayıt bulunamadı.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table class="table notes-table">
            <thead><tr>
                <th data-i18n="word">Kelime</th><th data-i18n="lang">Dil</th><th data-i18n="meaning">Anlamı</th>
                <th data-i18n="note">Not</th><th data-i18n="date">Tarih</th><th></th>
            </tr></thead>
            <tbody>
            <?php foreach ($notes as $n): ?>
                <tr>
                    <td><b><?= e(note_word($n)) ?></b></td>
                    <td><?= e(strtoupper($n['lang'] ?? 'tr')) ?></td>
                    <td><?= e($n['meaning']) ?></td>
                    <td><?= $n['note'] !== '' ? e($n['note']) : '–' ?></td>
                    <td><?= e(substr($n['created_at'], 0, 10)) ?></td>
                    <td class="row-actions">
                        <form method="post" action="notebook.php" onsubmit="return confirm(WN.t('confirm_delete'))">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= e($n['id']) ?>">
                            <a class="btn small" href="notebook.php?edit=<?= e($n['id']) ?>" data-i18n="edit">Düzenle</a>
                            <button class="btn small danger" name="action" value="delete" data-i18n="delete">Sil</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>
<?php page_footer(); ?>
