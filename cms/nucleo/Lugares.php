<?php

declare(strict_types=1);

namespace Cms;

/**
 * Onde fica o que é do site e o que é do painel. Desde a 0.20.0, cms/ é só do painel e é trocada inteira numa
 * atualização; o que é do site fica em inc/painel/:
 *
 *   inc/painel/config.php      as escolhas do site (antes, cms/config.php)
 *   inc/painel/modulos/<nome>/ os módulos do site. Com o nome de um padrão, vale no lugar dele
 *   inc/painel/blocos/<nome>.php o HTML de cms('<nome>'), no lugar do exemplo de cms/exemplos/ (só sem o Alicerce)
 *
 * Um site de antes da 0.20.0 ainda funciona: o painel lê cms/config.php e os módulos próprios em cms/modulos/, e a
 * tela Módulos avisa o administrador (veja antigos()). O npm run painel do Alicerce muda tudo de lugar.
 */
final class Lugares
{
    public const DO_SITE = 'inc/painel';
    public const CONFIG_ANTIGO = 'cms/config.php';
    /** Os valores de um site novo, que o npm run painel copia para inc/painel/config.php. */
    public const MODELO_DO_CONFIG = 'cms/config.exemplo.php';

    /** O config.php que vale: o do site, o antigo ou, sem nenhum, o modelo. Caminho a partir da raiz. */
    public static function config(): string
    {
        $candidatos = [self::DO_SITE . '/config.php', self::CONFIG_ANTIGO, self::MODELO_DO_CONFIG];
        foreach ($candidatos as $caminho) {
            if (is_file(Config::raiz($caminho))) {
                return $caminho;
            }
        }

        return '';
    }

    /** A pasta de um módulo: a do site, se ele tiver uma com esse nome, ou a de cms/modulos/. */
    public static function pastaDoModulo(string $slug): string
    {
        $doSite = self::DO_SITE . '/modulos/' . basename($slug);

        return is_dir(Config::raiz($doSite)) ? $doSite : 'cms/modulos/' . basename($slug);
    }

    /**
     * O HTML do bloco de um módulo, para cms('banner'), na ordem: o do site (inc/painel/blocos/banner.php), o
     * site.php da pasta do módulo, que é como os módulos do site trazem o deles, e o exemplo de cms/exemplos/, nos
     * módulos padrão. Um site feito com o Alicerce não usa nenhum: lá, o bloco fica em inc/blocos/.
     * Vazio quando o módulo não tem bloco.
     */
    public static function bloco(string $slug): string
    {
        $candidatos = [
            self::DO_SITE . '/blocos/' . basename($slug) . '.php',
            self::pastaDoModulo($slug) . '/site.php',
            'cms/exemplos/' . basename($slug) . '.php',
        ];
        foreach ($candidatos as $caminho) {
            if (is_file(Config::raiz($caminho))) {
                return $caminho;
            }
        }

        return '';
    }

    /** @return list<string> os nomes de todos os módulos, padrão e do site, em ordem de nome */
    public static function modulos(): array
    {
        $pastas = [
            ...(glob(Config::raiz('cms/modulos/*'), GLOB_ONLYDIR) ?: []),
            ...(glob(Config::raiz(self::DO_SITE . '/modulos/*'), GLOB_ONLYDIR) ?: []),
        ];
        $nomes = array_values(array_unique(array_map('basename', $pastas)));
        sort($nomes);

        return $nomes;
    }

    /**
     * O que um site de antes da 0.20.0 ainda tem dentro de cms/: o config.php e os módulos que não vieram com o
     * painel. Vazio, está tudo no lugar.
     *
     * @return list<string> caminhos a partir da raiz
     */
    public static function antigos(): array
    {
        $antigos = is_file(Config::raiz(self::CONFIG_ANTIGO)) ? [self::CONFIG_ANTIGO] : [];
        $doPainel = Versao::modulosDoPainel();
        if ($doPainel === null) {
            return $antigos; // sem o cms/versao.json, não dá para saber quais vieram com o painel
        }
        foreach (glob(Config::raiz('cms/modulos/*'), GLOB_ONLYDIR) ?: [] as $pasta) {
            if (!in_array(basename($pasta), $doPainel, true)) {
                $antigos[] = 'cms/modulos/' . basename($pasta);
            }
        }

        return $antigos;
    }
}
