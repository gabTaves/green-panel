<?php

declare(strict_types=1);

namespace Cms\Acoes;

use Cms\Aviso;
use Cms\Imagens;
use Cms\Modulos;
use Cms\Resposta;
use Cms\Sessao;
use Cms\Site;

use function Cms\post;
use function Cms\t;

/** Enviar e apagar imagens. */
final class Arquivos
{
    public static function enviar(): void
    {
        $id = Imagens::receber($_FILES['imagem'] ?? []);
        if (Resposta::pedeJson()) {
            Resposta::json(200, ['id' => $id] + Site::imagem($id));

            return;
        }
        Sessao::avisar(t('aviso.imagem_enviada'));
        Resposta::ir('imagens');
    }

    public static function apagar(): void
    {
        $id = (int) post('id');
        if (Modulos::usaImagem($id)) {
            throw new Aviso(t('erro.imagem_em_uso'));
        }
        Imagens::apagar($id);
        Sessao::avisar(t('aviso.imagem_apagada'));
        Resposta::ir('imagens', ['pagina' => (int) post('pagina')]);
    }
}
