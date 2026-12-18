<?php

declare(strict_types=1);

umask(0077);

$rutas = [
    '/run/meetfit/app/key' => ['/^base64:[A-Za-z0-9+\/]{43}=$/D', 0640],
    '/run/meetfit/mysql/password' => ['/^[a-f0-9]{64}$/D', 0640],
    '/run/meetfit/root/password' => ['/^[a-f0-9]{64}$/D', 0600],
];

$bloqueo = fopen('/run/meetfit/app/.lock', 'c');
if ($bloqueo === false || ! flock($bloqueo, LOCK_EX)) {
    fwrite(STDERR, "No se pudo bloquear la inicialización de credenciales.\n");
    exit(1);
}

try {
    $mysqlInicializado = is_dir('/data/mysql');

    foreach ($rutas as $ruta => [$patron, $modo]) {
        if (file_exists($ruta)) {
            if (! preg_match($patron, (string) file_get_contents($ruta))) {
                throw new RuntimeException('Una credencial persistente no es válida. Restaura sus volúmenes.');
            }
        } elseif ($mysqlInicializado) {
            throw new RuntimeException('Faltan credenciales de una base existente. Restaura sus volúmenes.');
        }
    }

    foreach ($rutas as $ruta => [, $modo]) {
        if (file_exists($ruta)) {
            continue;
        }

        $bytes = random_bytes(32);
        $valor = $ruta === '/run/meetfit/app/key' ? 'base64:'.base64_encode($bytes) : bin2hex($bytes);
        $temporal = $ruta.'.tmp';

        if (file_put_contents($temporal, $valor) !== strlen($valor)
            || ($modo === 0640 && ! chgrp($temporal, 33))
            || ! chmod($temporal, $modo)
            || ! rename($temporal, $ruta)) {
            throw new RuntimeException('No se pudo guardar una credencial local.');
        }
    }

    fwrite(STDOUT, "Credenciales locales disponibles.\n");
} catch (RuntimeException $error) {
    fwrite(STDERR, $error->getMessage().PHP_EOL);
    exit(1);
} finally {
    fclose($bloqueo);
}
