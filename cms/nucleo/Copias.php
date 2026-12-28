<?php

declare(strict_types=1);

namespace Cms;

use ZipArchive;

/**
 * Cópias de segurança. O conteúdo do cliente só existe na hospedagem, então há três proteções:
 *
 *   diaria()            copia o banco no primeiro uso do painel em cada dia e guarda as últimas. Protege de um erro.
 *   antesDeAtualizar()  copia o banco antes de uma versão nova mudar as tabelas. Protege de uma atualização ruim.
 *   completa()          junta o banco e as fotos num .zip, para baixar. Protege de perder a hospedagem.
 *
 * A cópia do SQLite é o próprio arquivo do banco. A do MySQL é um .sql, que o phpMyAdmin importa.
 */
final class Copias
{
    private const PASTA = 'dados/copias';
    private const GUARDAR = 7;
    // Ficam fora das 7 diárias: quem editou de manhã e atualizou à tarde precisa da cópia da hora da atualização
    private const GUARDAR_ANTES_DE_ATUALIZAR = 3;

    private const NOME_DIARIA = '/^(\d{4}-\d\d-\d\d)\.(sqlite|sql)$/D';
    // antes-da-0.18.0-2026-12-18-153012.sqlite: a versão que vai entrar, o dia e a hora
    private const NOME_ANTES_DE_ATUALIZAR = '/^antes-da-(\d+\.\d+\.\d+)-(\d{4}-\d\d-\d\d)-(\d{6})\.(sqlite|sql)$/D';

    /** Devolve true quando fez a cópia. Sem espaço ou permissão, anota o problema e deixa o painel funcionar. */
    public static function diaria(): bool
    {
        $hoje = date('Y-m-d') . '.' . self::extensao();
        if (is_file(self::caminho($hoje)) || !Banco::tabelas()) {
            return false;
        }
        try {
            self::copiarBanco(self::caminho($hoje));
            self::apagarAntigas();

            return true;
        } catch (\Throwable $erro) {
            error_log('cms, cópia do dia: ' . $erro->getMessage());

            return false;
        }
    }

    /**
     * Uma cópia própria, feita quando uma versão nova vai mudar as tabelas. Sem espaço ou permissão, anota o
     * problema e deixa a atualização seguir: parar ali deixaria o código novo rodando com as tabelas velhas.
     */
    public static function antesDeAtualizar(): bool
    {
        $nome = 'antes-da-' . Config::VERSAO . '-' . date('Y-m-d-His') . '.' . self::extensao();
        try {
            self::copiarBanco(self::caminho($nome));
            self::apagarAntigasDeAtualizacao();

            return true;
        } catch (\Throwable $erro) {
            error_log('cms, cópia antes de atualizar: ' . $erro->getMessage());

            return false;
        }
    }

    /** Copia o banco para um caminho indicado, como a cópia que o botão de atualizar faz antes de trocar cms/. */
    public static function copiarPara(string $destino): void
    {
        self::copiarBanco($destino);
    }

    /**
     * As cópias do banco, da mais nova para a mais antiga. A de antes de uma atualização traz a versão que entrou;
     * a diária, versão vazia.
     *
     * @return list<array{nome: string, dia: string, bytes: int, versao: string}>
     */
    public static function lista(): array
    {
        $copias = [...self::diarias(), ...self::deAtualizacao()];
        // O nome de cada uma começa pela data ou termina com ela e a hora: a ordem é a do dia, depois a do nome
        usort($copias, static fn (array $uma, array $outra): int => [$outra['dia'], $outra['nome']]
            <=> [$uma['dia'], $uma['nome']]);

        return $copias;
    }

    /** O arquivo de uma cópia da lista. O nome vem do formulário: só vale se estiver nela. */
    public static function arquivo(string $nome): string
    {
        if (!in_array($nome, array_column(self::lista(), 'nome'), true)) {
            throw new Aviso(t('erro.copia_sumiu'));
        }

        return self::caminho($nome);
    }

    /** Cria um .zip com o banco, as fotos e as instruções. Quem chama apaga o arquivo depois de usar. */
    public static function completa(): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new Aviso(t('erro.sem_zip'));
        }
        $numero = bin2hex(random_bytes(8));
        $banco = self::caminho("$numero.tmp");
        $zip = self::caminho("$numero.zip");
        try {
            self::copiarBanco($banco);
            self::compactar($zip, $banco);
        } catch (\Throwable $erro) {
            @unlink($zip);
            error_log('cms, cópia completa: ' . $erro->getMessage());
            throw new Aviso(t('erro.copia'));
        } finally {
            @unlink($banco);
        }

        return $zip;
    }

    private static function compactar(string $destino, string $banco): void
    {
        $zip = new ZipArchive();
        if ($zip->open($destino, ZipArchive::CREATE) !== true) {
            throw new \RuntimeException("Não foi possível criar $destino");
        }
        $zip->addFile($banco, Banco::mysql() ? 'banco.sql' : 'dados/cms.sqlite');
        $zip->addFromString('LEIA-ME.txt', t(Banco::mysql() ? 'copia.leia_mysql' : 'copia.leia_sqlite'));
        foreach (self::fotos() as $foto) {
            $zip->addFile(Config::raiz($foto), $foto);
            $zip->setCompressionName($foto, ZipArchive::CM_STORE); // já são compactadas: tentar de novo só demora
        }
        if (!$zip->close()) {
            throw new \RuntimeException('O .zip não foi gravado. Pode ser falta de espaço.');
        }
    }

    /** @return list<string> os arquivos de uploads/, a partir da raiz do site */
    private static function fotos(): array
    {
        $achados = glob(Config::raiz('uploads/*/*/*.*')) ?: []; // ano/mês/arquivo: veja Imagens
        $tamanhoDaRaiz = strlen(Config::raiz()) + 1;

        return array_map(static fn (string $arquivo): string => substr($arquivo, $tamanhoDaRaiz), $achados);
    }

    /** Grava com outro nome e só troca no fim: uma cópia interrompida não passa por completa. */
    private static function copiarBanco(string $destino): void
    {
        $pasta = dirname($destino);
        if (!is_dir($pasta) && !@mkdir($pasta, 0755) && !is_dir($pasta)) {
            throw new \RuntimeException("Não foi possível criar a pasta $pasta");
        }
        $parcial = "$destino.parcial";
        try {
            // Dentro da transação ninguém grava no meio da cópia
            Banco::transacao(static function () use ($parcial): void {
                if (Banco::mysql()) {
                    self::escreverSql($parcial);
                } elseif (!@copy(Config::raiz('dados/cms.sqlite'), $parcial)) {
                    throw new \RuntimeException('O banco não foi copiado. Pode ser falta de espaço.');
                }
            });
            rename($parcial, $destino);
        } finally {
            @unlink($parcial);
        }
    }

    private static function escreverSql(string $destino): void
    {
        $arquivo = fopen($destino, 'w') ?: throw new \RuntimeException("Não foi possível criar $destino");
        $escrever = static function (string $linha) use ($arquivo): void {
            if (fwrite($arquivo, "$linha\n") === false) {
                throw new \RuntimeException('A cópia parou no meio. Pode ser falta de espaço.');
            }
        };
        $escrever('SET NAMES utf8mb4;');
        foreach (Banco::tabelas() as $tabela) {
            $escrever("DROP TABLE IF EXISTS $tabela;");
            $escrever(Banco::executar("SHOW CREATE TABLE $tabela")->fetch()['Create Table'] . ';');
            foreach (Banco::executar("SELECT * FROM $tabela") as $linha) {
                $valores = implode(', ', array_map([Banco::class, 'literal'], $linha));
                $escrever("INSERT INTO $tabela VALUES ($valores);");
            }
        }
        fclose($arquivo);
    }

    /** @return list<array{nome: string, dia: string, bytes: int, versao: string}> da mais nova para a mais antiga */
    private static function diarias(): array
    {
        $copias = [];
        foreach (self::arquivosComNome(self::NOME_DIARIA) as $nome => $partes) {
            $copias[] = ['nome' => $nome, 'dia' => $partes[1], 'bytes' => self::bytes($nome), 'versao' => ''];
        }

        return array_reverse($copias); // o glob já devolve em ordem de nome, que é a ordem das datas
    }

    /** @return list<array{nome: string, dia: string, bytes: int, versao: string}> da mais nova para a mais antiga */
    private static function deAtualizacao(): array
    {
        $copias = [];
        foreach (self::arquivosComNome(self::NOME_ANTES_DE_ATUALIZAR) as $nome => $partes) {
            [, $versao, $dia, $hora] = $partes;
            $copias["$dia-$hora"] = [
                'nome' => $nome,
                'dia' => $dia,
                'bytes' => self::bytes($nome),
                'versao' => $versao,
            ];
        }
        krsort($copias); // pelo dia e a hora: a versão no começo do nome não diz qual é a mais nova

        return array_values($copias);
    }

    /** @return array<string, list<string>> nome do arquivo => partes do nome achadas pela expressão */
    private static function arquivosComNome(string $expressao): array
    {
        $achados = [];
        foreach (glob(self::caminho('*')) ?: [] as $arquivo) {
            if (preg_match($expressao, basename($arquivo), $partes)) {
                $achados[basename($arquivo)] = $partes;
            }
        }

        return $achados;
    }

    private static function bytes(string $nome): int
    {
        return (int) filesize(self::caminho($nome));
    }

    /** Ficam as mais novas. Sai também o que sobrou de um download interrompido. */
    private static function apagarAntigas(): void
    {
        foreach (array_slice(self::diarias(), self::GUARDAR) as $copia) {
            @unlink(self::caminho($copia['nome']));
        }
        foreach ([...(glob(self::caminho('*.zip')) ?: []), ...(glob(self::caminho('*.tmp')) ?: [])] as $sobra) {
            if (filemtime($sobra) < time() - 86400) {
                @unlink($sobra);
            }
        }
    }

    private static function apagarAntigasDeAtualizacao(): void
    {
        foreach (array_slice(self::deAtualizacao(), self::GUARDAR_ANTES_DE_ATUALIZAR) as $copia) {
            @unlink(self::caminho($copia['nome']));
        }
    }

    private static function extensao(): string
    {
        return Banco::mysql() ? 'sql' : 'sqlite';
    }

    private static function caminho(string $nome): string
    {
        return Config::raiz(self::PASTA . "/$nome");
    }
}
