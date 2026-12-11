<?php

declare(strict_types=1);

namespace RadarVagas;

use RadarVagas\Fontes\Fonte;
use RadarVagas\Notificacoes\Notificador;

/**
 * Executa uma rodada completa do Radar: coleta, salva, avisa e registra.
 *
 * Fica numa classe própria para ser usada tanto pelo terminal (bin/coletar.php)
 * quanto pelo botão "Coletar agora" do painel, sem repetir código.
 */
final class Radar
{
    /**
     * @param Fonte[]       $fontes
     * @param Notificador[] $notificadores canais que recebem o aviso de vagas novas
     */
    public function __construct(
        private Coletor $coletor,
        private Repositorio $repositorio,
        private array $fontes,
        private array $notificadores = [],
    ) {
    }

    /**
     * @return array{
     *     encontradas: int,
     *     novas: Vaga[],
     *     erros: array<string, string>,
     *     avisados: string[],
     *     cargaInicial: bool
     * }
     */
    public function executar(): array
    {
        // Banco vazio = primeira coleta. Todas as vagas seriam "novas", então
        // salvamos sem avisar, para não lotar o Telegram com dezenas de mensagens.
        $cargaInicial = $this->repositorio->total() === 0;

        $resultado = $this->coletor->coletar($this->fontes);
        $novas = $this->repositorio->salvarNovas($resultado['vagas']);
        $erros = $resultado['erros'];
        $avisados = [];

        if ($novas !== [] && !$cargaInicial) {
            foreach ($this->notificadores as $notificador) {
                // Se um canal falhar, os outros continuam e a coleta não se perde
                try {
                    $notificador->notificar($novas);
                    $avisados[] = $notificador->nome();
                } catch (\Throwable $erro) {
                    $erros['aviso-' . $notificador->nome()] = $erro->getMessage();
                }
            }
        }

        $this->repositorio->registrarColeta(count($resultado['vagas']), count($novas), $erros);

        return [
            'encontradas' => count($resultado['vagas']),
            'novas' => $novas,
            'erros' => $erros,
            'avisados' => $avisados,
            'cargaInicial' => $cargaInicial,
        ];
    }

    /** @return Fonte[] */
    public function fontes(): array
    {
        return $this->fontes;
    }

    /** @return Notificador[] */
    public function notificadores(): array
    {
        return $this->notificadores;
    }
}
