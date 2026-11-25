<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Este script deve ser executado via linha de comando.\n");
    exit(1);
}

define('APP_DISABLE_SESSION', true);
require dirname(__DIR__) . '/bootstrap/app.php';

$repository = new \App\Repositories\VisitaRepository();
$geo = new \App\Services\IpLocationService();

$repository->ensureSchema();

$batchSize = 100;
$total = 0;

while (true) {
    $ips = $repository->ipsMissingGeo($batchSize);
    if ($ips === []) {
        break;
    }

    $locations = $geo->resolveMany($ips);
    $persistidos = 0;

    foreach ($ips as $ip) {
        $location = $locations[$ip] ?? null;
        if (!is_array($location)) {
            continue;
        }

        $country = trim((string) ($location['country'] ?? ''));
        $countryCode = strtoupper(trim((string) ($location['country_code'] ?? '')));

        if ($country === '') {
            continue;
        }

        /*
         * Falhas temporarias (ex.: limite de requisicoes do provedor) retornam
         * "Nao identificado" e nao devem ser persistidas para permitir nova
         * tentativa em uma execucao futura.
         */
        if ($country === 'Não identificado' && $countryCode === '') {
            continue;
        }

        $repository->updateGeoForIp(
            $ip,
            $countryCode,
            $country,
            (string) ($location['city'] ?? '')
        );
        $persistidos++;
    }

    if ($persistidos === 0) {
        fwrite(STDERR, "Nenhum IP pode ser enriquecido neste lote. Encerrando para evitar loop.\n");
        break;
    }

    $total += $persistidos;
    echo sprintf("Geolocalizacao atualizada para %d IP(s) (acumulado: %d).\n", $persistidos, $total);

    sleep(4);
}

echo sprintf("Concluido. Total de IPs atualizados: %d.\n", $total);
