<?php
// Oyun sonundaki "Deftere ekle" düğmesi bu adrese istek atar.
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'err_method'], 405);
}

$user = current_user();
if ($user === null || is_guest($user)) {
    json_response(['ok' => false, 'error' => 'err_auth'], 401);
}
if (!check_csrf()) {
    json_response(['ok' => false, 'error' => 'err_csrf'], 403);
}

$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) {
    json_response(['ok' => false, 'error' => 'err_bad_request'], 400);
}

$fields = note_input($in);
$error  = validate_note($fields);
if ($error !== null) {
    json_response(['ok' => false, 'error' => $error], 422);
}
// Düğmeye tekrar basılınca aynı kelime ikinci kez eklenmesin.
if (in_array($fields['word'], array_column(notes_of($user['username']), 'word'), true)) {
    json_response(['ok' => false, 'error' => 'note_exists'], 409);
}
if (!add_note($user['username'], $fields)) {
    json_response(['ok' => false, 'error' => 'err_note_save'], 500);
}
json_response(['ok' => true]);
