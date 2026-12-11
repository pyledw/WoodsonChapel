<?php
/**
 * Bilingual (EN / ES) helper for Woodson Chapel Church of Christ
 * Priority: ?lang= query -> woodson_lang cookie -> Accept-Language header -> default 'en'
 */

function woodson_init_lang(): string {
    $valid = ['en', 'es'];

    if (isset($_GET['lang']) && in_array(strtolower($_GET['lang']), $valid, true)) {
        $lang = strtolower($_GET['lang']);
        if (!headers_sent()) {
            setcookie('woodson_lang', $lang, [
                'expires' => time() + 60 * 60 * 24 * 180,
                'path' => '/',
                'samesite' => 'Lax',
            ]);
        }
        return $lang;
    }

    if (isset($_COOKIE['woodson_lang']) && in_array(strtolower($_COOKIE['woodson_lang']), $valid, true)) {
        return strtolower($_COOKIE['woodson_lang']);
    }

    $accept = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';
    if ($accept !== '') {
        $primary = strtolower(trim(explode(',', $accept)[0]));
        if (str_starts_with($primary, 'es')) {
            return 'es';
        }
    }

    return 'en';
}

$WOODSON_LANG = woodson_init_lang();

function w_is_es(): bool {
    global $WOODSON_LANG;
    return $WOODSON_LANG === 'es';
}

function w_t(string $en, string $es): string {
    return w_is_es() ? $es : $en;
}

function w_lang_url(string $targetLang): string {
    $uri = $_SERVER['REQUEST_URI'] ?? 'index.php';
    $parts = parse_url($uri);
    $path = $parts['path'] ?? 'index.php';
    $query = [];
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $query);
    }
    $query['lang'] = $targetLang;
    return $path . '?' . http_build_query($query);
}
