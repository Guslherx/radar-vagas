<?php

declare(strict_types=1);

namespace RadarVagas\Fontes;

use RadarVagas\Vaga;
use RuntimeException;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Fonte genérica para empresas que publicam vagas na Gupy (empresa.gupy.io).
 *
 * Serve para QUALQUER empresa da Gupy: basta informar o nome e o subdomínio
 * no config.php. Ex.: new Gupy('Teknisa', 'teknisa')
 *
 * Como a página é feita com Next.js, as vagas não estão em tags HTML comuns:
 * elas vêm num bloco JSON dentro do HTML, assim:
 *
 *   <script id="__NEXT_DATA__" type="application/json">
 *     {"props": {"pageProps": {"jobs": [ {"id": 123, "title": "...", ...} ]}}}
 *   </script>
 *
 * Então pegamos esse bloco com o DomCrawler e lemos o JSON.
 */
final class Gupy implements Fonte
{
    public function __construct(
        private string $empresa,
        private string $subdominio,
    ) {
    }

    public function nome(): string
    {
        return 'gupy-' . $this->subdominio;
    }

    public function url(): string
    {
        return "https://{$this->subdominio}.gupy.io/";
    }

    public function extrair(string $conteudo): array
    {
        $bloco = (new Crawler($conteudo))->filter('script#__NEXT_DATA__');

        if ($bloco->count() === 0) {
            // Se a Gupy mudar a página, o erro diz exatamente o que procurar
            throw new RuntimeException('Bloco __NEXT_DATA__ não encontrado. A página da Gupy mudou?');
        }

        $dados = json_decode($bloco->text(), true, flags: JSON_THROW_ON_ERROR);
        $vagas = $dados['props']['pageProps']['jobs'] ?? null;

        if (!is_array($vagas)) {
            throw new RuntimeException('Lista de vagas não encontrada em props.pageProps.jobs.');
        }

        return array_map(
            fn (array $vaga): Vaga => new Vaga(
                fonte: $this->nome(),
                titulo: trim($vaga['title']),
                empresa: $this->empresa,
                local: $this->local($vaga['workplace'] ?? []),
                link: "https://{$this->subdominio}.gupy.io/jobs/{$vaga['id']}",
                publicadaEm: null, // a listagem da Gupy não informa a data
            ),
            $vagas,
        );
    }

    /** Ex.: "Belo Horizonte - MG", "Remoto" ou "Belo Horizonte - MG (híbrido)" */
    private function local(array $trabalho): string
    {
        $endereco = $trabalho['address'] ?? [];
        $cidade = trim(($endereco['city'] ?? '') . ' - ' . ($endereco['stateShortName'] ?? ''), ' -');

        return match ($trabalho['workplaceType'] ?? '') {
            'remote' => 'Remoto',
            'hybrid' => $cidade !== '' ? "{$cidade} (híbrido)" : 'Híbrido',
            default => $cidade !== '' ? $cidade : 'Não informado',
        };
    }
}
