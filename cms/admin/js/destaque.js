// O contorno que mostra, na prévia, onde está o campo em que a pessoa clicou.
// O site marca os elementos com data-cms-campo="modulo.campo" ou "modulo.campo.item": veja Previa::marca().

const TRACO = 3; // pixels na tela, mesmo com a prévia reduzida
const FOLGA_EM_CIMA = 120; // o menu do site costuma ficar fixo no topo
const FOLGA_EMBAIXO = 24;

const ESTILO = `[data-cms-destaque] {
    outline: calc(var(--cms-traco, 1) * ${TRACO}px) solid #e8590c !important;
    outline-offset: calc(var(--cms-traco, 1) * ${TRACO}px) !important;
}`;

export function prepararDestaque(janela) {
    const folha = new janela.CSSStyleSheet();
    folha.replaceSync(ESTILO);
    janela.document.adoptedStyleSheets.push(folha);
}

/** Quanto menor a prévia, mais grosso o traço precisa ser na página. */
export function ajustarTraco(pagina, escala) {
    pagina?.documentElement?.style.setProperty('--cms-traco', 1 / escala);
}

/**
 * Os elementos da página que mostram os campos. Um site sem as marcas destaca o bloco inteiro do módulo.
 * $posicao é a da foto, num campo de várias.
 */
export function acharElementos(pagina, { modulo, item, campos, posicao }) {
    const chaves = campos.flatMap((campo) => [`${modulo}.${campo}`, `${modulo}.${campo}.${item}`]);
    const marcados = [...pagina.querySelectorAll(chaves.map((chave) => `[data-cms-campo~="${chave}"]`).join())];
    const temMarcas = pagina.querySelector(`[data-cms-campo^="${modulo}."]`);
    const achados = temMarcas ? marcados : [...pagina.querySelectorAll(`[data-cms="${modulo}"]`)];
    const visiveis = achados.filter((elemento) => elemento.offsetWidth > 0 || elemento.getClientRects().length > 0);

    return posicao >= 0 && visiveis[posicao] ? [visiveis[posicao]] : visiveis;
}

export function destacar(pagina, elementos) {
    for (const antigo of pagina.querySelectorAll('[data-cms-destaque]')) {
        if (!elementos.includes(antigo)) {
            antigo.removeAttribute('data-cms-destaque');
        }
    }
    for (const elemento of elementos) {
        elemento.setAttribute('data-cms-destaque', '');
    }
}

/** Rola só a prévia, e só se o elemento não estiver à vista: scrollIntoView rolaria também o painel. */
export function rolarAte(janela, elemento, suave) {
    const { top, bottom, height } = elemento.getBoundingClientRect();
    const altura = janela.innerHeight;
    const cabe = height <= altura - FOLGA_EM_CIMA - FOLGA_EMBAIXO;
    const aVista = cabe
        ? top >= FOLGA_EM_CIMA && bottom <= altura - FOLGA_EMBAIXO
        : top <= altura / 2 && bottom >= altura / 2;
    if (aVista) {
        return;
    }
    const destino = cabe ? Math.max(FOLGA_EM_CIMA, (altura - height) / 2) : FOLGA_EM_CIMA;
    const menosMovimento = matchMedia('(prefers-reduced-motion: reduce)').matches;
    janela.scrollBy({ top: top - destino, behavior: suave && !menosMovimento ? 'smooth' : 'instant' });
}
