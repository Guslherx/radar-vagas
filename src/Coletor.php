<?php

declare(strict_types=1);

namespace RadarVagas;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use RadarVagas\Fontes\Fonte;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Baixa as páginas das fontes e pede para cada fonte extrair suas vagas.
 *
 * Boas práticas de scraping aplicadas aqui:
 *  - User-Agent identificado: o site sabe quem está acessando
 *  - Tempo limite: não fica travado se o site não responder
 *  - Pausa entre fontes: não sobrecarrega ninguém
 */
final class Coletor
{
    private Client $http;

    public function __construct(
        private int $pausaEntreFontes = 2, // segundos
    ) {
        $this->http = new Client([
            'timeout' => 20,
            'headers' => [
                'User-Agent' => 'RadarVagas/1.0 (projeto de estudo; github.com/Guslherx)',
            ],
        ]);
    }

    /**
     * Coleta todas as fontes. Se uma falhar, as outras continuam.
     *
     * @param Fonte[] $fontes
     * @return array{vagas: Vaga[], erros: array<string, string>}
     */
    public function coletar(array $fontes): array
    {
        $vagas = [];
        $erros = [];

        foreach ($fontes as $indice => $fonte) {
            if ($indice > 0) {
                sleep($this->pausaEntreFontes);
            }

            try {
                $html = $this->http->get($fonte->url())->getBody()->getContents();
                $pagina = new Crawler($html, $fonte->url());
                $encontradas = $fonte->extrair($pagina);

                // array_push com "..." adiciona todas as vagas de uma vez
                array_push($vagas, ...$encontradas);
            } catch (GuzzleException $erro) {
                // Erro de rede (site fora do ar, timeout, 404...)
                $erros[$fonte->nome()] = 'Falha ao acessar: ' . $erro->getMessage();
            } catch (\Throwable $erro) {
                // Qualquer outro erro (ex.: o HTML do site mudou)
                $erros[$fonte->nome()] = 'Falha ao extrair: ' . $erro->getMessage();
            }
        }

        return ['vagas' => $vagas, 'erros' => $erros];
    }
}
