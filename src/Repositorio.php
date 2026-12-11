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
    /** Por quantas horas uma vaga é considerada "nova" depois de encontrada. */
    public const HORAS_VAGA_NOVA = 24;

    public function __construct(private PDO $banco)
    {
        // Lança exceção em qualquer erro de SQL, em vez de falhar em silêncio
        $this->banco->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        // Resultados vêm como arrays com o nome das colunas
        $this->banco->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->criarTabelas();
    }

    private function criarTabelas(): void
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

        // A sintaxe de "id automático" é diferente no SQLite e no MySQL
        $idAutomatico = $this->banco->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
            ? 'INT AUTO_INCREMENT PRIMARY KEY'
            : 'INTEGER PRIMARY KEY AUTOINCREMENT';

        // Histórico de execuções: quando rodou, quanto achou, se deu erro
        $this->banco->exec(<<<SQL
            CREATE TABLE IF NOT EXISTS coletas (
                id                 {$idAutomatico},
                executada_em       DATETIME NOT NULL,
                vagas_encontradas  INT      NOT NULL,
                vagas_novas        INT      NOT NULL,
                erros              TEXT     NULL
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

    // ------------------------------------------------------------------
    // Histórico de coletas
    // ------------------------------------------------------------------

    /** @param array<string, string> $erros */
    public function registrarColeta(int $encontradas, int $novas, array $erros): void
    {
        $this->banco->prepare(<<<SQL
            INSERT INTO coletas (executada_em, vagas_encontradas, vagas_novas, erros)
            VALUES (:executada_em, :encontradas, :novas, :erros)
        SQL)->execute([
            'executada_em' => date('Y-m-d H:i:s'),
            'encontradas' => $encontradas,
            'novas' => $novas,
            'erros' => $erros === [] ? null : json_encode($erros, JSON_UNESCAPED_UNICODE),
        ]);
    }

    /** @return array<string, mixed>|null a coleta mais recente, ou null se nunca rodou */
    public function ultimaColeta(): ?array
    {
        $coleta = $this->banco->query('SELECT * FROM coletas ORDER BY id DESC LIMIT 1')->fetch();

        return $coleta ?: null;
    }

    // ------------------------------------------------------------------
    // Consultas do painel
    // ------------------------------------------------------------------

    /**
     * Busca vagas com filtros e paginação.
     *
     * @return array{vagas: array<int, array<string, mixed>>, total: int}
     */
    public function buscar(
        string $termo = '',
        ?string $fonte = null,
        bool $soNovas = false,
        int $pagina = 1,
        int $porPagina = 20,
    ): array {
        // Montamos o WHERE aos poucos, só com os filtros que foram usados
        $condicoes = [];
        $parametros = [];

        if ($termo !== '') {
            // Cada :termoN aparece uma vez (o PDO não deixa repetir o mesmo nome)
            $condicoes[] = '(LOWER(titulo) LIKE :termo1 OR LOWER(empresa) LIKE :termo2 OR LOWER(local) LIKE :termo3)';
            $busca = '%' . mb_strtolower($termo) . '%';
            $parametros += ['termo1' => $busca, 'termo2' => $busca, 'termo3' => $busca];
        }

        if ($fonte !== null) {
            $condicoes[] = 'fonte = :fonte';
            $parametros['fonte'] = $fonte;
        }

        if ($soNovas) {
            $condicoes[] = 'encontrada_em >= :limite_nova';
            $parametros['limite_nova'] = $this->limiteVagaNova();
        }

        $where = $condicoes === [] ? '' : 'WHERE ' . implode(' AND ', $condicoes);

        // 1) Quantas vagas existem com esses filtros (para a paginação)
        $contagem = $this->banco->prepare("SELECT COUNT(*) FROM vagas {$where}");
        $contagem->execute($parametros);
        $total = (int) $contagem->fetchColumn();

        // 2) Só as vagas da página atual
        $consulta = $this->banco->prepare(<<<SQL
            SELECT * FROM vagas
            {$where}
            ORDER BY encontrada_em DESC, publicada_em DESC, titulo
            LIMIT :limite OFFSET :deslocamento
        SQL);

        foreach ($parametros as $nome => $valor) {
            $consulta->bindValue($nome, $valor);
        }
        // LIMIT e OFFSET precisam ser enviados como números inteiros
        $consulta->bindValue('limite', $porPagina, PDO::PARAM_INT);
        $consulta->bindValue('deslocamento', ($pagina - 1) * $porPagina, PDO::PARAM_INT);
        $consulta->execute();

        $limite = $this->limiteVagaNova();
        $vagas = array_map(
            fn (array $vaga): array => $vaga + ['nova' => $vaga['encontrada_em'] >= $limite],
            $consulta->fetchAll(),
        );

        return ['vagas' => $vagas, 'total' => $total];
    }

    public function contarNovas(): int
    {
        $consulta = $this->banco->prepare('SELECT COUNT(*) FROM vagas WHERE encontrada_em >= :limite');
        $consulta->execute(['limite' => $this->limiteVagaNova()]);

        return (int) $consulta->fetchColumn();
    }

    /** @return string[] nomes das fontes que já trouxeram vagas */
    public function fontes(): array
    {
        return $this->banco->query('SELECT DISTINCT fonte FROM vagas ORDER BY fonte')->fetchAll(PDO::FETCH_COLUMN);
    }

    /** Data/hora a partir da qual uma vaga ainda conta como "nova". */
    private function limiteVagaNova(): string
    {
        return date('Y-m-d H:i:s', strtotime('-' . self::HORAS_VAGA_NOVA . ' hours'));
    }
}
