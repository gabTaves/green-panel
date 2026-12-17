// Funções usadas por mais de uma parte do editor.

/** Conta que algo mudou fora da digitação, como uma foto nova. A prévia se atualiza. */
export function avisarMudanca(form) {
    form.dispatchEvent(new CustomEvent('mudou'));
}

/** Num grupo de botões, deixa só este apertado. */
export function apertar(botao) {
    for (const outro of botao.parentElement.children) {
        outro.setAttribute('aria-pressed', String(outro === botao));
    }
}
