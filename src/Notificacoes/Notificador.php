<?php

declare(strict_types=1);

namespace RadarVagas\Notificacoes;

use RadarVagas\Vaga;

/**
 * Contrato para qualquer canal de aviso (Telegram hoje; e-mail, Discord ou
 * WhatsApp amanhã). O Radar só sabe que existe "alguém que notifica" e não
 * depende de nenhum canal específico. Trocar ou somar canais é configuração.
 */
interface Notificador
{
    /** Nome curto do canal, ex.: "telegram". Aparece nos logs e erros. */
    public function nome(): string;

    /**
     * Avisa sobre as vagas novas. Lança exceção se o envio falhar.
     *
     * @param Vaga[] $vagas
     */
    public function notificar(array $vagas): void;
}
