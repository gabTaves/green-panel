// A prévia do resultado no Google, numa seção de SEO. Mostra o que vale com o campo vazio e conta as letras.

const LIMITE_DO_TITULO = 60;
const LIMITE_DA_DESCRICAO = 160;

export function iniciarGoogle(form) {
    form.querySelectorAll('[data-google]').forEach((previa) => {
        const { titulo, descricao, tituloPadrao, descricaoPadrao } = previa.dataset;
        const campoTitulo = form.elements[`f[${titulo}]`];
        const campoDescricao = form.elements[`f[${descricao}]`];
        const atualizar = () => {
            const textoTitulo = campoTitulo?.value.trim() || tituloPadrao;
            const textoDescricao = campoDescricao?.value.trim() || descricaoPadrao;
            previa.querySelector('.titulo-google').textContent = cortar(textoTitulo, LIMITE_DO_TITULO);
            previa.querySelector('.descricao-google').textContent = cortar(textoDescricao, LIMITE_DA_DESCRICAO);
            previa.querySelector('.contagem').textContent =
                `Título: ${textoTitulo.length} de ${LIMITE_DO_TITULO} letras. ` +
                `Descrição: ${textoDescricao.length} de ${LIMITE_DA_DESCRICAO}.`;
            previa.classList.toggle('longo', textoTitulo.length > LIMITE_DO_TITULO);
        };
        campoTitulo?.addEventListener('input', atualizar);
        campoDescricao?.addEventListener('input', atualizar);
        atualizar();
    });
}

/** O Google corta o que passa do espaço, com reticências. */
function cortar(texto, limite) {
    return texto.length > limite ? `${texto.slice(0, limite - 1).trimEnd()}…` : texto;
}
