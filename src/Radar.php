<?php

declare(strict_types=1);

namespace RadarVagas;

use RadarVagas\Fontes\Fonte;

/**
 * Executa uma rodada completa do Radar: coleta, salva e registra a coleta.
 *
 * Fica numa classe própria para ser usada tanto pelo terminal (bin/coletar.php)
 * quanto pelo botão "Coletar agora" do painel, sem repetir código.
 */
final class Radar
{
    /**
     * @param Fonte[] $fontes
     */
    public function __construct(
        private Coletor $coletor,
        private Repositorio $repositorio,
        private array $fontes,
    ) {
    }

    /**
     * @return array{encontradas: int, novas: Vaga[], erros: array<string, string>}
     */
    public function executar(): array
    {
        $resultado = $this->coletor->coletar($this->fontes);
        $novas = $this->repositorio->salvarNovas($resultado['vagas']);

        $this->repositorio->registrarColeta(
            count($resultado['vagas']),
            count($novas),
            $resultado['erros'],
        );

        return [
            'encontradas' => count($resultado['vagas']),
            'novas' => $novas,
            'erros' => $resultado['erros'],
        ];
    }

    /** @return Fonte[] */
    public function fontes(): array
    {
        return $this->fontes;
    }
}
