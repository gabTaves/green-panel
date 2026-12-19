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
    private const OPERADORES = ['=', '<', '<=', '>', '>=', '<>'];

    private static ?PDO $pdo = null;
    private static bool $emTransacao = false;

    /** Abre o banco do mail/.env: SQLite, o padrão, ou MySQL. Veja Conexao. */
    public static function conectar(): void
    {
        self::$emTransacao = false;
        self::$pdo = Conexao::abrir();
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
     * As migrações dos módulos, também as dos sites, chamam estes quatro pelo Banco. O trabalho fica no Esquema.
     *
     * @param array<string, string> $colunas
     * @param list<string> $unicas
     * @param list<string> $indices
     */
    public static function criarTabela(string $tabela, array $colunas, array $unicas = [], array $indices = []): void
    {
        Esquema::criarTabela($tabela, $colunas, $unicas, $indices);
    }

    public static function criarColuna(string $tabela, string $coluna, string $tipo): void
    {
        Esquema::criarColuna($tabela, $coluna, $tipo);
    }

    /** @return list<string> */
    public static function tabelas(): array
    {
        return Esquema::tabelas();
    }

    /** @return list<string> */
    public static function colunas(string $tabela): array
    {
        return Esquema::colunas($tabela);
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

    /** Tabelas e colunas não podem ir em consulta preparada, então só aceita nomes simples. Esquema também usa. */
    public static function nome(string $nome): string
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
