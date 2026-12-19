<?php

declare(strict_types=1);

namespace Cms;

/**
 * Busca o que cada tela mostra. As chaves viram variáveis no arquivo da tela, em cms/admin/telas/.
 * Aqui fica só a escolha de quem monta cada tela; as partes maiores estão em cms/nucleo/Telas/.
 */
final class Telas
{
    private const IMAGENS_NA_TELA = 60;

    /**
     * @param Aviso|null $erro o que impediu a ação, quando a tela volta com erro
     * @return array<string, mixed>
     */
    public static function dados(string $tela, ?Aviso $erro = null): array
    {
        return match ($tela) {
            'primeiro-acesso' => [
                'titulo' => t('titulo.primeiro_acesso'),
                'arquivoCodigo' => 'dados/' . basename(Acoes\Acesso::arquivoDoCodigo()),
            ],
            'login' => ['titulo' => t('titulo.login')],
            'esqueci' => ['titulo' => t('titulo.esqueci')],
            'redefinir' => Telas\Conta::redefinir(),
            'inicio' => Telas\Inicio::dados(),
            'modulo' => Telas\Lista::modulo(Modulos::paraMudar(pedido('m'))),
            'grupo' => Telas\Lista::grupo(pedido('g')),
            'item' => Telas\Formulario::item(Modulos::paraMudar(pedido('m')), (int) pedido('id')) + [
                'conflito' => $erro instanceof Conflito,
            ],
            'imagens' => [
                'titulo' => t('titulo.imagens'),
            ] + Telas\Lista::pagina('cms_imagens', self::IMAGENS_NA_TELA),
            'conta' => ['titulo' => t('titulo.conta')],
            'usuarios' => [
                'titulo' => t('titulo.usuarios'),
                'usuarios' => Banco::buscar('cms_usuarios', [], 'nome'),
            ],
            'usuario' => Telas\Conta::usuario((int) pedido('id')),
            'modulos' => [
                'titulo' => t('titulo.modulos'),
                'modulos' => Modulos::doSite(),
                'ligados' => array_keys(Modulos::lista()),
            ],
            'copias' => ['titulo' => t('titulo.copias'), 'copias' => Copias::lista()],
            'email' => Telas\Conta::email(),
            'integracoes' => Telas\Conta::integracoes(),
            'no-ar' => Telas\Conta::noAr(),
            'registro' => Telas\Conta::registro(pedido('quem')),
        };
    }

    /** Endereço da lista de um módulo ou, com o número, de um item. Com 0, do formulário de um item novo. */
    public static function endereco(string $slug, ?int $item = null): string
    {
        $parametros = ['p' => $item === null ? 'modulo' : 'item', 'm' => $slug];

        return '?' . http_build_query($parametros + array_filter(['id' => $item]));
    }

    /** @return array<string, string|int> módulo e item do pedido, para voltar à mesma tela */
    public static function moduloEItem(): array
    {
        return array_filter(['m' => pedido('m'), 'id' => (int) pedido('id')]);
    }

    /**
     * Por onde se volta de um módulo: a página em que ele fica, o grupo dele ou o início.
     *
     * @param array<string, mixed> $modulo
     * @return array{endereco: string, nome: string}
     */
    public static function volta(array $modulo): array
    {
        $pagina = $modulo['dentro'] !== '' ? Modulos::paraMudar($modulo['dentro']) : null;

        return match (true) {
            $pagina !== null => ['endereco' => self::endereco($pagina['slug']), 'nome' => $pagina['nome']],
            $modulo['grupo'] !== '' => [
                'endereco' => '?p=grupo&g=' . rawurlencode(Modulos::enderecoDoGrupo($modulo['grupo'])),
                'nome' => $modulo['grupo'],
            ],
            default => ['endereco' => '?p=inicio', 'nome' => t('titulo.inicio')],
        };
    }
}
