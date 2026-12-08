<?php
function e($text): string
{
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

// POST alanını metin olarak okur. Dizi gibi yanlış tipte gelen değer boş sayılır.
function post_text(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? $value : '';
}

// Adresteki (GET) değeri metin olarak okur. Yanlış tipte gelen değer boş sayılır.
function get_text(string $key): string
{
    $value = $_GET[$key] ?? '';
    return is_string($value) ? $value : '';
}

function lower(string $text, string $lang): string
{
    $text = trim($text);
    if ($lang === 'tr') {
        $text = str_replace(['I', 'İ'], ['ı', 'i'], $text);
    }
    return mb_strtolower($text, 'UTF-8');
}

function upper(string $text, string $lang): string
{
    if ($lang === 'tr') {
        $text = str_replace(['i', 'ı'], ['İ', 'I'], $text);
    }
    return mb_strtoupper($text, 'UTF-8');
}

function letters(string $word): array
{
    return mb_str_split($word, 1, 'UTF-8');
}

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
