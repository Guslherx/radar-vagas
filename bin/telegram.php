<?php

declare(strict_types=1);

/**
 * Ajuda a configurar o Telegram.
 *
 *   php bin/telegram.php descobrir   mostra o ID da conversa (TELEGRAM_CHAT_ID)
 *   php bin/telegram.php testar      envia uma mensagem de teste
 */

use GuzzleHttp\Client;
use RadarVagas\Notificacoes\Telegram;

require __DIR__ . '/../vendor/autoload.php';

Dotenv\Dotenv::createImmutable(dirname(__DIR__))->safeLoad();

$token = $_ENV['TELEGRAM_BOT_TOKEN'] ?? '';
$chatId = $_ENV['TELEGRAM_CHAT_ID'] ?? '';
$comando = $argv[1] ?? '';

if ($token === '') {
    fwrite(STDERR, "Preencha TELEGRAM_BOT_TOKEN no arquivo .env primeiro (veja o .env.example).\n");
    exit(1);
}

switch ($comando) {
    case 'descobrir':
        // getUpdates mostra as últimas mensagens que o bot recebeu
        try {
            $resposta = (new Client(['timeout' => 15]))
                ->get("https://api.telegram.org/bot{$token}/getUpdates")
                ->getBody()->getContents();
        } catch (Throwable) {
            fwrite(STDERR, "Não consegui falar com o Telegram. Confira se o token no .env está certo.\n");
            exit(1);
        }

        $conversas = [];
        foreach (json_decode($resposta, true)['result'] ?? [] as $atualizacao) {
            $chat = $atualizacao['message']['chat'] ?? null;
            if ($chat) {
                $conversas[$chat['id']] = $chat['first_name'] ?? $chat['title'] ?? 'sem nome';
            }
        }

        if ($conversas === []) {
            echo "Nenhuma mensagem encontrada. Abra o seu bot no Telegram, mande um \"oi\" e rode de novo.\n";
            exit(1);
        }

        foreach ($conversas as $id => $nome) {
            echo "Conversa com {$nome}: TELEGRAM_CHAT_ID={$id}\n";
        }
        echo "Copie a linha acima para o seu arquivo .env\n";
        break;

    case 'testar':
        if ($chatId === '') {
            fwrite(STDERR, "Preencha TELEGRAM_CHAT_ID no .env (use: php bin/telegram.php descobrir).\n");
            exit(1);
        }

        try {
            (new Telegram($token, $chatId))->enviar('📡 <b>Radar de Vagas</b>: tudo certo! Os avisos vão chegar aqui.');
            echo "Mensagem de teste enviada! Confira o seu Telegram.\n";
        } catch (Throwable $erro) {
            fwrite(STDERR, $erro->getMessage() . "\n");
            exit(1);
        }
        break;

    default:
        echo "Uso:\n  php bin/telegram.php descobrir\n  php bin/telegram.php testar\n";
}
