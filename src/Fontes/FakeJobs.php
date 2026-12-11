<?php

declare(strict_types=1);

namespace RadarVagas\Fontes;

use RadarVagas\Vaga;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Fonte de TREINO: um quadro de vagas fictício criado pelo Real Python
 * justamente para praticar web scraping, sem risco para nenhum site real.
 *
 * Cada vaga na página tem este formato (simplificado):
 *
 *   <div class="card-content">
 *     <h2 class="title">Senior Python Developer</h2>
 *     <h3 class="company">Payne, Roberts and Davis</h3>
 *     <p class="location">Stewartbury, AA</p>
 *     <time datetime="2021-04-08">...</time>
 *     <footer>
 *       <a>Learn</a>
 *       <a href="https://.../senior-python-developer-0.html">Apply</a>
 *     </footer>
 *   </div>
 */
final class FakeJobs implements Fonte
{
    public function nome(): string
    {
        return 'fake-jobs';
    }

    public function url(): string
    {
        return 'https://realpython.github.io/fake-jobs/';
    }

    public function extrair(string $conteudo): array
    {
        // Transforma o HTML num objeto que entende seletores CSS
        $pagina = new Crawler($conteudo, $this->url());

        // filter() usa seletores CSS, os mesmos do CSS do portfólio
        // each() percorre cada card e devolve um array com o resultado
        return $pagina->filter('div.card-content')->each(
            fn (Crawler $card): Vaga => new Vaga(
                fonte: $this->nome(),
                titulo: $this->texto($card, 'h2.title'),
                empresa: $this->texto($card, 'h3.company'),
                local: $this->texto($card, 'p.location'),
                // o link "Apply" é o último link do rodapé do card
                link: $card->filter('footer a')->last()->attr('href') ?? '',
                publicadaEm: $card->filter('time')->attr('datetime'),
            )
        );
    }

    /** Pega o texto de um elemento, sem espaços sobrando nas pontas. */
    private function texto(Crawler $card, string $seletor): string
    {
        $elemento = $card->filter($seletor);

        return $elemento->count() > 0 ? trim($elemento->text()) : '';
    }
}
