<?php
/** config/optionen.json: Katalog gültig, Standardwerte = Plugin-Standard, Export/Import-Rundreise, kein Geheimnis, Manipulation, Rollback. */
declare(strict_types=1);

define('ABSPATH', __DIR__);
$root = dirname(__DIR__) . '/mgd-infobanner/';
require $root . 'src/Core/Config.php';
// Banners.php braucht nur get_option/update_option, wir testen hier clean()
require $root . 'src/Banners.php';
spl_autoload_register(static function (string $c) use ($root): void {
    $p = 'Mgd\\Infobanner\\Kit\\';
    if (str_starts_with($c, $p)) {
        $f = $root . 'src/Kit/' . str_replace('\\', '/', substr($c, strlen($p))) . '.php';
        if (is_file($f)) {
            require $f;
        }
    }
});
function check(bool $ok, string $name): void
{
    if (!$ok) {
        fwrite(STDERR, 'FAIL ' . $name . "\n");
        exit(1);
    }
}

use Mgd\Infobanner\Banners;
use Mgd\Infobanner\Kit\Config\{ConfigFile, ConfigService, ConfigStore, OptionCatalog};

$cat = OptionCatalog::fromJson((string) file_get_contents($root . 'config/optionen.json'));
check($cat !== null, 'Katalog gültig');
check($cat->product === 'mgd-infobanner-woocommerce', 'Produkt passt zu Setup::tools');
// Standardwerte im Katalog = Standardwerte vom Plugin (leere Option > clean)
$d = Banners::clean([]);
foreach ($cat->exportable() as $id) {
    $o = $cat->option($id);
    check(array_key_exists($id, $d), 'Option bekannt: ' . $id);
    check($d[$id] === $o['default'], 'Standard gleich: ' . $id);
}
check($cat->exportable() === ['sel_header', 'sel_footer'], 'nur Header/Footer Stelle exportierbar');
// kein Geheimnis-Name im Katalog
foreach ($cat->ids() as $id) {
    check(!\Mgd\Infobanner\Kit\Config\Blocklist::id($id), 'Sperrliste: ' . $id);
}

final class Mem implements ConfigStore
{
    public array $v = [];
    public array $s = [];
    public function values(): array { return $this->v; }
    public function save(array $values): bool { $this->v = $values; return true; }
    public function snapshots(): array { return $this->s; }
    public function saveSnapshots(array $snapshots): bool { $this->s = $snapshots; return true; }
}
$banner = array('id' => 'a1', 'name' => 'Test', 'text' => 'Hallo', 'active' => true);
$st = new Mem();
$st->v = Banners::clean(array('banners' => array($banner), 'sel_header' => '#masthead', 'sel_footer' => 'footer.site'));
$svc = new ConfigService($cat, $st, null, static fn (array $w): ?array => Banners::clean($w));
$r = $svc->export('wordpress', '1.3.6');
$json = ConfigFile::toJson($r['file']);
check(str_contains($json, '#masthead') && str_contains($json, 'footer.site'), 'Selektoren im Export');
check(!str_contains($json, 'Hallo') && !str_contains($json, 'banners'), 'Banner nicht im Export');
// kein Geheimnis in der Datei
check(preg_match('/license|token|secret|password|@/i', $json) === 0, 'kein Geheimnis in der Datei');
// anderes System: Import prüft + übernimmt
$st2 = new Mem();
$st2->v = Banners::clean(array('banners' => array(array_merge($banner, array('id' => 'b2', 'text' => 'Anderer Text')))));
$svc2 = new ConfigService($cat, $st2, null, static fn (array $w): ?array => Banners::clean($w));
$p = $svc2->previewFile($json, 'wordpress');
check($p['ok'], 'Datei-Vorschau ok');
$f = ConfigFile::parse($json)['file'];
$a = $svc2->apply($f['options'], $p['revision'], array_column($p['changes'], 'id'));
check($a['ok'], 'Import ok');
check($st2->v['sel_header'] === '#masthead' && $st2->v['sel_footer'] === 'footer.site', 'Werte übernommen');
check($st2->v['banners'][0]['id'] === 'b2' && $st2->v['banners'][0]['text'] === 'Anderer Text', 'eigene Banner unangetastet');
// kaputte / manipulierte Datei
$bad = str_replace('#masthead', '#x', $json);
check(!$svc2->previewFile($bad, 'wordpress')['ok'], 'veränderte Datei abgelehnt');
// Quatsch Selektor mit gültiger Prüfsumme > Bereinigung des Plugins lehnt ab bzw. macht leer
$evil = $f['options'];
$evil['sel_header'] = '<script>';
$pv = $svc2->preview($evil, $svc2->readCurrent()['revision']);
$ap = $pv['ok'] ? $svc2->apply($evil, $pv['revision'] ?? $svc2->readCurrent()['revision'], array_column($pv['changes'], 'id')) : array('ok' => false);
check(!($ap['ok'] ?? false) || $st2->v['sel_header'] === '', 'Quatsch Selektor wird nie übernommen');
// Rollback
check($svc2->rollback($a['snapshot'])['ok'] && $st2->v['sel_header'] === '', 'Rollback');
echo "ok\n";
