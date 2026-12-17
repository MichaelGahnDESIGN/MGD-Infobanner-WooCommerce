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
$sub = ['types' => ['content'], 'path' => '/kontakt'];
$home = ['types' => ['home'], 'path' => '/'];
$kasse = ['types' => ['checkout'], 'path' => '/warenkorb'];
$p = Placement::collect($b, $sub);
$ok(array_keys($p) === ['above_footer', 'bottom_fixed'], 'Unterseite');
$ok(str_starts_with($p['bottom_fixed'], '<div class="mgdib-dock">'), 'Dock');
$ok(array_keys(Placement::collect($b, $home)) === ['above_footer', 'top', 'bottom_fixed'], 'Startseite');
$ok(array_keys(Placement::collect($b, $kasse)) === ['above_footer'], 'Kasse');
// Kontrast: alle Vorlagen müssen lesbar sein
foreach (Config::presets() as $key => $preset) {
    $ok(Config::contrastWarnings($preset + ['button_label' => 'x']) === [], "Kontrast Vorlage $key " . implode(' ', Config::contrastWarnings($preset + ['button_label' => 'x'])));
}
$ok(Config::contrastWarnings(['text_color' => '#ffffff', 'color1' => '#ffffff']) !== [], 'Warnung bei weiss auf weiss');

// Formular
$l = AdminForm::fromPost(['add' => '1']);
$ok(count($l) === 1 && $l[0]['prefix'] === 'Neues System:' && $l[0]['active'] === false, 'erstes Banner = Beispiel');
$two = [['id' => '1', 'text' => 'a', 'active' => '1'], ['id' => '2', 'text' => 'b', 'preset' => 'blau']];
$l = AdminForm::fromPost(['banner' => $two, 'del' => '1']);
$ok(count($l) === 1 && $l[0]['id'] === '2' && $l[0]['color1'] === '#101c3f' && $l[0]['active'] === false, 'löschen + Vorlage');
$l = AdminForm::fromPost(['banner' => $two, 'dup' => '1']);
$ok(array_column($l, 'id') === ['1', '3', '2'] && $l[1]['text'] === 'a' && $l[1]['active'] === false && str_ends_with($l[1]['name'], '(Kopie)'), 'duplizieren');
$ok(array_column(AdminForm::fromPost(['banner' => $two, 'del' => '2', 'add' => '1']), 'id') === ['1', '3'], 'neue ID erbt nicht');
$ok(AdminForm::fromPost(['banner' => $two, 'bulk' => 'delete', 'sel' => ['1', '2']]) === [], 'mehrere löschen');
$ok(count(AdminForm::fromPost(['banner' => $two, 'bulk' => 'delete'])) === 2 && count(AdminForm::fromPost(['banner' => $two, 'sel' => ['1']])) === 2, 'ohne Auswahl / Aktion nix weg');
$ok(array_column(AdminForm::fromPost(['banner' => $two, 'bulk' => 'on', 'sel' => ['2', ['x']]]), 'active') === [true, true], 'mehrere einschalten');
$ok(array_column(AdminForm::fromPost(['banner' => $two, 'bulk' => 'off', 'sel' => ['1']]), 'active') === [false, false], 'mehrere ausschalten');
$ok(AdminForm::complete(['mgdib_end' => '1']) && !AdminForm::complete([]), 'Wächter');
$ok(AdminForm::openId(['add' => '1'], $l) === $l[count($l) - 1]['id'] && AdminForm::openId(['open' => '99'], $l) === '', 'offenes Banner');
$full = array_fill(0, Config::MAX_BANNERS, ['text' => 'x']);
$ok(count(AdminForm::fromPost(['banner' => $full, 'dup' => '1', 'add' => '1'])) === Config::MAX_BANNERS, 'Limit beim Kopieren');
// Seiten Auswahl
$s = Config::sanitize(['visibility' => 'no_checkout']);
$ok($s['show_on'] === ['all'] && $s['hide_on'] === ['checkout'] && !isset($s['visibility']), 'alte Einstellung Kasse');
$ok(Config::sanitize(['visibility' => 'home'])['show_on'] === ['home'], 'alte Einstellung Startseite');
$ok(Config::sanitize(['show_on' => [], 'show_paths' => ''])['show_on'] === ['all'], 'nix gewählt = alle');
$ok(Config::sanitize(['show_on' => ['product', 'all']])['show_on'] === ['all'] && Config::sanitize(['show_on' => ['quatsch', ['x'], 'category', 'product']])['show_on'] === ['product', 'category'], 'Typen gesäubert');
$ok(Config::paths("kontakt\r\nhttps://shop.de/sale/*\n/a b\n<x>\n/kontakt#oben\n\\x") === "/kontakt\n/sale/*", 'Pfade: ' . json_encode(Config::paths("kontakt\r\nhttps://shop.de/sale/*\n/a b\n<x>\n/kontakt#oben\n\\x")));
$ok(Config::paths(['a']) === '' && substr_count(Config::paths(implode("\n", range(1, 80))), "\n") === 29, 'Pfade Limit');
$m = static fn (string $list, string $path): bool => Config::pathMatches($list, $path);
$ok($m('/kontakt', '/Kontakt/') && $m('/kontakt', '/kontakt?x=1') && !$m('/kontakt', '/kontakt-2') && !$m('/kontakt', '/'), 'Pfad genau');
$ok($m('/sale/*', '/sale') && $m('/sale/*', '/sale/schuhe/1') && !$m('/sale/*', '/salex'), 'Pfad Stern am Ende');
$ok($m('/*-angebot*', '/winter-angebot-2') && !$m('/a*b*c', '/acb') && $m('/a*b*c', '/axxbyyc') && !$m('/ab*ba', '/aba'), 'Pfad Stern mittendrin');
$ok($m('/', '/') && !$m('/', '/kontakt') && $m('/suche?q=zelt', '/suche?q=Zelt') && !$m('/suche?q=zelt', '/suche?q=x') && $m('/über-uns', '/%C3%BCber-uns'), 'Pfad Sonderfälle');
$ok(Config::relativePath('/shop/kontakt', '/shop/') === '/kontakt' && Config::relativePath('/shopx', '/shop') === '/shopx' && Config::relativePath('/shop', '/shop') === '/', 'Unterordner');
$on = static fn (array $b, array $page): bool => Config::onPage(Config::sanitize($b), $page);
$art = ['types' => ['product'], 'path' => '/zelt-xl'];
$ok($on(['show_on' => ['product', 'category']], $art) && !$on(['show_on' => ['category']], $art), 'Mehrfach Auswahl');
$ok($on(['show_on' => [], 'show_paths' => '/zelt-xl'], $art) && !$on(['show_on' => [], 'show_paths' => '/zelt'], $art), 'bestimmte Seite');
$ok(!$on(['show_on' => ['all'], 'hide_paths' => '/zelt-*'], $art) && !$on(['show_on' => ['product'], 'hide_on' => ['product']], $art), 'Ausschluss gewinnt');
$form = AdminForm::render([['text' => '</textarea><script>x</script>', 'name' => '"><script>']], '/x?a=1&b=2', '<input type="hidden" name="t">', static fn (string $id): string => 'ID ' . $id);
$ok(!str_contains($form, '<script>'), 'Formular maskiert');
$ok(substr_count($form, 'name="save"') === 2, 'Speichern Knopf');
$ok(str_contains($form, 'name="sel[]"') && str_contains($form, 'name="dup"') && str_contains($form, 'name="del"') && str_contains($form, 'data-mgdib-search') && !str_contains($form, '[delete]'), 'Übersicht');
$ok(str_ends_with($form, '<input type="hidden" name="mgdib_end" value="1"></form>'), 'Wächter am Ende');
$ok(str_contains(AdminForm::render([['id' => '7', 'text' => 'a']], '', '', static fn (string $id): string => '', '', null, '7'), 'data-mgdib-id="7" open'), 'Banner bleibt offen');

// Zeitraum von / bis
$tz = new DateTimeZone('Europe/Berlin');
$ok(Config::date('2026-12-05T10:30') === '2026-12-05T10:30' && Config::date('2026-12-05 10:30:00') === '2026-12-05T10:30', 'Datum Formular');
$ok(Config::date('05.12.2026 10:30 Uhr') === '2026-12-05T10:30' && Config::date('5.12.2026') === '2026-12-05T00:00' && Config::date('2026-12-31', true) === '2026-12-31T23:59', 'Datum deutsch / nur Tag');
$ok(Config::date('2026-12-05T09:00:00.000+00:00') === '2026-12-05T09:00+00:00', 'Datum Shopware');
foreach (['morgen', '31.02.2026', '2026-13-01', '2026-12-05T25:00', '1999-01-01', '"><b>', ['x'], '2026-12-05T10:00+99:99', '2026-12-05T10:00:00-88:00'] as $bad) {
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
$ok(count(Placement::collect([$z('', '2026-12-01T00:00'), $z('2026-12-01T00:00', '')], [], $now, $tz)) === 1, 'Platzierung mit Zeitraum');
$ok(substr_count(Placement::collect([$z('', ''), $z('', '2026-12-20T00:00')], [], $now, $tz)['above_footer'], 'class="mgdib ') === 2, 'mehrere Banner');
$form = AdminForm::render([$z('2020-01-01T00:00', '2020-02-01T00:00'), $z('2090-01-01T00:00', '')], '', '', static fn (string $id): string => '', '', $tz);
$ok(str_contains($form, 'Abgelaufen') && str_contains($form, 'Geplant') && str_contains($form, 'value="2090-01-01T00:00"') && str_contains($form, 'Europe/Berlin'), 'Formular Zeitraum');
$ok(substr_count($form, 'class="mgdib mgdib--') === 4, 'Vorschau auch ausserhalb vom Zeitraum');


// Inline-Positionen bleiben auf der Artikel- oder Warenkorbseite.
$productNotice = ['active' => true, 'text' => '<i>Lieferhinweis</i>', 'position' => 'product_before_buy'];
$cartNotice = ['active' => true, 'text' => 'Versandhinweis', 'position' => 'cart_before_items'];
$positions = [$productNotice, $cartNotice];
$article = Placement::collect($positions, ['types' => ['product']]);
$ok(array_keys($article) === ['product_before_buy'] && str_contains($article['product_before_buy'], '&lt;i&gt;'), 'Hinweis am Artikel wird positioniert und maskiert');
$ok(array_keys(Placement::collect($positions, ['types' => ['cart', 'checkout']])) === ['cart_before_items'], 'Hinweis auf der Warenkorbseite');
$ok(Placement::collect($positions, ['types' => ['checkout']]) === [], 'Keine Hinweisbox im Bestellabschluss');

echo $fails === 0 ? "OK $count Tests\n" : "$fails von $count fehlgeschlagen\n";
exit($fails === 0 ? 0 : 1);
