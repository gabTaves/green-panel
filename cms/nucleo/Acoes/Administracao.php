<?php

declare(strict_types=1);

namespace Cms\Acoes;

use Cms\Itens;
use Cms\Modulos;
use Cms\Resposta;
use Cms\Sessao;
use Cms\Usuarios;

use function Cms\post;
use function Cms\postSenha;
use function Cms\t;

/** O que só o administrador faz: cuidar dos usuários, ligar módulos e voltar uma mudança do registro. */
final class Administracao
{
    public static function salvarUsuario(): void
    {
        $id = (int) post('id');
        if ($id) {
            Usuarios::alterar($id, post('nome'), post('papel'), post('ativo') === '1');
        } else {
            Acesso::conferirRepeticao();
            Usuarios::criar(post('nome'), post('email'), postSenha('senha'), post('papel'));
        }
        Sessao::avisar(t('aviso.usuario_salvo'));
        Resposta::ir('usuarios');
    }

    public static function salvarModulos(): void
    {
        $marcados = $_POST['ligados'] ?? [];
        Modulos::ligarSo(is_array($marcados) ? array_map('strval', array_keys($marcados)) : []);
        Sessao::avisar(t('aviso.modulos_salvos'));
        Resposta::ir('modulos');
    }

    public static function desfazer(): void
    {
        Itens::desfazer((int) post('id'));
        Sessao::avisar(t('aviso.restaurado'));
        Resposta::ir('registro');
    }
}
