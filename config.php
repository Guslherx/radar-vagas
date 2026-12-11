<?php

declare(strict_types=1);

/**
 * Configurações do Radar de Vagas.
 *
 * Para monitorar outra empresa que usa Gupy, Greenhouse ou Quickin,
 * basta adicionar uma linha em 'fontes'. Sem escrever código novo.
 */

use RadarVagas\Fontes\Greenhouse;
use RadarVagas\Fontes\Gupy;
use RadarVagas\Fontes\Quickin;
use RadarVagas\Notificacoes\Telegram;

// Segredos vêm do arquivo .env (que não vai para o GitHub)
$tokenTelegram = $_ENV['TELEGRAM_BOT_TOKEN'] ?? '';
$chatTelegram = $_ENV['TELEGRAM_CHAT_ID'] ?? '';

return [
    // Banco de dados. Para usar MySQL no lugar do SQLite, troque por algo como:
    // 'mysql:host=localhost;dbname=radar_vagas;charset=utf8mb4'
    'banco' => [
        'dsn' => 'sqlite:' . __DIR__ . '/database/radar.sqlite',
        'usuario' => null,
        'senha' => null,
    ],

    // Sites monitorados (robots.txt de cada um conferido antes de adicionar)
    'fontes' => [
        new Gupy('Teknisa', 'teknisa'),                // teknisa.gupy.io
        new Quickin('4MTI', '4mti'),                   // jobs.quickin.io/4mti
        new Greenhouse('Hotmart', 'hotmartcareersbr'), // API pública do Greenhouse

        // Fonte de treino (site fictício). Descomente para testar sem acessar empresas reais:
        // new RadarVagas\Fontes\FakeJobs(),
    ],

    // Canais que recebem o aviso de vagas novas.
    // O Telegram só é ativado se o token e o chat estiverem preenchidos no .env
    'notificadores' => array_values(array_filter([
        $tokenTelegram !== '' && $chatTelegram !== '' ? new Telegram($tokenTelegram, $chatTelegram) : null,
    ])),

    // Segundos de pausa entre um site e outro
    'pausa_entre_fontes' => 2,
];
