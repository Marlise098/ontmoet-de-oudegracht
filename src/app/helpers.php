<?php
/**
 * Kleine hulpfuncties die overal gebruikt worden.
 */
declare(strict_types=1);

/** HTML-veilig maken (tegen XSS). */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Doorsturen naar een andere pagina en stoppen. */
function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/** Flash-melding opslaan voor de volgende pagina (succes/fout). */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Flash-meldingen ophalen (en wissen). */
function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/** Tekstveld uit een formulier ophalen, zonder spaties aan het begin en eind. */
function input_text(array $input, string $key): string
{
    return trim((string) ($input[$key] ?? ''));
}

/** Formulierwaarde van een vorige (mislukte) poging ophalen. */
function old(string $key, mixed $default = ''): mixed
{
    return $_SESSION['old'][$key] ?? $default;
}

/** Seconden als m:ss tonen, bijvoorbeeld 84 -> "1:24". */
function format_time(float|int|string $seconds): string
{
    $total = max(0, (int) round((float) $seconds));
    return sprintf('%d:%02d', intdiv($total, 60), $total % 60);
}

/** "1:24" of "84" of "1:24.5" omzetten naar seconden. Geeft null bij ongeldige invoer. */
function parse_time(string $input): ?float
{
    $input = trim(str_replace(',', '.', $input));
    if ($input === '') {
        return null;
    }
    if (preg_match('/^(\d{1,3}):([0-5]?\d(?:\.\d+)?)$/', $input, $parts)) {
        return (int) $parts[1] * 60 + (float) $parts[2];
    }
    if (preg_match('/^\d+(?:\.\d+)?$/', $input)) {
        return (float) $input;
    }
    return null;
}

/** Tekst inkorten voor overzichten (met een beletselteken aan het eind). */
function excerpt(string $text, int $length = 120): string
{
    $text = trim(preg_replace('/\s+/', ' ', $text) ?? '');
    return mb_strlen($text) > $length ? rtrim(mb_substr($text, 0, $length - 1)) . '…' : $text;
}

/** Is dit een geldige http(s)-link of een pad binnen de site (zoals /media/... of uploads/...)? */
function is_safe_url(string $url): bool
{
    if ($url === '') {
        return false;
    }
    if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
        return true;
    }
    // Relatief pad binnen de site, zoals uploads/2026/foto.jpg of media.php?file=film.mp4
    if (preg_match('#^[A-Za-z0-9_\-][A-Za-z0-9_.\-/]*(\?[A-Za-z0-9_=.\-&%]*)?$#', $url) && !str_contains($url, '..')) {
        return true;
    }
    return (bool) filter_var($url, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $url);
}

/**
 * Adres van de film of een ander mediabestand, zodat het overal werkt
 * (ook als de website in een submap staat, zoals http://localhost/Website/).
 * "/media/film.mp4" wordt "media/film.mp4". Relatieve adressen krijgen $prefix ervoor.
 */
function media_url(string $url, string $prefix = ''): string
{
    // Oude adressen (/media/x of media.php?file=x) omzetten naar media/x
    if (preg_match('#^/media/([^/?]+)$#', $url, $m) || preg_match('#^media\.php\?file=([^&]+)$#', $url, $m)) {
        $url = 'media/' . rawurlencode(rawurldecode($m[1]));
    }
    if ($url !== '' && !preg_match('#^(https?:)?//#i', $url) && !str_starts_with($url, '/')) {
        return $prefix . $url;
    }
    return $url;
}
