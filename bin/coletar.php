<?php

declare(strict_types=1);

/**
 * Executa uma rodada do Radar pelo terminal e mostra as vagas novas.
 *
 * Uso:  php bin/coletar.php
 */

['radar' => $radar, 'repositorio' => $repositorio] = require __DIR__ . '/../bootstrap.php';

$inicio = microtime(true);
echo '[' . date('Y-m-d H:i:s') . "] Radar de Vagas iniciado\n";

$resultado = $radar->executar();

echo '  Fontes consultadas: ' . count($radar->fontes()) . "\n";
echo '  Vagas encontradas:  ' . $resultado['encontradas'] . "\n";
echo '  Vagas novas:        ' . count($resultado['novas']) . "\n";
echo '  Total no banco:     ' . $repositorio->total() . "\n";

foreach ($resultado['erros'] as $origem => $mensagem) {
    echo "  [ERRO] {$origem}: {$mensagem}\n";
}

// Situação dos avisos
if ($radar->notificadores() === []) {
    echo "  Avisos:             desligados (configure o .env para ativar o Telegram)\n";
} elseif ($resultado['cargaInicial']) {
    echo "  Avisos:             primeira coleta, salva sem avisar\n";
} elseif ($resultado['avisados'] !== []) {
    echo '  Avisos enviados:    ' . implode(', ', $resultado['avisados']) . "\n";
}

// Mostra até 10 vagas novas (mais adiante, aqui entra o aviso no Telegram)
foreach (array_slice($resultado['novas'], 0, 10) as $vaga) {
    echo "    + {$vaga->titulo} | {$vaga->empresa} | {$vaga->local}\n";
}

if (count($resultado['novas']) > 10) {
    echo '    ... e mais ' . (count($resultado['novas']) - 10) . " vagas\n";
}

printf("Concluído em %.1f s\n", microtime(true) - $inicio);

// Código de saída diferente de zero avisa o cron que algo deu errado
exit($resultado['erros'] === [] ? 0 : 1);
