<?php

declare(strict_types=1);

namespace Cms;

use PDO;

/**
 * As tabelas e colunas, para as migrações: criar, acrescentar e consultar o que existe, igual no SQLite e no MySQL.
 * As migrações chamam pelo Banco (Banco::criarTabela(), Banco::criarColuna()), que passa para cá.
 */
final class Esquema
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
        $chave = Banco::mysql()
            ? 'id INT NOT NULL AUTO_INCREMENT PRIMARY KEY'
            : 'id INTEGER PRIMARY KEY AUTOINCREMENT';
        $linhas = [$chave];
        foreach ($colunas as $coluna => $tipo) {
            $linhas[] = Banco::nome($coluna) . ' ' . self::tipo($tipo);
        }
        foreach ($unicas as $coluna) {
            $linhas[] = 'UNIQUE (' . Banco::nome($coluna) . ')';
        }
        $opcoes = Banco::mysql() ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
        $definicao = implode(', ', $linhas);
        Banco::executar('CREATE TABLE IF NOT EXISTS ' . Banco::nome($tabela) . " ($definicao)$opcoes");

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
        $definicao = Banco::nome($coluna) . ' ' . self::tipo($aceitaVazio);
        Banco::executar('ALTER TABLE ' . Banco::nome($tabela) . " ADD COLUMN $definicao");
    }

    /**
     * As tabelas do painel que já existem. O banco pode ser dividido com outro programa: as dele ficam de fora.
     *
     * @return list<string>
     */
    public static function tabelas(): array
    {
        $sql = Banco::mysql() ? 'SHOW TABLES' : "SELECT name FROM sqlite_master WHERE type = 'table' ORDER BY name";
        $todas = Banco::executar($sql)->fetchAll(PDO::FETCH_COLUMN);

        return array_values(preg_grep('/^(cms|mod)_/', $todas));
    }

    private static function criarIndice(string $tabela, string $coluna): void
    {
        $indice = Banco::nome($tabela . '_' . $coluna);
        $tabela = Banco::nome($tabela);
        $coluna = Banco::nome($coluna);
        if (!Banco::mysql()) {
            Banco::executar("CREATE INDEX IF NOT EXISTS $indice ON $tabela ($coluna)");

            return;
        }
        // O MySQL não tem IF NOT EXISTS para índices
        $existentes = array_column(Banco::executar("SHOW INDEX FROM $tabela")->fetchAll(), 'Key_name');
        if (!in_array($indice, $existentes, true)) {
            Banco::executar("CREATE INDEX $indice ON $tabela ($coluna)");
        }
    }

    /** @return list<string> */
    public static function colunas(string $tabela): array
    {
        $tabela = Banco::nome($tabela);

        return Banco::mysql()
            ? array_column(Banco::executar("SHOW COLUMNS FROM $tabela")->fetchAll(), 'Field')
            : array_column(Banco::executar("PRAGMA table_info($tabela)")->fetchAll(), 'name');
    }

    private static function tipo(string $tipo): string
    {
        $tipos = Banco::mysql() ? self::TIPOS_MYSQL : self::TIPOS_SQLITE;
        $tipos['traduzivel'] = $tipos['longo']; // um valor por idioma, em JSON: veja Idiomas
        $base = rtrim($tipo, '?');
        if (!isset($tipos[$base])) {
            throw new \InvalidArgumentException("Tipo de coluna desconhecido: $tipo");
        }

        return $tipos[$base] . ($base === $tipo ? ' NOT NULL' : ' NULL');
    }
}
