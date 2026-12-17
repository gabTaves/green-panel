<?php

declare(strict_types=1);

namespace Cms;

/**
 * Códigos de serviços de fora que o site carrega: Google Analytics ou Tag Manager, Pixel da Meta e a
 * confirmação de dono do site no Google Search Console. O administrador preenche em Integrações.
 * O site lê com cmsIntegracoes(), de cms/site.php.
 */
final class Integracoes
{
    /** nome no mail/.env => como o código precisa ser */
    private const FORMATOS = [
        'CMS_GOOGLE' => '/^(G|GTM|AW)-[A-Z0-9]{4,20}$/',
        'CMS_PIXEL' => '/^\d{5,20}$/',
        'CMS_GOOGLE_VERIFICACAO' => '/^[\w-]{10,100}$/',
    ];

    public const CAMPOS = ['CMS_GOOGLE', 'CMS_PIXEL', 'CMS_GOOGLE_VERIFICACAO'];

    /** @return array{google: string, pixel: string, verificacao: string} só os códigos em formato certo */
    public static function doSite(): array
    {
        $codigo = static function (string $nome): string {
            $valor = Config::ler($nome);

            return preg_match(self::FORMATOS[$nome], $valor) ? $valor : '';
        };

        return [
            'google' => $codigo('CMS_GOOGLE'),
            'pixel' => $codigo('CMS_PIXEL'),
            'verificacao' => $codigo('CMS_GOOGLE_VERIFICACAO'),
        ];
    }

    /** O valor limpo, pronto para gravar. Vazio vale: desliga a integração. Fora do formato, lança Aviso. */
    public static function conferir(string $nome, string $valor): string
    {
        $valor = self::limpar($nome, $valor);
        if ($valor !== '' && !preg_match(self::FORMATOS[$nome], $valor)) {
            throw new Aviso(t('erro.integracao', t("campo.$nome")));
        }

        return $valor;
    }

    /** Aceita o que a pessoa copia da página do serviço, como a etiqueta inteira do Search Console. */
    private static function limpar(string $nome, string $valor): string
    {
        $valor = trim($valor);
        if ($nome === 'CMS_GOOGLE_VERIFICACAO' && preg_match('/content=["\']([^"\']+)/', $valor, $achado)) {
            return $achado[1];
        }

        return $nome === 'CMS_GOOGLE' ? strtoupper($valor) : $valor;
    }
}
