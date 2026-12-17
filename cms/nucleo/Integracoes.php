<?php

declare(strict_types=1);

namespace Cms;

/**
 * Serviços de fora que o site carrega: Google Analytics, Tag Manager ou Ads, Pixel da Meta, a confirmação do
 * Search Console e trechos de código para o começo do <head> e o fim do <body>. O administrador preenche em
 * Integrações, e fica na tabela cms_ajustes. O site lê com cmsIntegracoes(), de cms/site.php.
 */
final class Integracoes
{
    /** nome => quantas letras cabem */
    public const LIMITES = [
        'google' => 30,
        'pixel' => 30,
        'verificacao' => 300,
        'trecho_head' => 20000,
        'trecho_fim' => 20000,
    ];

    /** Os códigos de um serviço. Os trechos aceitam qualquer coisa: só o administrador muda. */
    private const FORMATOS = [
        'google' => '/^(G|GTM|AW)-[A-Z0-9]{4,20}$/',
        'pixel' => '/^\d{5,20}$/',
        'verificacao' => '/^[\w-]{10,100}$/',
    ];

    /** @return array<string, string> como estão guardados */
    public static function salvos(): array
    {
        $salvos = array_fill_keys(array_keys(self::LIMITES), '');
        foreach (Banco::buscar('cms_ajustes') as $linha) {
            if (array_key_exists($linha['nome'], $salvos)) {
                $salvos[$linha['nome']] = (string) $linha['valor'];
            }
        }

        return $salvos;
    }

    /** @return array<string, string> para o site: um código fora do formato vem vazio */
    public static function doSite(): array
    {
        $salvos = self::salvos();
        foreach (self::FORMATOS as $nome => $formato) {
            $salvos[$nome] = preg_match($formato, $salvos[$nome]) ? $salvos[$nome] : '';
        }

        return $salvos;
    }

    /**
     * Confere e guarda. Vazio desliga. Fora do formato, lança Aviso e não guarda nada.
     *
     * @param array<string, string> $valores
     */
    public static function salvar(array $valores): void
    {
        $limpos = [];
        foreach (self::LIMITES as $nome => $limite) {
            $limpos[$nome] = self::limpar($nome, $valores[$nome] ?? '');
            $formato = self::FORMATOS[$nome] ?? null;
            if ($formato && $limpos[$nome] !== '' && !preg_match($formato, $limpos[$nome])) {
                throw new Aviso(t('erro.integracao', t("campo.$nome")));
            }
        }
        Banco::transacao(static function () use ($limpos): void {
            foreach ($limpos as $nome => $valor) {
                Banco::apagar('cms_ajustes', ['nome' => $nome]);
                Banco::inserir('cms_ajustes', ['nome' => $nome, 'valor' => $valor]);
            }
        });
    }

    /** Aceita o que a pessoa copia da página do serviço, como a etiqueta inteira do Search Console. */
    private static function limpar(string $nome, string $valor): string
    {
        if (str_starts_with($nome, 'trecho_')) {
            return trim(str_replace("\r\n", "\n", $valor));
        }
        $valor = trim($valor);
        if ($nome === 'verificacao' && preg_match('/content=["\']([^"\']+)/', $valor, $achado)) {
            return $achado[1];
        }

        return $nome === 'google' ? strtoupper($valor) : $valor;
    }
}
