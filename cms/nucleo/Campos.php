<?php

declare(strict_types=1);

namespace Cms;

/**
 * Lê e confere os campos descritos no modulo.php. O formulário envia f[campo] ou, nos traduzíveis, f[campo][idioma].
 *
 * Tipos: texto, texto_longo, url, email, telefone, rede (com base, o começo do endereço), imagem, imagens, data, hora,
 * escolha (com opcoes: valor => texto), sim_nao.
 * Opções: rotulo, ajuda, obrigatorio, max (letras ou fotos), traduzir, padrao.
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
            if ($campo['tipo'] === 'imagens') {
                $dados[$nome] = self::acrescentar($dados[$nome], is_array($arquivo['error'] ?? null) ? $arquivo : [], $campo);
            }
            if (!empty($campo['obrigatorio']) && !self::preenchido($dados[$nome], $campo)) {
                throw new Aviso(t('erro.obrigatorio', $campo['rotulo']));
            }
            $valor = (string) $dados[$nome];
            $certo = $valor === '' || match ($campo['tipo']) {
                'url' => self::linkSeguro($valor),
                'rede' => self::linkSeguro($valor) && filter_var($valor, FILTER_VALIDATE_URL) !== false,
                'email' => filter_var($valor, FILTER_VALIDATE_EMAIL) !== false,
                'telefone' => preg_match('/^\+?[\d\s().\/-]+$/D', $valor) && strlen((string) preg_replace('/\D/', '', $valor)) >= 8,
                default => true,
            };
            if (!$certo) {
                throw new Aviso($campo['tipo'] === 'email' ? t('erro.email') : t('erro.' . $campo['tipo'], $campo['rotulo']));
            }
        }
        if ($modulo['algum'] && !array_filter($modulo['algum'], static fn (string $nome): bool => self::preenchido($dados[$nome], $modulo['campos'][$nome]))) {
            $rotulos = array_map(static fn (string $nome): string => $modulo['campos'][$nome]['rotulo'], $modulo['algum']);
            throw new Aviso(t('erro.algum', implode(', ', $rotulos)));
        }
        [$inicio, $fim] = $modulo['datas'] ?: ['', ''];
        if ($fim && !empty($dados[$fim]) && $dados[$fim] < $dados[$inicio]) {
            throw new Aviso(t('erro.datas'));
        }
        if (!empty($dados['de']) && !empty($dados['ate']) && $dados['de'] > $dados['ate']) {
            throw new Aviso(t('erro.periodo'));
        }

        return $dados;
    }

    /** @param array<string, mixed> $campo */
    private static function preenchido(mixed $valor, array $campo): bool
    {
        return !empty($campo['traduzir']) ? Idiomas::texto($valor, Idiomas::padrao()) !== '' : !in_array($valor, ['', null], true);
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
            $dados[$nome] = match (true) {
                $campo['tipo'] === 'imagens' => self::fotos(is_array($valor) ? $valor : [], $atual[$nome] ?? null),
                !empty($campo['traduzir']) => Idiomas::juntar(array_map(static fn (mixed $texto): string => self::texto($texto, $campo), is_array($valor) ? $valor : []), $atual[$nome] ?? null),
                default => self::valor($valor, $campo),
            };
        }

        return $dados;
    }

    /**
     * Lê um campo de várias fotos.
     *
     * @return list<array{id: int, legenda: string}> a legenda vem com todos os idiomas: veja Idiomas
     */
    public static function abrirFotos(?string $guardado): array
    {
        return $guardado ? json_decode($guardado, true, 512, JSON_THROW_ON_ERROR) : [];
    }

    /** @param list<array{id: int, legenda: string}> $fotos */
    private static function guardarFotos(array $fotos): string
    {
        return $fotos ? json_encode($fotos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) : '';
    }

    /**
     * As fotos que vieram no formulário, na ordem em que estão nele.
     *
     * @param array<mixed> $enviadas
     */
    private static function fotos(array $enviadas, ?string $atual): string
    {
        $legendas = array_column(self::abrirFotos($atual), 'legenda', 'id');
        $ids = array_map(static fn (mixed $foto): int => is_array($foto) && is_string($foto['id'] ?? null) ? (int) $foto['id'] : 0, $enviadas);
        $existem = array_column(Banco::buscar('cms_imagens', ['id' => array_unique($ids)]), 'id', 'id');
        $fotos = [];
        foreach ($enviadas as $chave => $foto) {
            $id = $ids[$chave];
            if (!isset($existem[$id]) || isset($fotos[$id]) || !empty($foto['tirar'])) {
                continue;
            }
            $textos = array_map(static fn (mixed $texto): string => self::texto($texto, ['tipo' => 'texto', 'max' => 160]), is_array($foto['legenda'] ?? null) ? $foto['legenda'] : []);
            $fotos[$id] = ['id' => $id, 'legenda' => Idiomas::juntar($textos, $legendas[$id] ?? null)];
        }

        return self::guardarFotos(array_values($fotos));
    }

    /**
     * Confere o limite e soma as fotos enviadas junto com o formulário, que é como chegam sem JavaScript.
     *
     * @param array<string, mixed> $arquivos
     * @param array<string, mixed> $campo
     */
    private static function acrescentar(string $guardado, array $arquivos, array $campo): string
    {
        $fotos = self::abrirFotos($guardado);
        $novos = array_filter($arquivos['error'] ?? [], static fn (int $erro): bool => $erro !== UPLOAD_ERR_NO_FILE);
        if (count($fotos) + count($novos) > ($campo['max'] ?? 100)) {
            throw new Aviso(t('erro.fotos_demais', $campo['max'] ?? 100));
        }
        foreach (array_keys($novos) as $i) {
            $arquivo = array_map(static fn (array $valores): mixed => $valores[$i] ?? null, $arquivos);
            $fotos[] = ['id' => Imagens::receber($arquivo), 'legenda' => '{}'];
        }

        return self::guardarFotos($fotos);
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
            'hora' => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D', $texto) ? $texto : null,
            'escolha' => (string) (isset($campo['opcoes'][$texto]) ? $texto : $campo['padrao'] ?? array_key_first($campo['opcoes'])),
            'rede' => self::rede($texto, (string) $campo['base']),
            default => $texto,
        };
    }

    /** Endereço do perfil: aceita "@nome", "nome" ou o endereço, com ou sem https://. */
    private static function rede(string $texto, string $base): string
    {
        return match (true) {
            $texto === '', (bool) preg_match('/^https?:\/\//i', $texto) => $texto,
            (bool) preg_match('/^@?[\w.-]+$/D', $texto) => $base . ltrim($texto, '@'),
            default => "https://$texto",
        };
    }

    /** @param array<string, mixed> $campo */
    private static function texto(mixed $valor, array $campo): string
    {
        $limite = $campo['max'] ?? ($campo['tipo'] === 'texto_longo' ? 5000 : 190);

        return is_string($valor) ? mb_substr(trim(str_replace("\r\n", "\n", mb_scrub($valor))), 0, $limite) : '';
    }
}
