<?php

declare(strict_types=1);

namespace RadarVagas\Fontes;

use RadarVagas\Vaga;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Contrato que toda fonte de vagas precisa seguir.
 *
 * Cada site tem um HTML diferente, então cada fonte sabe extrair as vagas
 * do seu próprio site. O resto do sistema (baixar a página, salvar no banco,
 * avisar) não precisa saber nada sobre isso.
 */
interface Fonte
{
    /** Nome curto e único da fonte, ex.: "fake-jobs". */
    public function nome(): string;

    /** Endereço da página onde ficam as vagas. */
    public function url(): string;

    /**
     * Recebe a página já baixada e devolve as vagas encontradas.
     *
     * @return Vaga[]
     */
    public function extrair(Crawler $pagina): array;
}
