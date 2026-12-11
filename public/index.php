<?php

declare(strict_types=1);

/**
 * Painel do Radar de Vagas: lista as vagas com busca, filtros e paginação.
 *
 * Rodar localmente:  php -S localhost:8000 -t public
 */

['repositorio' => $repositorio] = require __DIR__ . '/../bootstrap.php';

session_start();

// Token CSRF: garante que o botão "Coletar agora" só funciona a partir desta página
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

// Mensagem deixada pela última ação (ex.: "Coleta concluída"), mostrada uma vez só
$aviso = $_SESSION['aviso'] ?? null;
unset($_SESSION['aviso']);

// ---- Filtros vindos da URL (?q=php&fonte=fake-jobs&novas=1&pagina=2) ----
$termo = trim((string) ($_GET['q'] ?? ''));
$fonte = trim((string) ($_GET['fonte'] ?? ''));
$soNovas = isset($_GET['novas']);
$pagina = max(1, (int) ($_GET['pagina'] ?? 1));
$porPagina = 20;

$resultado = $repositorio->buscar($termo, $fonte !== '' ? $fonte : null, $soNovas, $pagina, $porPagina);
$totalPaginas = max(1, (int) ceil($resultado['total'] / $porPagina));
$filtrando = $termo !== '' || $fonte !== '' || $soNovas;

$ultimaColeta = $repositorio->ultimaColeta();
$fontes = $repositorio->fontes();

// ---- Funções de apoio para o HTML ----

/**
 * Escapa texto antes de colocar no HTML. ESSENCIAL: os dados vêm de sites
 * de terceiros, e sem isso um título com <script> rodaria no navegador (XSS).
 */
function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

function dataBr(?string $data, bool $comHora = false): string
{
    if ($data === null || $data === '') {
        return '—';
    }

    return date($comHora ? 'd/m/Y \à\s H:i' : 'd/m/Y', strtotime($data));
}

/** Monta o link de outra página mantendo os filtros atuais. */
function linkPagina(int $numero): string
{
    return '?' . http_build_query(array_merge($_GET, ['pagina' => $numero]));
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Radar de Vagas</title>
    <link rel="stylesheet" href="estilo.css">
</head>
<body>

<header class="topo">
    <div class="container topo-conteudo">
        <div class="marca">
            <svg class="marca-icone" viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="12" cy="12" r="9" />
                <circle cx="12" cy="12" r="5" />
                <path d="M12 12 L19 6" />
                <circle class="ponto" cx="12" cy="12" r="1.6" />
            </svg>
            <div>
                <h1>Radar de Vagas</h1>
                <p class="subtitulo">
                    <?php if ($ultimaColeta): ?>
                        Última coleta em <?= e(dataBr($ultimaColeta['executada_em'], true)) ?>
                    <?php else: ?>
                        Nenhuma coleta feita ainda
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <form method="post" action="coletar.php">
            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
            <button type="submit" class="botao botao-principal">Coletar agora</button>
        </form>
    </div>
</header>

<main class="container">

    <?php if ($aviso): ?>
        <div class="aviso aviso-<?= e($aviso['tipo']) ?>" role="status"><?= e($aviso['texto']) ?></div>
    <?php endif; ?>

    <!-- Resumo -->
    <section class="resumo" aria-label="Resumo">
        <div class="cartao-numero">
            <span class="numero"><?= $repositorio->total() ?></span>
            <span class="rotulo">vagas no total</span>
        </div>
        <div class="cartao-numero">
            <span class="numero destaque"><?= $repositorio->contarNovas() ?></span>
            <span class="rotulo">novas nas últimas 24h</span>
        </div>
        <div class="cartao-numero">
            <span class="numero"><?= count($fontes) ?></span>
            <span class="rotulo"><?= count($fontes) === 1 ? 'site monitorado' : 'sites monitorados' ?></span>
        </div>
    </section>

    <!-- Filtros -->
    <form class="filtros" method="get">
        <label class="campo campo-busca">
            <span class="leitor-de-tela">Buscar</span>
            <input type="search" name="q" value="<?= e($termo) ?>" placeholder="Buscar por cargo, empresa ou cidade">
        </label>

        <label class="campo">
            <span class="leitor-de-tela">Site</span>
            <select name="fonte">
                <option value="">Todos os sites</option>
                <?php foreach ($fontes as $nomeFonte): ?>
                    <option value="<?= e($nomeFonte) ?>" <?= $nomeFonte === $fonte ? 'selected' : '' ?>><?= e($nomeFonte) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label class="campo-check">
            <input type="checkbox" name="novas" value="1" <?= $soNovas ? 'checked' : '' ?>>
            Só novas
        </label>

        <button type="submit" class="botao">Filtrar</button>
        <?php if ($filtrando): ?>
            <a class="botao botao-texto" href="./">Limpar</a>
        <?php endif; ?>
    </form>

    <!-- Lista de vagas -->
    <p class="contagem">
        <?= $resultado['total'] ?> <?= $resultado['total'] === 1 ? 'vaga encontrada' : 'vagas encontradas' ?>
        <?php if ($totalPaginas > 1): ?>
            · página <?= $pagina ?> de <?= $totalPaginas ?>
        <?php endif; ?>
    </p>

    <?php if ($resultado['vagas'] === []): ?>
        <div class="vazio">
            <?php if ($filtrando): ?>
                <p>Nenhuma vaga com esses filtros.</p>
                <a class="botao" href="./">Ver todas as vagas</a>
            <?php else: ?>
                <p>Nenhuma vaga ainda. Clique em <strong>Coletar agora</strong> para buscar.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <ul class="vagas">
            <?php foreach ($resultado['vagas'] as $vaga): ?>
                <li class="vaga">
                    <div class="vaga-principal">
                        <h2 class="vaga-titulo">
                            <a href="<?= e($vaga['link']) ?>" target="_blank" rel="noopener noreferrer"><?= e($vaga['titulo']) ?></a>
                            <?php if ($vaga['nova']): ?>
                                <span class="selo">Nova</span>
                            <?php endif; ?>
                        </h2>
                        <p class="vaga-detalhes"><span><?= e($vaga['empresa']) ?></span><span><?= e($vaga['local']) ?></span></p>
                    </div>
                    <div class="vaga-lateral">
                        <span class="vaga-data" title="Data de publicação">
                            <?= $vaga['publicada_em'] ? 'Publicada em ' . e(dataBr($vaga['publicada_em'])) : 'Data não informada' ?>
                        </span>
                        <span class="vaga-fonte"><?= e($vaga['fonte']) ?></span>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>

        <?php if ($totalPaginas > 1): ?>
            <nav class="paginacao" aria-label="Paginação">
                <?php if ($pagina > 1): ?>
                    <a class="botao" href="<?= e(linkPagina($pagina - 1)) ?>">← Anterior</a>
                <?php else: ?>
                    <span class="botao desativado">← Anterior</span>
                <?php endif; ?>

                <span class="paginacao-info"><?= $pagina ?> / <?= $totalPaginas ?></span>

                <?php if ($pagina < $totalPaginas): ?>
                    <a class="botao" href="<?= e(linkPagina($pagina + 1)) ?>">Próxima →</a>
                <?php else: ?>
                    <span class="botao desativado">Próxima →</span>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</main>

<footer class="rodape container">
    Radar de Vagas · feito por <a href="https://github.com/Guslherx" target="_blank" rel="noopener">Guilherme Vieira</a>
</footer>

</body>
</html>
