<?php

declare(strict_types=1);

/**
 * Prepara tudo o que o sistema precisa (configuração, banco e serviços).
 * Usado pelo terminal (bin/coletar.php) e pelo painel (public/).
 */

use RadarVagas\Coletor;
use RadarVagas\Radar;
use RadarVagas\Repositorio;

require __DIR__ . '/vendor/autoload.php';

// Datas e horas no horário de Brasília
date_default_timezone_set('America/Sao_Paulo');

// Lê os segredos do arquivo .env para $_ENV. "safeLoad" não dá erro se o
// arquivo não existir: o Radar funciona normalmente, só que sem avisos.
Dotenv\Dotenv::createImmutable(__DIR__)->safeLoad();

$config = require __DIR__ . '/config.php';

$banco = new PDO(
    $config['banco']['dsn'],
    $config['banco']['usuario'],
    $config['banco']['senha'],
);

$repositorio = new Repositorio($banco);
$radar = new Radar(
    new Coletor($config['pausa_entre_fontes']),
    $repositorio,
    $config['fontes'],
    $config['notificadores'],
);

return [
    'config' => $config,
    'repositorio' => $repositorio,
    'radar' => $radar,
];
