<?php

declare(strict_types=1);

namespace RadarVagas;

/**
 * Representa uma vaga encontrada em alguma fonte.
 *
 * "readonly" significa que, depois de criada, a vaga não pode ser alterada.
 * Isso evita bugs: o que foi coletado é o que fica.
 */
final readonly class Vaga
{
    public function __construct(
        public string $fonte,
        public string $titulo,
        public string $empresa,
        public string $local,
        public string $link,
        public ?string $publicadaEm = null, // data no formato AAAA-MM-DD, se a fonte informar
    ) {
    }

    /**
     * Um "RG" único da vaga, usado para saber se ela já foi vista antes.
     * Usamos a fonte + o link, porque o link de uma vaga não muda.
     */
    public function identificador(): string
    {
        return sha1($this->fonte . '|' . $this->link);
    }
}
