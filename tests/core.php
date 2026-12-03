<?php

declare(strict_types=1);

require __DIR__ . '/../mgd-infobanner/src/Core/Config.php';
require __DIR__ . '/../mgd-infobanner/src/Core/Renderer.php';
require __DIR__ . '/../mgd-infobanner/src/Core/Placement.php';
require __DIR__ . '/../mgd-infobanner/src/Core/AdminForm.php';

use Mgd\Infobanner\Core\AdminForm;

use Mgd\Infobanner\Core\Config;
use Mgd\Infobanner\Core\Placement;
use Mgd\Infobanner\Core\Renderer;

$fails = 0;
$count = 0;
$ok = static function (bool $cond, string $what) use (&$fails, &$count): void {
    $count++;
    if (!$cond) {
        $fails++;
        echo "FEHLER: $what\n";
    }
};

// Links
foreach (['https://michael-gahn.de/support', 'http://x.de', '/kontakt', '/shop?a=1&b=2', '#support', '?s=1', 'mailto:info@example.org', 'mailto:info@example.org?subject=Hallo', 'tel:+4922812345'] as $u) {
    $ok(Config::url($u) === $u, "erlaubt: $u");
}
$ok(Config::url('www.example.org/a') === 'https://www.example.org/a', 'www bekommt https');
foreach (['javascript:alert(1)', 'JaVaScRiPt:alert(1)', "java\tscript:alert(1)", 'data:text/html,x', 'vbscript:x', '//evil.example', '/\\evil.example', "/\n/evil", 'https://user@evil.example/', 'https://', 'ftp://x.de', 'kontakt', 'https://a.de/"onmouseover=1', 'mailto:javascript', ' ', 'tel:abc'] as $u) {
    $ok(Config::url($u) === '', 'abgelehnt: ' . json_encode($u));
}
// Farben
$ok(Config::color('#FFF', '#000000') === '#ffffff', 'kurze Farbe');
$ok(Config::color('rgb(255, 122, 0)', '#000000') === '#ff7a00' && Config::color('rgba(0,0,0,0.5)', '#111111') === '#000000' && Config::color('#ff7a00cc', '#000000') === '#ff7a00', 'OPC Farben');
$ok(Config::color('rgb(999,0,0)', '#111111') === '#111111', 'rgb zu gross');
$ok(Config::selector('#footer > div') === '#footer > div' && Config::selector('a{x}') === '' && Config::selector('<b') === '', 'Selektor');
foreach (['red', '#12', 'url(x)', '#000000;x:y', ['a']] as $c) {
    $ok(Config::color($c, '#123456') === '#123456', 'Farbe abgelehnt: ' . json_encode($c));
}
// Ausgabe maskiert
$html = Renderer::render(['prefix' => '<script>1</script>:', 'text' => '"a" & <img src=x onerror=1>', 'button_label' => "'><b>", 'button_url' => '/a?x=1&y=2', 'color1' => 'expression(1)']);
$ok(!str_contains($html, '<script>') && !str_contains($html, '<img') && !str_contains($html, '<b>'), 'kein fremdes HTML');
$ok(str_contains($html, 'href="/a?x=1&amp;y=2"'), 'Link maskiert');
$ok(str_contains($html, '--mgdib-bg:#ff9d24'), 'kaputte Farbe = Standard');
$ok(Renderer::render(['button_label' => 'x', 'button_url' => '/x']) === '', 'ohne Text kein Banner');
$ok(!str_contains(Renderer::render(['text' => 'a', 'button_label' => 'x', 'button_url' => 'javascript:1']), '<a '), 'böser Link = kein Knopf');
$tab = Renderer::render(['text' => 'a', 'button_label' => 'x', 'button_url' => '/x', 'button_new_tab' => '1']);
$ok(str_contains($tab, 'rel="noopener noreferrer"') && str_contains($tab, 'neuem Tab'), 'neuer Tab sicher');
$ok(str_contains(Renderer::render(['text' => 'a', 'closable' => true]), 'data-mgdib-key='), 'Schliessen Merker');
$ok(!str_contains(Renderer::render(['text' => 'a']), 'mgdib--global'), 'Einzel Banner nicht global');
// Listen
$list = Config::sanitizeList([['id' => 'a'], ['id' => 'a'], ['id' => '../x'], 'quatsch']);
$ok(count($list) === 3 && count(array_unique(array_column($list, 'id'))) === 3, 'IDs eindeutig');
$ok(count(Config::sanitizeList(array_fill(0, 30, ['text' => 'x']))) === Config::MAX_BANNERS, 'Limit');
$ok(Config::sanitizeList('x') === [], 'kein Array');
$ok(mb_strlen(Config::sanitize(['text' => str_repeat('ä', 900)])['text']) === 500, 'Länge');
$ok(Config::sanitize(['text' => "a\u{202E}b\x00c"])['text'] === 'a b c', 'Steuerzeichen');
$ok(Config::sanitize(['active' => 'false'])['active'] === false, 'false bleibt aus');
// Platzierung
$b = [
    ['active' => 1, 'text' => 'A', 'position' => 'above_footer', 'visibility' => 'all'],
    ['active' => 1, 'text' => 'B', 'position' => 'top', 'visibility' => 'home'],
    ['active' => 1, 'text' => 'C', 'position' => 'bottom_fixed', 'visibility' => 'no_checkout'],
    ['active' => 0, 'text' => 'D', 'position' => 'top'],
    ['active' => 1, 'text' => 'E', 'position' => 'none'],
];
$p = Placement::collect($b, false, false);
$ok(array_keys($p) === ['above_footer', 'bottom_fixed'], 'Unterseite');
$ok(str_starts_with($p['bottom_fixed'], '<div class="mgdib-dock">'), 'Dock');
$ok(array_keys(Placement::collect($b, true, false)) === ['above_footer', 'top', 'bottom_fixed'], 'Startseite');
$ok(array_keys(Placement::collect($b, false, true)) === ['above_footer'], 'Kasse');
// Kontrast: alle Vorlagen müssen lesbar sein
foreach (Config::presets() as $key => $preset) {
    $ok(Config::contrastWarnings($preset + ['button_label' => 'x']) === [], "Kontrast Vorlage $key " . implode(' ', Config::contrastWarnings($preset + ['button_label' => 'x'])));
}
$ok(Config::contrastWarnings(['text_color' => '#ffffff', 'color1' => '#ffffff']) !== [], 'Warnung bei weiss auf weiss');

// Formular
$l = AdminForm::fromPost(['add' => '1']);
$ok(count($l) === 1 && $l[0]['prefix'] === 'Neues System:' && $l[0]['active'] === false, 'erstes Banner = Beispiel');
$l = AdminForm::fromPost(['banner' => [['id' => '1', 'text' => 'a', 'delete' => '1'], ['id' => '2', 'text' => 'b', 'preset' => 'blau']]]);
$ok(count($l) === 1 && $l[0]['id'] === '2' && $l[0]['color1'] === '#101c3f' && $l[0]['active'] === false, 'löschen + Vorlage');
$form = AdminForm::render([['text' => '</textarea><script>x</script>', 'name' => '"><script>']], '/x?a=1&b=2', '<input type="hidden" name="t">', static fn (string $id): string => 'ID ' . $id);
$ok(!str_contains($form, '<script>'), 'Formular maskiert');
$ok(substr_count($form, 'name="save"') === 2, 'Speichern Knopf');

// Zeitraum von / bis
$tz = new DateTimeZone('Europe/Berlin');
$ok(Config::date('2026-12-05T10:30') === '2026-12-05T10:30' && Config::date('2026-12-05 10:30:00') === '2026-12-05T10:30', 'Datum Formular');
$ok(Config::date('05.12.2026 10:30 Uhr') === '2026-12-05T10:30' && Config::date('5.12.2026') === '2026-12-05T00:00' && Config::date('2026-12-31', true) === '2026-12-31T23:59', 'Datum deutsch / nur Tag');
$ok(Config::date('2026-12-05T09:00:00.000+00:00') === '2026-12-05T09:00+00:00', 'Datum Shopware');
foreach (['morgen', '31.02.2026', '2026-13-01', '2026-12-05T25:00', '1999-01-01', '"><b>', ['x']] as $bad) {
    $ok(Config::date($bad) === '', 'Datum abgelehnt: ' . json_encode($bad));
}
$ok(Config::timestamp('2026-12-05T10:00', $tz) === Config::timestamp('2026-12-05T09:00+00:00', $tz), 'Zeitzone');
$now = Config::timestamp('2026-12-10T12:00', $tz);
$z = static fn (string $start, string $end): array => ['active' => 1, 'text' => 'Zeit', 'start' => $start, 'end' => $end];
$ok(Config::schedule($z('', ''), $now, $tz) === 'running' && !str_contains(Renderer::render($z('', ''), false, $now, $tz), 'data-mgdib-'), 'dauerhaft');
$run = Renderer::render($z('2026-12-01T00:00', '2026-12-20T00:00'), false, $now, $tz);
$ok(str_contains($run, 'data-mgdib-until="') && !str_contains($run, ' hidden') && !str_contains($run, 'data-mgdib-from'), 'läuft gerade');
$ok(Renderer::render($z('', '2026-12-10T12:00'), false, $now, $tz) === '', 'abgelaufen');
$ok(Renderer::render($z('2026-12-12T00:00', ''), false, $now, $tz) === '', 'erst übermorgen');
$soon = Renderer::render($z('2026-12-10T20:00', ''), false, $now, $tz);
$ok(str_contains($soon, 'data-mgdib-from="') && str_contains($soon, ' hidden'), 'startet bald = versteckt');
$ok(Config::schedule($z('2026-12-20T00:00', '2026-12-01T00:00'), $now, $tz) === 'invalid' && Renderer::render($z('2026-12-20T00:00', '2026-12-01T00:00'), false, $now, $tz) === '', 'Ende vor Anfang');
$ok(count(Placement::collect([$z('', '2026-12-01T00:00'), $z('2026-12-01T00:00', '')], false, false, $now, $tz)) === 1, 'Platzierung mit Zeitraum');
$ok(substr_count(Placement::collect([$z('', ''), $z('', '2026-12-20T00:00')], false, false, $now, $tz)['above_footer'], 'class="mgdib ') === 2, 'mehrere Banner');
$form = AdminForm::render([$z('2020-01-01T00:00', '2020-02-01T00:00'), $z('2090-01-01T00:00', '')], '', '', static fn (string $id): string => '', '', $tz);
$ok(str_contains($form, 'Abgelaufen') && str_contains($form, 'Geplant') && str_contains($form, 'value="2090-01-01T00:00"') && str_contains($form, 'Europe/Berlin'), 'Formular Zeitraum');
$ok(substr_count($form, 'class="mgdib mgdib--') === 2, 'Vorschau auch ausserhalb vom Zeitraum');

echo $fails === 0 ? "OK $count Tests\n" : "$fails von $count fehlgeschlagen\n";
exit($fails === 0 ? 0 : 1);
