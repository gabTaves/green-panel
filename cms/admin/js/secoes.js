// As seções do formulário. Abrir uma fecha a outra, mesmo sem este arquivo: aqui ficam a memória e os avisos.

/** $aoAbrir recebe a seção que a pessoa abriu. */
export function iniciarSecoes(form, modulo, aoAbrir) {
    const secoes = [...form.querySelectorAll('details.parte')];
    if (!secoes.length) {
        return;
    }
    const chave = `parte-${modulo}`;
    let comecou = false;

    for (const [posicao, secao] of secoes.entries()) {
        secao.addEventListener('toggle', () => {
            if (!secao.open) {
                return;
            }
            sessionStorage.setItem(chave, posicao); // salvar recarrega a página: volta na mesma seção
            if (comecou) {
                // A seção de cima fechou e a página subiu: traz de volta o começo da que abriu
                secao.querySelector('summary').scrollIntoView({ block: 'nearest' });
            }
            comecou = true;
            if (!secao.contains(document.activeElement?.closest('.campo'))) {
                aoAbrir(secao);
            }
        });
    }
    (secoes[sessionStorage.getItem(chave) ?? 0] ?? secoes[0]).open = true;

    // Campo obrigatório vazio numa seção fechada: abre a seção, senão o aviso do navegador não aparece
    form.addEventListener(
        'invalid',
        (evento) => {
            const secao = evento.target.closest('details.parte');
            if (secao && evento.target === form.querySelector(':invalid')) {
                secao.open = true;
            }
        },
        true,
    );
}
