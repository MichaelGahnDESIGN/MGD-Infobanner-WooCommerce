<?php

declare(strict_types=1);

// Autoloader fürs Plugin + Kit > src/
spl_autoload_register(static function (string $c): void {
    $p = 'Mgd\Infobanner\\';
    if (str_starts_with($c, $p)) {
        $f = __DIR__ . '/' . str_replace('\\', '/', substr($c, strlen($p))) . '.php';
        if (is_file($f)) {
            require $f;
        }
    }
});
