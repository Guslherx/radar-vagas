<?php

declare(strict_types=1);

/**
 * Recebe o clique no botão "Coletar agora", executa uma coleta e volta para o painel.
 *
 * Padrão POST → Redirect → GET: depois de processar, redireciona para o painel.
 * Assim, apertar F5 não dispara outra coleta sem querer.
 */

['repositorio' => $repositorio, 'radar' => $radar] = require __DIR__ . '/../bootstrap.php';

session_start();

// Intervalo mínimo entre coletas, para não sobrecarregar os sites monitorados
const INTERVALO_MINIMO_SEGUNDOS = 300; // 5 minutos

// Só aceita POST vindo do formulário do painel (confere o token CSRF)
$tokenValido = hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['csrf'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$tokenValido) {
    http_response_code(400);
    exit('Requisição inválida.');
}

$ultima = $repositorio->ultimaColeta();
$segundosDesdeUltima = $ultima ? time() - strtotime($ultima['executada_em']) : PHP_INT_MAX;

if ($segundosDesdeUltima < INTERVALO_MINIMO_SEGUNDOS) {
    $faltam = (int) ceil((INTERVALO_MINIMO_SEGUNDOS - $segundosDesdeUltima) / 60);
    $_SESSION['aviso'] = [
        'tipo' => 'info',
        'texto' => "A última coleta foi há pouco tempo. Para não sobrecarregar os sites, tente de novo em {$faltam} min.",
    ];
} else {
    set_time_limit(120); // várias fontes com pausa entre elas podem demorar
    $resultado = $radar->executar();

    $texto = sprintf(
        'Coleta concluída: %d %s, %d %s.',
        $resultado['encontradas'],
        $resultado['encontradas'] === 1 ? 'vaga encontrada' : 'vagas encontradas',
        count($resultado['novas']),
        count($resultado['novas']) === 1 ? 'nova' : 'novas',
    );

    if ($resultado['avisados'] !== []) {
        $texto .= ' Aviso enviado: ' . implode(', ', $resultado['avisados']) . '.';
    }

    if ($resultado['erros'] !== []) {
        $texto .= ' ' . count($resultado['erros']) . ' site(s) com erro: ' . implode(', ', array_keys($resultado['erros'])) . '.';
    }

    $_SESSION['aviso'] = ['tipo' => $resultado['erros'] === [] ? 'sucesso' : 'erro', 'texto' => $texto];
}

header('Location: ./');
exit;
