<?php

declare(strict_types=1);

namespace RadarVagas\Notificacoes;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use RadarVagas\Vaga;
use RuntimeException;

/**
 * Envia as vagas novas para uma conversa no Telegram, usando a Bot API oficial.
 * Documentação: https://core.telegram.org/bots/api#sendmessage
 *
 * A mensagem fica assim:
 *
 *   📡 Radar de Vagas: 2 vagas novas
 *
 *   • Estágio em Desenvolvimento de Software   ← link clicável
 *     4MTI · Belo Horizonte - MG
 *   • ...
 */
final class Telegram implements Notificador
{
    /** Vagas por mensagem. O Telegram aceita até 4096 caracteres por mensagem. */
    private const VAGAS_POR_MENSAGEM = 10;

    private Client $http;

    public function __construct(
        private string $token,
        private string $chatId,
        ?Client $http = null, // permite passar um cliente falso nos testes
    ) {
        $this->http = $http ?? new Client(['timeout' => 15]);
    }

    public function nome(): string
    {
        return 'telegram';
    }

    public function notificar(array $vagas): void
    {
        foreach ($this->montarMensagens($vagas) as $indice => $mensagem) {
            if ($indice > 0) {
                sleep(1); // o Telegram limita o ritmo de envio para a mesma conversa
            }

            $this->enviar($mensagem);
        }
    }

    /** Envia um texto qualquer (usado também pelo comando de teste). */
    public function enviar(string $textoHtml): void
    {
        try {
            $this->http->post("https://api.telegram.org/bot{$this->token}/sendMessage", [
                'json' => [
                    'chat_id' => $this->chatId,
                    'text' => $textoHtml,
                    'parse_mode' => 'HTML',            // permite <b> e <a href>
                    'disable_web_page_preview' => true, // sem "prévia" gigante dos links
                ],
            ]);
        } catch (RequestException $erro) {
            // O Telegram explica o motivo no campo "description" (ex.: "chat not found")
            $resposta = $erro->getResponse();
            $motivo = $resposta
                ? (json_decode((string) $resposta->getBody(), true)['description'] ?? 'sem detalhes')
                : 'sem resposta do servidor';

            throw new RuntimeException("O Telegram recusou o envio: {$motivo}", previous: null);
        } catch (GuzzleException $erro) {
            // SEGURANÇA: a mensagem original do Guzzle contém a URL, e o token
            // do bot está DENTRO da URL. Nunca deixamos o token aparecer em logs.
            throw new RuntimeException(
                'Falha ao falar com o Telegram: ' . str_replace($this->token, '***', $erro->getMessage()),
            );
        }
    }

    /**
     * Divide as vagas em blocos e monta o texto de cada mensagem.
     * É público para poder ser testado sem enviar nada de verdade.
     *
     * @param Vaga[] $vagas
     * @return string[]
     */
    public function montarMensagens(array $vagas): array
    {
        $mensagens = [];
        $total = count($vagas);

        foreach (array_chunk($vagas, self::VAGAS_POR_MENSAGEM) as $indice => $bloco) {
            $linhas = [];

            if ($indice === 0) {
                $linhas[] = sprintf(
                    '📡 <b>Radar de Vagas</b>: %d %s',
                    $total,
                    $total === 1 ? 'vaga nova' : 'vagas novas',
                );
                $linhas[] = '';
            }

            foreach ($bloco as $vaga) {
                // Escapamos o texto: um "<" num título quebraria o HTML da mensagem
                $linhas[] = sprintf('• <a href="%s">%s</a>', $this->e($vaga->link), $this->e($vaga->titulo));
                $linhas[] = sprintf('   %s · %s', $this->e($vaga->empresa), $this->e($vaga->local));
            }

            $mensagens[] = implode("\n", $linhas);
        }

        return $mensagens;
    }

    private function e(string $texto): string
    {
        return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
    }
}
