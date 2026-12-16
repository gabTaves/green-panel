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
            $feitas = array_column(Banco::buscar('cms_migracoes'), 'nome');
            $novas = [];
            foreach (self::arquivos() as $nome => $arquivo) {
                if (in_array($nome, $feitas, true)) {
                    continue;
                }
                (require $arquivo)();
                Banco::inserir('cms_migracoes', ['nome' => $nome, 'aplicada_em' => agora()]);
                $novas[] = $nome;
            }

            return $novas;
        } finally {
            flock($trava, LOCK_UN);
            fclose($trava);
        }
    }

    /** @return array<string, string> nome => arquivo */
    private static function arquivos(): array
    {
        $lista = [];
        foreach (glob(Config::raiz('cms/nucleo/migracoes/*.php')) ?: [] as $arquivo) {
            $lista['nucleo/' . basename($arquivo, '.php')] = $arquivo;
        }
        foreach (glob(Config::raiz('cms/modulos/*/migracoes/*.php')) ?: [] as $arquivo) {
            $lista[basename(dirname($arquivo, 2)) . '/' . basename($arquivo, '.php')] = $arquivo;
        }

        return $lista;
    }
}
