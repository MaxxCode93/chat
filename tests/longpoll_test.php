<?php
// +------------------------------------------------------------------------+
// | @package CyberOne
// | Invariantes del long-polling (Fase 4).
// |
// | El riesgo de esta fase no es que sea lento: es dejar al cliente esperando
// | para siempre, o que un valor de configuración absurdo tumbe el servidor.
// | Estas comprobaciones fijan los límites y la forma del ciclo.
// +------------------------------------------------------------------------+

$root = dirname(__DIR__);

$ok = 0;
$fail = 0;

function check(bool $c, string $label, string $detail = ''): void
{
    global $ok, $fail;
    if ($c) {
        echo "  OK   $label\n";
        $ok++;
    } else {
        echo "  FAIL $label" . ($detail !== '' ? "  ($detail)" : '') . "\n";
        $fail++;
    }
}

$gateway = (string) file_get_contents("$root/app/controllers/ChatGateway.php");
$config  = (string) file_get_contents("$root/app/config/config.php");
$js      = (string) file_get_contents("$root/assets/js/ajax.js");

// ---------------------------------------------------------------------------
echo "Configuración\n";

check(
    (bool) preg_match("/define\\('XC_LONGPOLL_MS',\\s*(\\d+)\\)/", $config, $m),
    'XC_LONGPOLL_MS está definida'
);
$ms = (int) ($m[1] ?? 0);
check($ms >= 0 && $ms <= 25000, 'XC_LONGPOLL_MS dentro de rango (0-25000)', "valor: $ms");
check($ms <= 20000, 'la espera por defecto queda por debajo del timeout típico de PHP (30 s)', "valor: $ms");

check(
    (bool) preg_match("/define\\('XC_LONGPOLL_STEP_MS',\\s*(\\d+)\\)/", $config, $m2),
    'XC_LONGPOLL_STEP_MS está definida'
);
$step = (int) ($m2[1] ?? 0);
check($step >= 100 && $step <= 2000, 'el intervalo de sondeo está en el rango útil (100-2000 ms)', "valor: $step");

// ---------------------------------------------------------------------------
echo "\nServidor\n";

check(
    (bool) preg_match("/min\\(\\\$longpollMs,\s*25000\\)/", $gateway),
    'el gateway recorta la espera pedida a 25 s aunque la configuración diga más'
);

check(
    str_contains($gateway, 'microtime(true) < $limite'),
    'la espera tiene un límite de tiempo real, no un número fijo de vueltas'
);

check(
    str_contains($gateway, 'session_write_close()'),
    'se suelta la sesión mientras se espera (si no, bloquea al mismo usuario)'
);

check(
    (bool) preg_match('/\$longpoll\s*&&\s*\$longpollMs\s*>\s*0\s*&&\s*\$svr\s*>\s*0\s*&&\s*\$ret\s*===\s*array\(\)/', $gateway),
    'sólo se espera si no hay nada que hacer ni responder (no retrasa el envío ni el login)'
);

check(
    // Se quitan comentarios antes de mirar: el propio archivo documenta que
    // NO se usa sleep(), y esa mención no debe contar como uso.
    !preg_match('/(?<!u)\bsleep\(/', preg_replace('#(//|\#).*$#m', '', $gateway)),
    'no se usa sleep() (ataría un proceso de PHP por usuario)'
);

check(
    (bool) preg_match('/usleep\(\$intervalo \* 1000\)/', $gateway),
    'la espera se hace con usleep en milisegundos'
);

// ---------------------------------------------------------------------------
echo "\nCliente\n";

check(
    (bool) preg_match('/lp:\s*\(data===\'\'\s*\?\s*1\s*:\s*0\)/', $js),
    'el cliente sólo pide long-polling cuando no tiene nada que enviar'
);

check(
    (bool) preg_match('/self\.time > self\.ping \+ 40/', $js),
    'el cliente tiene un tiempo máximo de espera y no se queda colgado'
);

check(
    substr_count($js, 'cmd.send()') >= 3,
    'hay varios caminos de recuperación que vuelven a enviar'
);

// El formato de la respuesta no cambia: el frontend no debe notar la fase.
check(
    str_contains($gateway, 'echo json_encode($ret);'),
    'la respuesta sigue siendo el mismo JSON de siempre'
);

// ---------------------------------------------------------------------------
// Comprobación de tiempo real: el gateway tiene que ESPERAR cuando se le pide
// y NO esperar cuando hay algo que ejecutar. Es la diferencia entre "el chat
// va fluido" y "el chat se queda colgado".
// ---------------------------------------------------------------------------
echo "\nComportamiento\n";

$php = PHP_BINARY;
$caso = __DIR__ . '/support/gateway_case.php';

/**
 * Ejecuta un caso en un proceso aparte y mide cuánto tarda.
 * Devuelve [segundos, si_se_ejecutó]. "si se ejecutó" se deduce de que el
 * hijo haya escrito su archivo de resultado: es la única señal fiable de que
 * el entorno permite lanzar procesos (PHP-WASM, por ejemplo, no).
 */
function xc_medir(string $php, string $caso, string $act, array $extra): array
{
    $out = sys_get_temp_dir() . '/xc_lp_' . md5($act . json_encode($extra)) . '.json';
    @unlink($out);

    $t0 = microtime(true);
    shell_exec(sprintf(
        'XC_CASE_OUT=%s %s %s --case %s %s 2>/dev/null',
        escapeshellarg($out),
        escapeshellarg($php),
        escapeshellarg($caso),
        escapeshellarg($act),
        escapeshellarg(json_encode($extra))
    ));
    $t = microtime(true) - $t0;

    return [$t, is_file($out)];
}

// Acción que no existe: no hay nada que ejecutar ni que responder, que es
// exactamente el caso en el que el cliente pide long-polling.
[$conEspera, $corrio] = xc_medir($php, $caso, '__nada__', ['__sesion' => 1, '__lp_ms' => 1500]);

if (!$corrio) {
    echo "  OMIT no se pueden lanzar procesos PHP: se omite la medición de tiempos\n";
} else {
    [$sinEspera] = xc_medir($php, $caso, '__nada__', ['__sesion' => 1, '__lp_ms' => 0]);
    [$conAccion] = xc_medir($php, $caso, 'start', ['__sesion' => 1, '__lp_ms' => 1500]);

    check($conEspera >= 1.4, 'con lp pide espera y el servidor espera', sprintf('%.2f s', $conEspera));
    check($sinEspera < 1.2, 'con lp_ms=0 responde en el acto (salida de emergencia)', sprintf('%.2f s', $sinEspera));

    // Con una acción real que ejecutar no debe esperar nunca: si esperara,
    // cada mensaje enviado tardaría en salir.
    check($conAccion < 1.2, 'si hay algo que ejecutar no se espera', sprintf('%.2f s', $conAccion));
}

echo "\n" . str_repeat('=', 72) . "\n";
echo sprintf("RESULTADO: %d OK / %d FAIL\n", $ok, $fail);

exit($fail > 0 ? 1 : 0);
