// Os botões de idioma: mostram os campos de um idioma por vez.
import { apertar } from './util.js';

export function iniciarIdiomas(form, mudarIdiomaDaPrevia) {
    const botoes = form.querySelector('.idiomas');
    if (!botoes) {
        return; // o site tem um idioma só
    }

    function mostrar(idioma) {
        apertar(botoes.querySelector(`[data-idioma="${idioma}"]`));
        for (const campo of form.querySelectorAll('[data-em]')) {
            campo.hidden = campo.dataset.em !== idioma;
        }
        form.dataset.idioma = idioma; // as fotos enviadas depois seguem este idioma
        mudarIdiomaDaPrevia(idioma);
    }

    botoes.hidden = false;
    mostrar(botoes.querySelector('[aria-pressed="true"]').dataset.idioma);

    botoes.addEventListener('click', (evento) => {
        const botao = evento.target.closest('[data-idioma]');
        if (botao) {
            mostrar(botao.dataset.idioma);
        }
    });

    // Campo obrigatório vazio num idioma escondido: abre o idioma, senão o aviso do navegador não aparece
    form.addEventListener(
        'invalid',
        (evento) => {
            const escondido = evento.target.closest('[data-em][hidden]');
            if (escondido) {
                mostrar(escondido.dataset.em);
            }
        },
        true,
    );
}
