<?php

declare(strict_types=1);

namespace Cms;

/**
 * Lê e confere os campos descritos no modulo.php. O formulário envia f[campo] ou, nos traduzíveis, f[campo][idioma].
 *
 * Tipos: texto, texto_longo, url, email, telefone, mapa, rede (com base, o começo do endereço), imagem, imagens,
 * data, hora, escolha (com opcoes: valor => texto), sim_nao.
 * Opções: rotulo, ajuda, obrigatorio, max (letras ou fotos), traduzir, padrao e pagina, a que a prévia abre quando a
 * pessoa clica no campo. Sem ela, vale a do módulo, em cms/config.php.
 * Na imagem, tela => 'celular' muda a prévia para esse tamanho quando a foto é enviada.
 *
 * Para criar um tipo novo:
 *   1. acrescente o nome na lista acima
 *   2. valor() prepara o que a pessoa digitou, e valido() confere
 *   3. cms/admin/telas/campos/ mostra no formulário. Se for um <input> comum, basta Formulario::TIPO_DO_INPUT
 *   4. Site::pronto() prepara para o site, se não for um texto
 *   5. se a pessoa envia um arquivo, entra também em Formulario::COM_ARQUIVO
 */
final class Campos
{
    /** Os tipos de campo. Um tipo novo entra aqui primeiro: veja os passos acima. */
    public const TIPOS = [
        'texto', 'texto_longo', 'url', 'email', 'telefone', 'mapa', 'rede',
        'imagem', 'imagens', 'data', 'hora', 'escolha', 'sim_nao',
    ];

    /** O que um campo pode dizer além do tipo. */
    public const OPCOES = [
        'rotulo', 'tipo', 'ajuda', 'obrigatorio', 'max', 'traduzir', 'padrao', 'pagina', 'base', 'opcoes', 'tela',
    ];

    /** Quantas letras cabem em cada tipo, quando o campo não diz. */
    private const LIMITES = ['texto_longo' => 5000, 'mapa' => 2000];
    private const LIMITE_COMUM = 190;

    /**
     * Valores enviados, conferidos e prontos para gravar. Com erro, lança Aviso.
     *
     * @param array<string, mixed> $modulo
     * @param array<string, mixed> $atual o item antes da mudança
     * @return array<string, mixed>
     */
    public static function receber(array $modulo, array $atual): array
    {
        $dados = self::enviados($modulo, $atual);
        foreach ($modulo['campos'] as $nome => $campo) {
            $dados[$nome] = self::comArquivos($dados[$nome], $campo, $_FILES["arquivo_$nome"] ?? []);
            self::conferirCampo($dados[$nome], $campo);
        }
        self::conferirConjunto($modulo, $dados);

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
        $formulario = is_array($_POST['f'] ?? null) ? $_POST['f'] : [];
        $dados = [];
        foreach ($modulo['campos'] as $nome => $campo) {
            $enviado = $formulario[$nome] ?? '';
            $antes = $atual[$nome] ?? null;
            $dados[$nome] = match (true) {
                $campo['tipo'] === 'imagens' => Fotos::doFormulario($enviado, $antes),
                !empty($campo['traduzir']) => self::traduzido($enviado, $campo, $antes),
                default => self::valor(self::limpar($enviado, self::limite($campo)), $campo),
            };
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
        $valores = array_map(static fn (array $campo): mixed => $campo['padrao'] ?? null, $modulo['campos']);

        return $valores + ['id' => 0, 'versao' => 0, 'publicado' => 0, 'remover' => 0, 'pendente' => true];
    }

    /**
     * Quantas letras o campo aceita.
     *
     * @param array<string, mixed> $campo
     */
    public static function limite(array $campo): int
    {
        return $campo['max'] ?? self::LIMITES[$campo['tipo']] ?? self::LIMITE_COMUM;
    }

    /** Um texto enviado, sem espaços nas pontas, com quebras de linha simples e no tamanho certo. */
    public static function limpar(mixed $valor, int $limite): string
    {
        $texto = str_replace("\r\n", "\n", mb_scrub(textoOuVazio($valor)));

        return mb_substr(trim($texto), 0, $limite);
    }

    /** Endereço que pode ir num link: página do site, #parte, http, https, mailto ou tel. Nunca javascript:. */
    public static function linkSeguro(string $link): bool
    {
        $temEspacoOuBarraInvertida = preg_match('/[\x00-\x20\\\\]/', $link);
        $temProtocolo = preg_match('/^[^\/?#]*:/', $link);
        $protocoloAceito = preg_match('/^(https?:\/\/|mailto:|tel:)/i', $link);

        return !$temEspacoOuBarraInvertida && (!$temProtocolo || $protocoloAceito);
    }

    /**
     * Guarda os arquivos que vieram junto com o formulário. Sem arquivo, o valor continua como estava.
     *
     * @param array<string, mixed> $campo
     * @param array<string, mixed> $arquivo
     */
    private static function comArquivos(mixed $valor, array $campo, array $arquivo): mixed
    {
        if ($campo['tipo'] === 'imagens') {
            return Fotos::acrescentar($valor, $arquivo, $campo['max'] ?? Fotos::MAXIMO);
        }
        $enviou = ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

        return $campo['tipo'] === 'imagem' && $enviou ? Imagens::receber($arquivo) : $valor;
    }

    /** @param array<string, mixed> $campo */
    private static function conferirCampo(mixed $valor, array $campo): void
    {
        if (!empty($campo['obrigatorio']) && !self::preenchido($valor, $campo)) {
            throw new Aviso(t('erro.obrigatorio', $campo['rotulo']));
        }
        if ($campo['tipo'] === 'mapa') {
            Mapa::guardar($valor); // o aviso diz qual é o problema com o link
        }
        if ((string) $valor !== '' && !self::valido((string) $valor, $campo['tipo'])) {
            $mensagem = $campo['tipo'] === 'email' ? t('erro.email') : t("erro.{$campo['tipo']}", $campo['rotulo']);
            throw new Aviso($mensagem);
        }
    }

    private static function valido(string $valor, string $tipo): bool
    {
        return match ($tipo) {
            'url' => self::linkSeguro($valor),
            'rede' => self::linkSeguro($valor) && filter_var($valor, FILTER_VALIDATE_URL) !== false,
            'email' => filter_var($valor, FILTER_VALIDATE_EMAIL) !== false,
            'telefone' => self::telefoneValido($valor),
            default => true,
        };
    }

    private static function telefoneValido(string $valor): bool
    {
        $soSimbolosDeTelefone = preg_match('/^\+?[\d\s().\/-]+$/D', $valor);
        $numeros = (string) preg_replace('/\D/', '', $valor);

        return $soSimbolosDeTelefone && strlen($numeros) >= 8;
    }

    /**
     * Regras que dependem de mais de um campo.
     *
     * @param array<string, mixed> $modulo
     * @param array<string, mixed> $dados
     */
    private static function conferirConjunto(array $modulo, array $dados): void
    {
        self::exigirAlgum($modulo, $dados);

        $fimAntesDoComeco = static fn (?string $inicio, ?string $fim): bool => $inicio && $fim && $fim < $inicio;
        if ($modulo['datas']) {
            [$inicio, $fim] = $modulo['datas'];
            if ($fimAntesDoComeco($dados[$inicio], $dados[$fim])) {
                throw new Aviso(t('erro.datas'));
            }
        }
        if ($fimAntesDoComeco($dados['de'] ?? null, $dados['ate'] ?? null)) {
            throw new Aviso(t('erro.periodo'));
        }
    }

    /**
     * @param array<string, mixed> $modulo
     * @param array<string, mixed> $dados
     */
    private static function exigirAlgum(array $modulo, array $dados): void
    {
        $rotulos = [];
        foreach ($modulo['algum'] as $nome) {
            $campo = $modulo['campos'][$nome];
            if (self::preenchido($dados[$nome], $campo)) {
                return;
            }
            $rotulos[] = $campo['rotulo'];
        }
        if ($rotulos) {
            throw new Aviso(t('erro.algum', implode(', ', $rotulos)));
        }
    }

    /** @param array<string, mixed> $campo */
    private static function preenchido(mixed $valor, array $campo): bool
    {
        if (!empty($campo['traduzir'])) {
            return Idiomas::texto($valor, Idiomas::padrao()) !== '';
        }

        return $valor !== '' && $valor !== null;
    }

    /** @param array<string, mixed> $campo */
    private static function traduzido(mixed $enviado, array $campo, ?string $antes): string
    {
        $limite = self::limite($campo);
        $textos = array_map(
            static fn (mixed $texto): string => self::limpar($texto, $limite),
            is_array($enviado) ? $enviado : []
        );

        return Idiomas::juntar($textos, $antes);
    }

    /**
     * Passa o texto enviado para a forma em que o banco guarda. Valor impossível vira null ou o padrão.
     *
     * @param array<string, mixed> $campo
     */
    private static function valor(string $texto, array $campo): string|int|null
    {
        return match ($campo['tipo']) {
            'sim_nao' => $texto === '1' ? 1 : 0,
            'imagem' => self::imagem($texto),
            'data' => self::data($texto),
            'hora' => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D', $texto) ? $texto : null,
            'escolha' => self::escolha($texto, $campo),
            'rede' => self::rede($texto, $campo['base']),
            'mapa' => self::mapa($texto),
            default => $texto,
        };
    }

    private static function imagem(string $id): ?int
    {
        $existe = ctype_digit($id) && Banco::um('cms_imagens', ['id' => (int) $id]);

        return $existe ? (int) $id : null;
    }

    private static function data(string $texto): ?string
    {
        $data = \DateTime::createFromFormat('!Y-m-d', $texto);

        // 2027-02-31 viraria 3 de março: comparar recusa dias que não existem
        return $data && $data->format('Y-m-d') === $texto ? $texto : null;
    }

    /** @param array<string, mixed> $campo */
    private static function escolha(string $texto, array $campo): string
    {
        $padrao = $campo['padrao'] ?? array_key_first($campo['opcoes']);

        return (string) (isset($campo['opcoes'][$texto]) ? $texto : $padrao);
    }

    /** Endereço do perfil: aceita "@nome", "nome" ou o endereço, com ou sem https://. */
    private static function rede(string $texto, string $base): string
    {
        $completo = preg_match('/^https?:\/\//i', $texto);
        $soNome = preg_match('/^@?[\w.-]+$/D', $texto);

        return match (true) {
            $texto === '', (bool) $completo => $texto,
            (bool) $soNome => $base . ltrim($texto, '@'),
            default => "https://$texto",
        };
    }

    /** Um link que não serve volta como foi colado, para a pessoa corrigir. */
    private static function mapa(string $texto): string
    {
        try {
            return Mapa::guardar($texto);
        } catch (Aviso) {
            return $texto;
        }
    }
}
