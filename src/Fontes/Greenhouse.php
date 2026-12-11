<?php

declare(strict_types=1);

namespace RadarVagas\Fontes;

use RadarVagas\Vaga;
use RuntimeException;

/**
 * Fonte genérica para empresas que usam o Greenhouse (ex.: Hotmart).
 *
 * Aqui não precisamos "raspar" HTML: o Greenhouse oferece uma API PÚBLICA e
 * oficial (Job Board API), feita justamente para outros sites exibirem as
 * vagas. Quando existe uma API, ela é sempre a melhor opção: os dados vêm
 * organizados e não quebram quando o visual do site muda.
 *
 * Documentação: https://developers.greenhouse.io/job-board.html
 */
final class Greenhouse implements Fonte
{
    /**
     * @param string $quadro identificador do quadro de vagas no Greenhouse,
     *                       o pedaço que aparece no link: job-boards.greenhouse.io/<quadro>
     */
    public function __construct(
        private string $empresa,
        private string $quadro,
    ) {
    }

    public function nome(): string
    {
        return 'greenhouse-' . $this->quadro;
    }

    public function url(): string
    {
        return "https://boards-api.greenhouse.io/v1/boards/{$this->quadro}/jobs";
    }

    public function extrair(string $conteudo): array
    {
        $dados = json_decode($conteudo, true, flags: JSON_THROW_ON_ERROR);

        if (!isset($dados['jobs']) || !is_array($dados['jobs'])) {
            throw new RuntimeException('Resposta da API do Greenhouse sem a lista "jobs".');
        }

        return array_map(
            fn (array $vaga): Vaga => new Vaga(
                fonte: $this->nome(),
                titulo: trim($vaga['title']),
                empresa: $this->empresa,
                local: $this->local($vaga['location']['name'] ?? ''),
                link: $vaga['absolute_url'],
                // "2025-08-07T10:21:16-04:00" → "2025-08-07"
                publicadaEm: isset($vaga['first_published']) ? substr($vaga['first_published'], 0, 10) : null,
            ),
            $dados['jobs'],
        );
    }

    /**
     * Deixa o local mais legível.
     * Ex.: "BRASIL, SÃO PAULO; BRASIL,BELO HORIZONTE" → "São Paulo / Belo Horizonte"
     */
    private function local(string $bruto): string
    {
        if ($bruto === '') {
            return 'Não informado';
        }

        $locais = array_map(function (string $parte): string {
            $pedacos = array_map('trim', explode(',', $parte));
            $cidade = end($pedacos); // a cidade é o último pedaço
            return mb_convert_case(mb_strtolower($cidade), MB_CASE_TITLE);
        }, explode(';', $bruto));

        return implode(' / ', array_unique($locais));
    }
}
