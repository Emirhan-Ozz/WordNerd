<?php
// Veri dosyası var ama okunamıyor ya da JSON'u bozuk.
class StorageException extends RuntimeException
{
}

// Dosya yoksa $default döner. Dosya bozuksa boş liste dönmez, hata fırlatır;
// böylece bozuk dosyanın üzerine boş liste yazılmaz.
function read_json(string $file, array $default = []): array
{
    $path = DATA_DIR . '/' . $file;
    if (!file_exists($path)) {
        return $default;
    }

    $content = false;
    $handle  = @fopen($path, 'rb');
    if ($handle !== false) {
        flock($handle, LOCK_SH); // başka bir istek yazıyorsa bitmesini bekle
        $content = stream_get_contents($handle);
        fclose($handle);
    }

    $data = $content === false ? null : json_decode($content, true);
    if (!is_array($data)) {
        throw new StorageException($file);
    }
    return $data;
}

function write_json(string $file, array $data): bool
{
    $path = DATA_DIR . '/' . $file;
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        return false;
    }
    return file_put_contents($path, $json, LOCK_EX) !== false;
}

// Bozuk dosya hatasında veriye dokunmadan anlaşılır bir mesaj gösterir.
function show_storage_error(StorageException $ex): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        header_remove('Content-Disposition');
    }
    if (basename(dirname($_SERVER['SCRIPT_NAME'] ?? '')) === 'api') {
        json_response(['ok' => false, 'error' => 'err_storage'], 500);
    }
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!DOCTYPE html><html lang="tr"><head><meta charset="UTF-8"><title>Veri hatası · WordNerd</title>'
        . '<link rel="stylesheet" href="assets/css/style.css"></head><body><main class="page"><section class="card">'
        . '<h1>Veri dosyası okunamadı</h1>'
        . '<p><b>data/' . e($ex->getMessage()) . '</b> dosyası okunamıyor veya JSON biçimi bozuk. Bu dosyanın üzerine yazılmadı.</p>'
        . '<p>Dosyayı düzeltip ya da yedekten geri koyup sayfayı yenile.</p>'
        . '</section></main></body></html>';
}
