// O formulário de um item. Junta as partes e avisa quem tenta sair sem salvar.
//
// As partes conversam por um evento só: quem muda algo chama avisarMudanca(form), e a prévia escuta.
import { iniciarFoto } from './foto.js';
import { iniciarFotos } from './fotos.js';
import { iniciarIdiomas } from './idiomas.js';
import { iniciarPrevia } from './previa.js';

export function iniciarEditor(editor) {
    const form = editor.querySelector('form');
    const previa = iniciarPrevia(editor, form);

    iniciarIdiomas(form, previa.mudarIdioma);
    form.querySelectorAll('.campo.imagem').forEach((campo) => iniciarFoto(campo, form, previa.mudarLargura));
    form.querySelectorAll('.campo.imagens').forEach((campo) => iniciarFotos(campo, form));
    avisarAntesDeSair(form);
}

function avisarAntesDeSair(form) {
    let mudou = false;
    const marcarMudanca = () => {
        mudou = true;
    };
    form.addEventListener('input', marcarMudanca);
    form.addEventListener('mudou', marcarMudanca);
    form.addEventListener('submit', () => {
        mudou = false;
    });
    window.addEventListener('beforeunload', (evento) => {
        if (mudou) {
            evento.preventDefault();
        }
    });
}
