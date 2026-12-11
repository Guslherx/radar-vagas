<?php

declare(strict_types=1);

namespace RadarVagas\Fontes;

use RadarVagas\Vaga;

/**
 * Contrato que toda fonte de vagas precisa seguir.
 *
 * Cada site entrega as vagas de um jeito: HTML puro, JSON escondido dentro
 * do HTML ou uma API em JSON. Por isso a fonte recebe o conteúdo bruto e
 * decide sozinha como ler. O resto do sistema (baixar, salvar, avisar)
 * não precisa saber nada disso.
 */
interface Fonte
{
    /** Nome curto e único da fonte, ex.: "gupy-teknisa". */
    public function nome(): string;

    /** Endereço que deve ser baixado (página ou API). */
    public function url(): string;

    /**
     * Recebe o conteúdo baixado (HTML ou JSON) e devolve as vagas encontradas.
     *
     * @return Vaga[]
     */
    public function extrair(string $conteudo): array;
}
