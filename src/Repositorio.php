<?php

declare(strict_types=1);

namespace RadarVagas;

use PDO;

/**
 * Guarda as vagas no banco de dados e descobre quais são NOVAS.
 *
 * Usa PDO, então funciona com SQLite (arquivo local, ótimo para começar)
 * e com MySQL (o que a maioria das empresas usa) trocando só a conexão.
 */
final class Repositorio
{
    public function __construct(private PDO $banco)
    {
        // Lança exceção em qualquer erro de SQL, em vez de falhar em silêncio
        $this->banco->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->criarTabela();
    }

    private function criarTabela(): void
    {
        $this->banco->exec(<<<SQL
            CREATE TABLE IF NOT EXISTS vagas (
                identificador  CHAR(40)     PRIMARY KEY,
                fonte          VARCHAR(50)  NOT NULL,
                titulo         VARCHAR(255) NOT NULL,
                empresa        VARCHAR(255) NOT NULL,
                local          VARCHAR(255) NOT NULL,
                link           VARCHAR(500) NOT NULL,
                publicada_em   DATE         NULL,
                encontrada_em  DATETIME     NOT NULL
            )
        SQL);
    }

    /**
     * Salva as vagas que ainda não existem no banco e devolve só as novas.
     *
     * Primeiro buscamos todos os identificadores já salvos e guardamos num
     * array usado como "conjunto": a busca por chave (isset) é instantânea,
     * mesmo com milhares de vagas. Bem mais rápido do que consultar o banco
     * uma vez para cada vaga.
     *
     * @param Vaga[] $vagas
     * @return Vaga[] apenas as vagas que nunca tinham sido vistas
     */
    public function salvarNovas(array $vagas): array
    {
        $jaVistas = array_flip(
            $this->banco->query('SELECT identificador FROM vagas')->fetchAll(PDO::FETCH_COLUMN)
        );

        // Prepared statement: o banco recebe os dados separados do SQL,
        // o que protege contra SQL Injection (texto malicioso vindo do site)
        $inserir = $this->banco->prepare(<<<SQL
            INSERT INTO vagas (identificador, fonte, titulo, empresa, local, link, publicada_em, encontrada_em)
            VALUES (:identificador, :fonte, :titulo, :empresa, :local, :link, :publicada_em, :encontrada_em)
        SQL);

        $novas = [];
        $agora = date('Y-m-d H:i:s');

        // Transação: grava tudo de uma vez (mais rápido e, se der erro, nada fica pela metade)
        $this->banco->beginTransaction();

        try {
            foreach ($vagas as $vaga) {
                $id = $vaga->identificador();

                if (isset($jaVistas[$id])) {
                    continue; // já conhecemos essa vaga
                }

                $inserir->execute([
                    'identificador' => $id,
                    'fonte' => $vaga->fonte,
                    'titulo' => $vaga->titulo,
                    'empresa' => $vaga->empresa,
                    'local' => $vaga->local,
                    'link' => $vaga->link,
                    'publicada_em' => $vaga->publicadaEm,
                    'encontrada_em' => $agora,
                ]);

                $jaVistas[$id] = true; // evita duplicar se a mesma vaga vier repetida na coleta
                $novas[] = $vaga;
            }

            $this->banco->commit();
        } catch (\Throwable $erro) {
            $this->banco->rollBack();
            throw $erro;
        }

        return $novas;
    }

    public function total(): int
    {
        return (int) $this->banco->query('SELECT COUNT(*) FROM vagas')->fetchColumn();
    }
}
