<?php

declare(strict_types=1);

namespace Cms;

/** Quem alterou o quê e quando, com o conteúdo de antes e de depois. Guarda também quem entrou no painel. */
final class Registro
{
    private const NUNCA_GUARDAR = ['senha', 'sessao', 'codigo'];

    private const ACESSOS = ['entrou', 'errou_senha', 'errou_email'];
    private const DIAS_DOS_ACESSOS = 180; // guardam o IP, que é dado pessoal
    private const DIAS_DAS_MUDANCAS = 365;

    private const LETRAS_DO_NOME = 60;

    /**
     * @param array<string, mixed>|null $antes
     * @param array<string, mixed>|null $depois
     */
    public static function anotar(
        string $acao,
        string $tabela,
        int $itemId,
        ?array $antes = null,
        ?array $depois = null
    ): void {
        $usuario = Sessao::usuario();
        Banco::inserir('cms_registro', [
            'usuario_id' => $usuario ? (int) $usuario['id'] : null,
            'usuario' => $usuario['nome'] ?? '',
            'acao' => $acao,
            'tabela' => $tabela,
            'item_id' => $itemId,
            'antes' => self::json($antes),
            'depois' => self::json($depois),
            'criado_em' => agora(),
        ]);
    }

    /** Chame depois de Sessao::entrar(), que define quem é. */
    public static function anotarEntrada(): void
    {
        self::anotar('entrou', 'cms_usuarios', (int) Sessao::usuario()['id'], null, ['ip' => self::ip()]);
    }

    /**
     * O e-mail digitado não é guardado: às vezes a pessoa digita a senha nesse campo.
     *
     * @param array<string, mixed>|null $usuario o dono da conta, se ela existe
     */
    public static function anotarErroDeLogin(?array $usuario): void
    {
        $acao = $usuario ? 'errou_senha' : 'errou_email';
        $dados = ['ip' => self::ip(), 'conta' => $usuario['nome'] ?? ''];
        self::anotar($acao, 'cms_usuarios', (int) ($usuario['id'] ?? 0), null, $dados);
    }

    /**
     * O que aconteceu, em uma frase.
     *
     * @param array<string, mixed> $registro
     */
    public static function frase(array $registro): string
    {
        if ($registro['acao'] === 'atualizou') {
            return self::fraseDaAtualizacao($registro);
        }
        $acao = t('acao.' . $registro['acao']);
        if (self::deAcesso($registro)) {
            $dados = deJson($registro['depois']) + ['conta' => ''];

            return strtr($acao, ['{conta}' => $dados['conta'], '{ip}' => $dados['ip']]);
        }
        $onde = Modulos::nomeDaTabela($registro['tabela']);
        $nome = self::nomeDoItem($registro);
        $numero = (int) $registro['item_id']; // 0 quando a mudança foi no módulo inteiro
        $temUmSo = Modulos::daTabela($registro['tabela'])['unico'] ?? false;

        return match (true) {
            $nome !== '' => t('texto.registro_nome', $acao, $nome, $onde),
            $numero === 0 || $temUmSo => t('texto.registro_modulo', $acao, $onde),
            default => t('texto.registro', $acao, $onde, $numero),
        };
    }

    /** @param array<string, mixed> $registro */
    public static function quem(array $registro): string
    {
        return $registro['usuario'] ?: t(self::deAcesso($registro) ? 'texto.desconhecido' : 'texto.sistema');
    }

    /** Apaga o que é antigo. Roda uma vez por dia, depois da cópia do banco. */
    public static function limpar(): void
    {
        $dia = 86400;
        Banco::apagar('cms_registro', ['criado_em <' => agora(-self::DIAS_DAS_MUDANCAS * $dia)]);
        foreach (self::ACESSOS as $acao) {
            Banco::apagar('cms_registro', ['acao' => $acao, 'criado_em <' => agora(-self::DIAS_DOS_ACESSOS * $dia)]);
        }
    }

    /**
     * "Painel atualizado de 0.17.1 para 0.18.0". Um site de antes da 0.18.0 não guardava a versão: fica só a nova.
     *
     * @param array<string, mixed> $registro
     */
    private static function fraseDaAtualizacao(array $registro): string
    {
        $versoes = deJson($registro['depois']) + ['de' => '', 'para' => ''];
        if ($versoes['de'] === '') {
            return t('texto.atualizou_para', $versoes['para']);
        }

        return t('acao.atualizou', $versoes['de'], $versoes['para']);
    }

    /**
     * O nome que o item tinha na hora da mudança. Vazio quando não dá para saber ou quando o módulo tem um item só.
     *
     * @param array<string, mixed> $registro
     */
    private static function nomeDoItem(array $registro): string
    {
        $dados = deJson($registro['depois']) ?: deJson($registro['antes']);
        $modulo = Modulos::daTabela($registro['tabela']);
        if ($registro['tabela'] === 'cms_usuarios') {
            $nome = (string) ($dados['nome'] ?? '');
        } elseif ($dados && $modulo && !$modulo['unico']) {
            $nome = ItensDoModulo::nomeDoItem($modulo, $dados);
        } else {
            return '';
        }

        return mb_strimwidth(str_replace("\n", ' ', $nome), 0, self::LETRAS_DO_NOME, '…');
    }

    /** @param array<string, mixed> $registro */
    private static function deAcesso(array $registro): bool
    {
        return in_array($registro['acao'], self::ACESSOS, true);
    }

    private static function ip(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    }

    /** @param array<string, mixed>|null $dados */
    private static function json(?array $dados): ?string
    {
        if ($dados === null) {
            return null;
        }

        return paraJson(array_diff_key($dados, array_flip(self::NUNCA_GUARDAR)));
    }
}
