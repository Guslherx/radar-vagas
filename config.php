<?php

declare(strict_types=1);

/**
 * Configurações do Radar de Vagas.
 * Para adicionar um site novo: crie uma classe em src/Fontes/ e coloque aqui.
 */

use RadarVagas\Fontes\FakeJobs;

return [
    // Banco de dados. Para usar MySQL no lugar do SQLite, troque por algo como:
    // 'mysql:host=localhost;dbname=radar_vagas;charset=utf8mb4'
    'banco' => [
        'dsn' => 'sqlite:' . __DIR__ . '/database/radar.sqlite',
        'usuario' => null,
        'senha' => null,
    ],

    // Sites monitorados
    'fontes' => [
        new FakeJobs(),
    ],

    // Segundos de pausa entre um site e outro
    'pausa_entre_fontes' => 2,
];
