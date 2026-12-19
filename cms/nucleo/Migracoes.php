<?php

declare(strict_types=1);

namespace Cms;

/**
 * Cria e atualiza as tabelas. Cada arquivo 001_nome.php devolve uma função e roda uma única vez.
 * Um arquivo já publicado nunca muda: para alterar a tabela, crie o próximo número.
 */
final class Migracoes
{
    /**
     * Aplica o que falta, primeiro do núcleo e depois dos módulos.
     *
     * @return list<string> nomes aplicados agora
     */
    public static function aplicar(): array
    {
        // Duas pessoas abrindo o painel ao mesmo tempo: a segunda espera a primeira terminar
        $trava = @fopen(Config::raiz('dados/migracoes.lock'), 'c');
        if (!$trava || !flock($trava, LOCK_EX)) {
            throw new \RuntimeException('Sem permissão de escrita na pasta dados/.');
        }
        try {
            Banco::criarTabela('cms_migracoes', ['nome' => 'texto', 'aplicada_em' => 'data'], ['nome']);
            $novas = self::faltam();
            foreach ($novas as $nome => $arquivo) {
                $migrar = require $arquivo;
                $migrar();
                Banco::inserir('cms_migracoes', ['nome' => $nome, 'aplicada_em' => agora()]);
            }

            return array_keys($novas);
        } finally {
            flock($trava, LOCK_UN);
            fclose($trava);
        }
    }

    /**
     * O que ainda não foi aplicado, sem mudar nada. Quem atualiza o painel faz uma cópia do banco antes.
     *
     * @return list<string>
     */
    public static function pendentes(): array
    {
        return array_keys(self::faltam());
    }

    /** @return array<string, string> nome => arquivo, só os que ainda não rodaram */
    private static function faltam(): array
    {
        $temTabela = in_array('cms_migracoes', Banco::tabelas(), true); // num banco novo, falta tudo
        $feitas = $temTabela ? array_column(Banco::buscar('cms_migracoes'), 'nome') : [];

        return array_diff_key(self::arquivos(), array_flip($feitas));
    }

    /** @return array<string, string> nome => arquivo */
    private static function arquivos(): array
    {
        $lista = [];
        foreach (glob(Config::raiz('cms/nucleo/migracoes/*.php')) ?: [] as $arquivo) {
            $lista['nucleo/' . basename($arquivo, '.php')] = $arquivo;
        }
        // As do módulo que vale: o do site, quando ele tem um com o nome de um padrão
        foreach (Lugares::modulos() as $modulo) {
            $pasta = Lugares::pastaDoModulo($modulo);
            foreach (glob(Config::raiz("$pasta/migracoes/*.php")) ?: [] as $arquivo) {
                $lista["$modulo/" . basename($arquivo, '.php')] = $arquivo;
            }
        }

        return $lista;
    }
}
