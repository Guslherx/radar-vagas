<?php

declare(strict_types=1);

namespace RadarVagas\Fontes;

use RadarVagas\Vaga;
use RuntimeException;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Fonte genérica para empresas que usam o Quickin (jobs.quickin.io/<conta>).
 * Ex.: new Quickin('4MTI', '4mti')
 *
 * A página é feita com Nuxt, que guarda os dados num bloco JSON "achatado":
 *
 *   <script id="__NUXT_DATA__" type="application/json">
 *     [ ..., {"title": 1661, "city": 122}, ..., "Belo Horizonte", ..., "Estágio" ]
 *   </script>
 *
 * Repare: os valores do objeto são NÚMEROS. Cada número é a posição, dentro
 * do próprio array, onde está o valor de verdade. O Nuxt faz isso para não
 * repetir textos iguais (ex.: "Belo Horizonte" aparece uma vez só e várias
 * vagas apontam para ele). Então, para ler um campo, fazemos:
 *
 *   $valor = $dados[ $objeto['title'] ];
 */
final class Quickin implements Fonte
{
    public function __construct(
        private string $empresa,
        private string $conta,
    ) {
    }

    public function nome(): string
    {
        return 'quickin-' . $this->conta;
    }

    public function url(): string
    {
        return "https://jobs.quickin.io/{$this->conta}/jobs";
    }

    public function extrair(string $conteudo): array
    {
        $bloco = (new Crawler($conteudo))->filter('script#__NUXT_DATA__');

        if ($bloco->count() === 0) {
            throw new RuntimeException('Bloco __NUXT_DATA__ não encontrado. A página do Quickin mudou?');
        }

        $dados = json_decode($bloco->text(), true, flags: JSON_THROW_ON_ERROR);
        $vagas = [];

        foreach ($dados as $item) {
            // Uma vaga é um objeto que tem título e link de candidatura
            if (!is_array($item) || !isset($item['title'], $item['career_url'])) {
                continue;
            }

            // Função curta para "seguir o número" até o valor real
            $ler = fn (string $campo): mixed => isset($item[$campo]) ? ($dados[$item[$campo]] ?? null) : null;

            // Ignora vagas que não estão publicadas (rascunho, encerrada...)
            if (isset($item['status']) && $ler('status') !== 'published') {
                continue;
            }

            $criadaEm = $ler('created_at');

            $vagas[] = new Vaga(
                fonte: $this->nome(),
                titulo: trim((string) $ler('title')),
                empresa: $this->empresa,
                local: $this->local($ler('city'), $ler('region'), $ler('workplace_type')),
                link: (string) $ler('career_url'),
                publicadaEm: is_string($criadaEm) ? substr($criadaEm, 0, 10) : null,
            );
        }

        return $vagas;
    }

    private function local(mixed $cidade, mixed $estado, mixed $modelo): string
    {
        $lugar = trim((is_string($cidade) ? $cidade : '') . ' - ' . (is_string($estado) ? $estado : ''), ' -');

        return match ($modelo) {
            'remote' => 'Remoto',
            'hybrid' => $lugar !== '' ? "{$lugar} (híbrido)" : 'Híbrido',
            default => $lugar !== '' ? $lugar : 'Não informado',
        };
    }
}
