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
    private static ?PDO $pdo = null;
    private static bool $emTransacao = false;

    public static function conectar(): void
    {
        $opcoes = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        self::$emTransacao = false;
        if (Config::ler('CMS_DB', 'sqlite') === 'mysql') {
            $dsn = 'mysql:host=' . Config::ler('CMS_DB_HOST', 'localhost') . ';dbname=' . Config::ler('CMS_DB_NAME') . ';charset=utf8mb4';
            self::$pdo = new PDO($dsn, Config::ler('CMS_DB_USER'), Config::ler('CMS_DB_PASS'), $opcoes + [
                // atualizar() conta as linhas encontradas, como no SQLite, e não só as que mudaram
                PDO::MYSQL_ATTR_FOUND_ROWS => true,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET SESSION sql_mode = 'STRICT_ALL_TABLES'",
            ]);
        } else {
            self::$pdo = new PDO('sqlite:' . Config::raiz('dados/cms.sqlite'), null, null, $opcoes);
            self::$pdo->exec('PRAGMA busy_timeout = 5000');
        }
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
     * $ordem: 'nome' ou 'ordem, id desc'.
     *
     * @param array<string, mixed> $onde
     * @return list<array<string, mixed>>
     */
    public static function buscar(string $tabela, array $onde = [], string $ordem = 'id', int $limite = 0): array
    {
        [$filtro, $valores] = self::filtro($onde);
        $partes = array_map(static function (string $parte): string {
            [$coluna, $sentido] = explode(' ', trim($parte)) + [1 => ''];

            return self::nome($coluna) . (strtolower($sentido) === 'desc' ? ' DESC' : '');
        }, explode(',', $ordem));
        $sql = 'SELECT * FROM ' . self::nome($tabela) . $filtro . ' ORDER BY ' . implode(', ', $partes) . ($limite > 0 ? " LIMIT $limite" : '');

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
        $colunas = implode(', ', array_map([self::class, 'nome'], array_keys($dados)));
        $comando = !$ignorarRepetido ? 'INSERT' : (self::mysql() ? 'INSERT IGNORE' : 'INSERT OR IGNORE');
        $marcas = implode(', ', array_fill(0, count($dados), '?'));
        self::executar("$comando INTO " . self::nome($tabela) . " ($colunas) VALUES ($marcas)", array_values($dados));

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
        $mudancas = implode(', ', array_map(static fn (string $coluna): string => self::nome($coluna) . ' = ?', array_keys($dados)));

        return self::executar('UPDATE ' . self::nome($tabela) . " SET $mudancas$filtro", [...array_values($dados), ...$valores])->rowCount();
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
        foreach ($valores as $i => $valor) {
            $tipo = is_int($valor) || is_bool($valor) ? PDO::PARAM_INT : ($valor === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $consulta->bindValue($i + 1, is_bool($valor) ? (int) $valor : $valor, $tipo);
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
        $tabela = self::nome($tabela);
        $linhas = [self::mysql() ? 'id INT NOT NULL AUTO_INCREMENT PRIMARY KEY' : 'id INTEGER PRIMARY KEY AUTOINCREMENT'];
        foreach ($colunas as $coluna => $tipo) {
            $linhas[] = self::nome($coluna) . ' ' . self::tipo($tipo);
        }
        foreach ($unicas as $coluna) {
            $linhas[] = 'UNIQUE (' . self::nome($coluna) . ')';
        }
        $fim = self::mysql() ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
        self::executar("CREATE TABLE IF NOT EXISTS $tabela (" . implode(', ', $linhas) . ")$fim");
        foreach ($indices as $coluna) {
            $indice = self::nome($tabela . '_' . $coluna);
            $existe = self::mysql() && array_filter(
                self::executar("SHOW INDEX FROM $tabela")->fetchAll(),
                static fn (array $linha): bool => $linha['Key_name'] === $indice
            );
            if (!$existe) {
                self::executar('CREATE INDEX ' . (self::mysql() ? '' : 'IF NOT EXISTS ') . "$indice ON $tabela (" . self::nome($coluna) . ')');
            }
        }
    }

    /** Acrescenta uma coluna, para as migrações. Ela sempre aceita vazio, porque as linhas antigas não têm o valor. */
    public static function criarColuna(string $tabela, string $coluna, string $tipo): void
    {
        $tabela = self::nome($tabela);
        $existentes = self::mysql()
            ? array_column(self::executar("SHOW COLUMNS FROM $tabela")->fetchAll(), 'Field')
            : array_column(self::executar("PRAGMA table_info($tabela)")->fetchAll(), 'name');
        if (!in_array($coluna, $existentes, true)) {
            self::executar("ALTER TABLE $tabela ADD COLUMN " . self::nome($coluna) . ' ' . self::tipo(rtrim($tipo, '?') . '?'));
        }
    }

    private static function tipo(string $tipo): string
    {
        $tipos = self::mysql()
            ? ['texto' => 'VARCHAR(190)', 'longo' => 'MEDIUMTEXT', 'inteiro' => 'INT', 'decimal' => 'DECIMAL(14,4)', 'data' => 'VARCHAR(19)']
            : ['texto' => 'TEXT', 'longo' => 'TEXT', 'inteiro' => 'INTEGER', 'decimal' => 'REAL', 'data' => 'TEXT'];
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
            if (!in_array($operador, ['=', '<', '<=', '>', '>=', '<>'], true)) {
                throw new \InvalidArgumentException("Operador inválido: $operador");
            }
            if ($valor === null) {
                $partes[] = self::nome($coluna) . ($operador === '<>' ? ' IS NOT NULL' : ' IS NULL');
                continue;
            }
            if (is_array($valor)) { // qualquer um da lista
                $partes[] = $valor ? self::nome($coluna) . ' IN (' . implode(', ', array_fill(0, count($valor), '?')) . ')' : '1 = 0';
                array_push($valores, ...array_values($valor));
                continue;
            }
            $partes[] = self::nome($coluna) . " $operador ?";
            $valores[] = $valor;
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
