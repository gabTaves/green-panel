// O formulário de um item. Junta as partes e avisa quem tenta sair sem salvar.
//
// As partes conversam por um evento só: quem muda algo chama avisarMudanca(form), e a prévia escuta.
import { iniciarFoto } from './foto.js';
import { iniciarFotos } from './fotos.js';
import { iniciarGoogle } from './google.js';
import { iniciarIdiomas } from './idiomas.js';
import { iniciarPrevia } from './previa.js';
import { iniciarSecoes } from './secoes.js';

export function iniciarEditor(editor) {
    const form = editor.querySelector('form');
    const previa = iniciarPrevia(editor, form);

    iniciarIdiomas(form, previa.mudarIdioma);
    form.querySelectorAll('.campo.imagem').forEach((campo) => iniciarFoto(campo, form, previa.mudarLargura));
    form.querySelectorAll('.campo.imagens').forEach((campo) => iniciarFotos(campo, form));
    iniciarSecoes(form, editor.dataset.modulo, (secao) => {
        previa.mostrarCampos([...secao.querySelectorAll('.campo')]);
    });
    iniciarGoogle(form);
    acompanharFoco(form, previa.mostrarCampos);
    avisarAntesDeSair(form);
}

/** Ao entrar num campo, a prévia mostra onde ele aparece. Num campo de várias fotos, mostra a foto escolhida. */
function acompanharFoco(form, mostrarCampos) {
    const acompanhar = (evento) => {
        const campo = evento.target.closest('.campo');
        if (campo) {
            const foto = evento.target.closest('.fotos > li');
            mostrarCampos([campo], foto ? [...foto.parentElement.children].indexOf(foto) : -1);
        }
    };
    form.addEventListener('focusin', acompanhar);
    form.addEventListener('click', acompanhar); // uma foto ou um rótulo não recebem o foco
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
