<?php

declare(strict_types=1);

namespace Cms;

use PDO;
use PDOStatement;
use Throwable;

/**
 * Acesso ao banco, igual para SQLite e MySQL. Todo valor vai em consulta preparada.
 *
 * Condições: ['email' => $x], ['ate <' => $agora], ['link' => null].
 */
final class Banco
{
    private const TIPOS_MYSQL = [
        'texto' => 'VARCHAR(190)',
        'longo' => 'MEDIUMTEXT',
        'inteiro' => 'INT',
        'decimal' => 'DECIMAL(14,4)',
        'data' => 'VARCHAR(19)',
    ];
    private const TIPOS_SQLITE = [
        'texto' => 'TEXT',
        'longo' => 'TEXT',
        'inteiro' => 'INTEGER',
        'decimal' => 'REAL',
        'data' => 'TEXT',
    ];
    private const OPERADORES = ['=', '<', '<=', '>', '>=', '<>'];

    private static ?PDO $pdo = null;
    private static bool $emTransacao = false;

    public static function conectar(): void
    {
        self::$emTransacao = false;
        $opcoes = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        self::$pdo = Config::ler('CMS_DB', 'sqlite') === 'mysql'
            ? self::conectarMysql($opcoes)
            : self::conectarSqlite($opcoes);
    }

    public static function conectado(): bool
    {
        return self::$pdo !== null;
    }

    public static function desconectar(): void
    {
        self::$pdo = null;
    }

    public static function mysql(): bool
    {
        return self::pdo()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
    }

    /**
     * $ordem: 'nome' ou 'ordem, id desc'. Com $limite, $pular diz quantas linhas ficam para trás.
     *
     * @param array<string, mixed> $onde
     * @return list<array<string, mixed>>
     */
    public static function buscar(
        string $tabela,
        array $onde = [],
        string $ordem = 'id',
        int $limite = 0,
        int $pular = 0
    ): array {
        [$filtro, $valores] = self::filtro($onde);
        $ordem = implode(', ', array_map([self::class, 'parteDaOrdem'], explode(',', $ordem)));
        $sql = 'SELECT * FROM ' . self::nome($tabela) . "$filtro ORDER BY $ordem";
        if ($limite > 0) {
            $sql .= " LIMIT $limite OFFSET $pular";
        }

        return self::executar($sql, $valores)->fetchAll();
    }

    /**
     * @param array<string, mixed> $onde
     * @return array<string, mixed>|null
     */
    public static function um(string $tabela, array $onde): ?array
    {
        [$filtro, $valores] = self::filtro($onde);

        return self::executar('SELECT * FROM ' . self::nome($tabela) . $filtro . ' LIMIT 1', $valores)->fetch() ?: null;
    }

    /** @param array<string, mixed> $onde */
    public static function contar(string $tabela, array $onde = []): int
    {
        [$filtro, $valores] = self::filtro($onde);

        return (int) self::executar('SELECT COUNT(*) FROM ' . self::nome($tabela) . $filtro, $valores)->fetchColumn();
    }

    /** @param array<string, mixed> $dados */
    public static function inserir(string $tabela, array $dados, bool $ignorarRepetido = false): int
    {
        $ignorar = self::mysql() ? 'IGNORE' : 'OR IGNORE';
        $comando = $ignorarRepetido ? "INSERT $ignorar INTO" : 'INSERT INTO';
        $colunas = implode(', ', array_map([self::class, 'nome'], array_keys($dados)));
        $marcas = self::marcas(count($dados));
        self::executar("$comando " . self::nome($tabela) . " ($colunas) VALUES ($marcas)", array_values($dados));

        return (int) self::pdo()->lastInsertId();
    }

    /**
     * Devolve quantas linhas foram encontradas. Sem condição, recusa: mudaria a tabela inteira.
     *
     * @param array<string, mixed> $dados
     * @param array<string, mixed> $onde
     */
    public static function atualizar(string $tabela, array $dados, array $onde): int
    {
        self::exigirCondicao($onde);
        [$filtro, $valores] = self::filtro($onde);
        $coluna = static fn (string $nome): string => self::nome($nome) . ' = ?';
        $mudancas = implode(', ', array_map($coluna, array_keys($dados)));
        $sql = 'UPDATE ' . self::nome($tabela) . " SET $mudancas$filtro";

        return self::executar($sql, [...array_values($dados), ...$valores])->rowCount();
    }

    /** @param array<string, mixed> $onde */
    public static function apagar(string $tabela, array $onde): int
    {
        self::exigirCondicao($onde);
        [$filtro, $valores] = self::filtro($onde);

        return self::executar('DELETE FROM ' . self::nome($tabela) . $filtro, $valores)->rowCount();
    }

    /**
     * Para o núcleo, quando os métodos acima não bastam. O SQL precisa valer nos dois bancos.
     *
     * @param list<mixed> $valores
     */
    public static function executar(string $sql, array $valores = []): PDOStatement
    {
        $consulta = self::pdo()->prepare($sql);
        foreach ($valores as $indice => $valor) {
            $tipo = match (true) {
                is_int($valor), is_bool($valor) => PDO::PARAM_INT,
                $valor === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            };
            $consulta->bindValue($indice + 1, is_bool($valor) ? (int) $valor : $valor, $tipo);
        }
        $consulta->execute();

        return $consulta;
    }

    /** Ou grava tudo o que está dentro, ou nada. Uma dentro da outra vira uma só. */
    public static function transacao(callable $tarefa): mixed
    {
        if (self::$emTransacao) {
            return $tarefa();
        }
        // No SQLite, reserva a escrita já no começo: evita falha no meio quando duas pessoas salvam juntas
        self::pdo()->exec(self::mysql() ? 'START TRANSACTION' : 'BEGIN IMMEDIATE');
        self::$emTransacao = true;
        try {
            $resultado = $tarefa();
            self::pdo()->exec('COMMIT');

            return $resultado;
        } catch (Throwable $erro) {
            try {
                self::pdo()->exec('ROLLBACK');
            } catch (Throwable) {
                // o banco já tinha desfeito
            }
            throw $erro;
        } finally {
            self::$emTransacao = false;
        }
    }

    /**
     * Cria uma tabela, para as migrações. A coluna id entra sozinha.
     * Tipos: texto (até 190 letras), longo, traduzivel, inteiro, decimal, data. Com ? no fim, aceita vazio (null).
     *
     * @param array<string, string> $colunas
     * @param list<string> $unicas colunas que não podem repetir
     * @param list<string> $indices colunas usadas em buscas
     */
    public static function criarTabela(string $tabela, array $colunas, array $unicas = [], array $indices = []): void
    {
        $chave = self::mysql()
            ? 'id INT NOT NULL AUTO_INCREMENT PRIMARY KEY'
            : 'id INTEGER PRIMARY KEY AUTOINCREMENT';
        $linhas = [$chave];
        foreach ($colunas as $coluna => $tipo) {
            $linhas[] = self::nome($coluna) . ' ' . self::tipo($tipo);
        }
        foreach ($unicas as $coluna) {
            $linhas[] = 'UNIQUE (' . self::nome($coluna) . ')';
        }
        $opcoes = self::mysql() ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
        $definicao = implode(', ', $linhas);
        self::executar('CREATE TABLE IF NOT EXISTS ' . self::nome($tabela) . " ($definicao)$opcoes");

        foreach ($indices as $coluna) {
            self::criarIndice($tabela, $coluna);
        }
    }

    /** Acrescenta uma coluna, para as migrações. Ela aceita vazio, porque as linhas antigas não têm o valor. */
    public static function criarColuna(string $tabela, string $coluna, string $tipo): void
    {
        if (in_array($coluna, self::colunas($tabela), true)) {
            return;
        }
        $aceitaVazio = rtrim($tipo, '?') . '?';
        $definicao = self::nome($coluna) . ' ' . self::tipo($aceitaVazio);
        self::executar('ALTER TABLE ' . self::nome($tabela) . " ADD COLUMN $definicao");
    }

    /**
     * As tabelas do painel que já existem. O banco pode ser dividido com outro programa: as dele ficam de fora.
     *
     * @return list<string>
     */
    public static function tabelas(): array
    {
        $sql = self::mysql() ? 'SHOW TABLES' : "SELECT name FROM sqlite_master WHERE type = 'table' ORDER BY name";
        $todas = self::executar($sql)->fetchAll(PDO::FETCH_COLUMN);

        return array_values(preg_grep('/^(cms|mod)_/', $todas));
    }

    /** Um valor escrito dentro do SQL, já protegido. Só para as cópias de segurança: o resto usa executar(). */
    public static function literal(string|int|float|null $valor): string
    {
        return match (true) {
            $valor === null => 'NULL',
            is_string($valor) => self::pdo()->quote($valor),
            default => (string) $valor,
        };
    }

    /** @param array<int, mixed> $opcoes */
    private static function conectarMysql(array $opcoes): PDO
    {
        $servidor = Config::ler('CMS_DB_HOST', 'localhost');
        $banco = Config::ler('CMS_DB_NAME');
        // atualizar() conta as linhas encontradas, como no SQLite, e não só as que mudaram
        $contarEncontradas = PHP_VERSION_ID >= 80400 ? \Pdo\Mysql::ATTR_FOUND_ROWS : PDO::MYSQL_ATTR_FOUND_ROWS;

        $pdo = new PDO(
            "mysql:host=$servidor;dbname=$banco;charset=utf8mb4",
            Config::ler('CMS_DB_USER'),
            Config::ler('CMS_DB_PASS'),
            $opcoes + [$contarEncontradas => true]
        );
        $pdo->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES'");

        return $pdo;
    }

    /** @param array<int, mixed> $opcoes */
    private static function conectarSqlite(array $opcoes): PDO
    {
        $pdo = new PDO('sqlite:' . Config::raiz('dados/cms.sqlite'), null, null, $opcoes);
        $pdo->exec('PRAGMA busy_timeout = 5000'); // espera até 5 segundos se outra pessoa estiver salvando

        return $pdo;
    }

    private static function criarIndice(string $tabela, string $coluna): void
    {
        $indice = self::nome($tabela . '_' . $coluna);
        $tabela = self::nome($tabela);
        $coluna = self::nome($coluna);
        if (!self::mysql()) {
            self::executar("CREATE INDEX IF NOT EXISTS $indice ON $tabela ($coluna)");

            return;
        }
        // O MySQL não tem IF NOT EXISTS para índices
        $existentes = array_column(self::executar("SHOW INDEX FROM $tabela")->fetchAll(), 'Key_name');
        if (!in_array($indice, $existentes, true)) {
            self::executar("CREATE INDEX $indice ON $tabela ($coluna)");
        }
    }

    /** @return list<string> */
    private static function colunas(string $tabela): array
    {
        $tabela = self::nome($tabela);

        return self::mysql()
            ? array_column(self::executar("SHOW COLUMNS FROM $tabela")->fetchAll(), 'Field')
            : array_column(self::executar("PRAGMA table_info($tabela)")->fetchAll(), 'name');
    }

    /** "nome desc" vira "nome DESC", com o nome conferido. */
    private static function parteDaOrdem(string $parte): string
    {
        [$coluna, $sentido] = explode(' ', trim($parte)) + [1 => ''];

        return self::nome($coluna) . (strtolower($sentido) === 'desc' ? ' DESC' : '');
    }

    /** "?, ?, ?" para uma consulta preparada. */
    private static function marcas(int $quantas): string
    {
        return implode(', ', array_fill(0, $quantas, '?'));
    }

    private static function tipo(string $tipo): string
    {
        $tipos = self::mysql() ? self::TIPOS_MYSQL : self::TIPOS_SQLITE;
        $tipos['traduzivel'] = $tipos['longo']; // um valor por idioma, em JSON: veja Idiomas
        $base = rtrim($tipo, '?');
        if (!isset($tipos[$base])) {
            throw new \InvalidArgumentException("Tipo de coluna desconhecido: $tipo");
        }

        return $tipos[$base] . ($base === $tipo ? ' NOT NULL' : ' NULL');
    }

    /** Tabelas e colunas não podem ir em consulta preparada, então só aceita nomes simples. */
    private static function nome(string $nome): string
    {
        if (!preg_match('/^[a-z][a-z0-9_]{0,60}$/D', $nome)) {
            throw new \InvalidArgumentException("Nome inválido no banco: $nome");
        }

        return $nome;
    }

    /**
     * @param array<string, mixed> $onde
     * @return array{string, list<mixed>}
     */
    private static function filtro(array $onde): array
    {
        $partes = [];
        $valores = [];
        foreach ($onde as $chave => $valor) {
            [$coluna, $operador] = explode(' ', $chave) + [1 => '='];
            if (!in_array($operador, self::OPERADORES, true)) {
                throw new \InvalidArgumentException("Operador inválido: $operador");
            }
            $coluna = self::nome($coluna);
            if ($valor === null) {
                $partes[] = $coluna . ($operador === '<>' ? ' IS NOT NULL' : ' IS NULL');
            } elseif (is_array($valor)) { // qualquer um da lista
                $partes[] = $valor ? "$coluna IN (" . self::marcas(count($valor)) . ')' : '1 = 0';
                array_push($valores, ...array_values($valor));
            } else {
                $partes[] = "$coluna $operador ?";
                $valores[] = $valor;
            }
        }

        return [$partes ? ' WHERE ' . implode(' AND ', $partes) : '', $valores];
    }

    /** @param array<string, mixed> $onde */
    private static function exigirCondicao(array $onde): void
    {
        if (!$onde) {
            throw new \InvalidArgumentException('Informe a condição: sem ela, a tabela inteira seria alterada.');
        }
    }

    private static function pdo(): PDO
    {
        return self::$pdo ?? throw new \LogicException('Chame Banco::conectar() antes.');
    }
}
