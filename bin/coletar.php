<?php

declare(strict_types=1);

/**
 * Executa uma rodada do Radar: coleta as fontes, salva e mostra as vagas novas.
 *
 * Uso:  php bin/coletar.php
 */

use RadarVagas\Coletor;
use RadarVagas\Repositorio;

require __DIR__ . '/../vendor/autoload.php';

$config = require __DIR__ . '/../config.php';

$inicio = microtime(true);
echo '[' . date('Y-m-d H:i:s') . "] Radar de Vagas iniciado\n";

// 1. Coletar
$coletor = new Coletor($config['pausa_entre_fontes']);
$resultado = $coletor->coletar($config['fontes']);

echo '  Fontes consultadas: ' . count($config['fontes']) . "\n";
echo '  Vagas encontradas:  ' . count($resultado['vagas']) . "\n";

foreach ($resultado['erros'] as $fonte => $mensagem) {
    echo "  [ERRO] {$fonte}: {$mensagem}\n";
}

// 2. Salvar e descobrir as novas
$banco = new PDO($config['banco']['dsn'], $config['banco']['usuario'], $config['banco']['senha']);
$repositorio = new Repositorio($banco);
$novas = $repositorio->salvarNovas($resultado['vagas']);

echo '  Vagas novas:        ' . count($novas) . "\n";
echo '  Total no banco:     ' . $repositorio->total() . "\n";

// 3. Mostrar as novas (mais adiante, aqui entra o aviso no Telegram)
foreach (array_slice($novas, 0, 10) as $vaga) {
    echo "    + {$vaga->titulo} | {$vaga->empresa} | {$vaga->local}\n";
}

if (count($novas) > 10) {
    echo '    ... e mais ' . (count($novas) - 10) . " vagas\n";
}

printf("Concluído em %.1f s\n", microtime(true) - $inicio);

// Código de saída diferente de zero avisa o cron que algo deu errado
exit($resultado['erros'] === [] ? 0 : 1);
