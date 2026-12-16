<?php

declare(strict_types=1);

namespace Cms\Acoes;

use Cms\Copias;
use Cms\Itens;
use Cms\Modulos;
use Cms\Registro;
use Cms\Resposta;
use Cms\Sessao;
use Cms\Usuarios;

use function Cms\post;
use function Cms\postSenha;
use function Cms\t;

/** O que só o administrador faz: cuidar dos usuários, ligar módulos, baixar cópias e voltar uma mudança do registro. */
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

    /** Com o nome, uma cópia do banco. Sem ele, tudo: banco e fotos. */
    public static function baixarCopia(): void
    {
        $nome = post('arquivo');
        $arquivo = $nome === '' ? Copias::completa() : Copias::arquivo($nome);
        Registro::anotar('baixou', 'cms_copias', 0);
        session_write_close(); // o painel continua livre durante um download demorado
        try {
            Resposta::arquivo($arquivo, $nome ?: 'copia-' . date('Y-m-d') . '.zip');
        } finally {
            if ($nome === '') {
                @unlink($arquivo);
            }
        }
    }

    public static function desfazer(): void
    {
        Itens::desfazer((int) post('id'));
        Sessao::avisar(t('aviso.restaurado'));
        Resposta::ir('registro');
    }
}
