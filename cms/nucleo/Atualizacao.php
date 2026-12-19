<?php

declare(strict_types=1);

namespace Cms;

/**
 * Deixa o banco na versão do código. Roda a cada abertura do painel, porque é assim que uma versão nova, enviada por
 * FTP, chega às tabelas:
 *
 *   1. se há migração pendente, faz antes uma cópia própria do banco (Copias::antesDeAtualizar());
 *   2. aplica as migrações;
 *   3. quando a versão do código não é a guardada no banco, anota no Registro "de 0.17.1 para 0.18.0".
 */
final class Atualizacao
{
    /** A versão que mudou as tabelas pela última vez, guardada em cms_ajustes. */
    private const AJUSTE = 'versao_do_painel';

    public static function atualizarBanco(): void
    {
        $bancoNovo = !Banco::tabelas(); // na instalação, não há o que copiar nem de que versão veio
        if (Migracoes::pendentes()) {
            if (!$bancoNovo) {
                Copias::antesDeAtualizar();
            }
            Migracoes::aplicar();
        }
        self::anotarVersao($bancoNovo);
    }

    /** A versão guardada no banco. Vazia num site que veio de antes da 0.18.0, quando ela ainda não era guardada. */
    public static function versaoGuardada(): string
    {
        $ajuste = Banco::um('cms_ajustes', ['nome' => self::AJUSTE]);

        return (string) ($ajuste['valor'] ?? '');
    }

    private static function anotarVersao(bool $bancoNovo): void
    {
        $guardada = self::versaoGuardada();
        if ($guardada === Config::VERSAO) {
            return;
        }
        Banco::transacao(static function () use ($guardada, $bancoNovo): void {
            if (!$bancoNovo) {
                $versoes = ['de' => $guardada, 'para' => Config::VERSAO];
                Registro::anotar('atualizou', 'cms_ajustes', 0, null, $versoes);
            }
            Banco::apagar('cms_ajustes', ['nome' => self::AJUSTE]);
            Banco::inserir('cms_ajustes', ['nome' => self::AJUSTE, 'valor' => Config::VERSAO]);
        });
    }
}
