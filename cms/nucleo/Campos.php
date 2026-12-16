<?php

declare(strict_types=1);

namespace Cms;

/**
 * Lê e confere os campos descritos no modulo.php. O formulário envia f[campo] ou, nos traduzíveis, f[campo][idioma].
 *
 * Tipos: texto, texto_longo, url, imagem, data, sim_nao.
 * Opções: rotulo, ajuda, obrigatorio, max (letras), traduzir, padrao.
 * Na imagem, tela => 'celular' muda a prévia para esse tamanho quando a foto é enviada.
 */
final class Campos
{
    /**
     * Valores enviados, prontos para gravar. Com erro, lança Aviso.
     *
     * @param array<string, mixed> $modulo
     * @param array<string, mixed> $atual
     * @return array<string, mixed>
     */
    public static function receber(array $modulo, array $atual): array
    {
        $dados = self::enviados($modulo, $atual);
        foreach ($modulo['campos'] as $nome => $campo) {
            $arquivo = $_FILES["arquivo_$nome"] ?? null;
            if ($campo['tipo'] === 'imagem' && $arquivo && $arquivo['error'] !== UPLOAD_ERR_NO_FILE) {
                $dados[$nome] = Imagens::receber($arquivo);
            }
            $vazio = !empty($campo['traduzir']) ? Idiomas::texto($dados[$nome], Idiomas::padrao()) === '' : in_array($dados[$nome], ['', null], true);
            if (!empty($campo['obrigatorio']) && $vazio) {
                throw new Aviso(t('erro.obrigatorio', $campo['rotulo']));
            }
            if ($campo['tipo'] === 'url' && !self::linkSeguro((string) $dados[$nome])) {
                throw new Aviso(t('erro.url', $campo['rotulo']));
            }
        }
        if (!empty($dados['de']) && !empty($dados['ate']) && $dados['de'] > $dados['ate']) {
            throw new Aviso(t('erro.periodo'));
        }

        return $dados;
    }

    /**
     * O mesmo, sem conferir: para a prévia e para devolver o formulário com erro.
     *
     * @param array<string, mixed> $modulo
     * @param array<string, mixed> $atual
     * @return array<string, mixed>
     */
    public static function enviados(array $modulo, array $atual): array
    {
        $enviado = is_array($_POST['f'] ?? null) ? $_POST['f'] : [];
        $dados = [];
        foreach ($modulo['campos'] as $nome => $campo) {
            $valor = $enviado[$nome] ?? '';
            $dados[$nome] = !empty($campo['traduzir'])
                ? Idiomas::juntar(array_map(static fn (mixed $texto): string => self::texto($texto, $campo), is_array($valor) ? $valor : []), $atual[$nome] ?? null)
                : self::valor($valor, $campo);
        }

        return $dados;
    }

    /**
     * Um item novo, com os valores iniciais.
     *
     * @param array<string, mixed> $modulo
     * @return array<string, mixed>
     */
    public static function vazio(array $modulo): array
    {
        return array_map(static fn (array $campo): mixed => $campo['padrao'] ?? null, $modulo['campos'])
            + ['id' => 0, 'versao' => 0, 'publicado' => 0, 'remover' => 0, 'pendente' => true];
    }

    /** Endereço que pode ir num link: página do site, #parte, http, https, mailto ou tel. Nunca javascript:. */
    public static function linkSeguro(string $link): bool
    {
        return !preg_match('/[\x00-\x20\\\\]/', $link)
            && (!preg_match('/^[^\/?#]*:/', $link) || (bool) preg_match('/^(https?:\/\/|mailto:|tel:)/i', $link));
    }

    /** @param array<string, mixed> $campo */
    private static function valor(mixed $valor, array $campo): string|int|null
    {
        $texto = self::texto($valor, $campo);

        return match ($campo['tipo']) {
            'sim_nao' => $texto === '1' ? 1 : 0,
            'imagem' => ctype_digit($texto) && Banco::um('cms_imagens', ['id' => (int) $texto]) ? (int) $texto : null,
            'data' => ($data = \DateTime::createFromFormat('!Y-m-d', $texto)) && $data->format('Y-m-d') === $texto ? $texto : null,
            default => $texto,
        };
    }

    /** @param array<string, mixed> $campo */
    private static function texto(mixed $valor, array $campo): string
    {
        $limite = $campo['max'] ?? ($campo['tipo'] === 'texto_longo' ? 5000 : 190);

        return is_string($valor) ? mb_substr(trim(str_replace("\r\n", "\n", mb_scrub($valor))), 0, $limite) : '';
    }
}
