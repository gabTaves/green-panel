// Atualiza a página da prévia sem piscar: muda só o que está diferente, e o resto continua como estava.

/** Deixa as partes do módulo iguais às da página nova. */
export function trocarPartes(atual, nova, modulo) {
    const bloco = `[data-cms="${modulo}"]`;
    const marcas = `[data-cms-campo^="${modulo}."]`;
    trocarPares(atual, nova, bloco);

    // Os campos que ficam fora de um bloco, como o título de uma página
    const soltos = [...nova.querySelectorAll(marcas)].filter((elemento) => !elemento.closest(bloco));
    const chaves = new Set(soltos.map((elemento) => elemento.dataset.cmsCampo));
    for (const chave of chaves) {
        trocarPares(atual, nova, `[data-cms-campo="${chave}"]`);
    }
}

function trocarPares(atual, nova, seletor) {
    const antigos = atual.querySelectorAll(seletor);
    nova.querySelectorAll(seletor).forEach((novo, posicao) => {
        if (antigos[posicao]) {
            igualar(antigos[posicao], novo);
        }
    });
}

function igualar(antigo, novo) {
    if (antigo.isEqualNode(novo)) {
        return;
    }
    if (antigo.nodeType !== Node.ELEMENT_NODE) {
        antigo.nodeValue = novo.nodeValue;
        return;
    }
    igualarAtributos(antigo, novo);
    const filhos = [...antigo.childNodes];
    const novos = [...novo.childNodes];
    const mesmaForma =
        filhos.length === novos.length && filhos.every((filho, i) => filho.nodeName === novos[i].nodeName);
    if (mesmaForma) {
        filhos.forEach((filho, i) => igualar(filho, novos[i]));
    } else {
        antigo.replaceChildren(...novos);
    }
}

function igualarAtributos(antigo, novo) {
    for (const { name } of [...antigo.attributes]) {
        if (!novo.hasAttribute(name)) {
            antigo.removeAttribute(name);
        }
    }
    for (const { name, value } of novo.attributes) {
        if (antigo.getAttribute(name) !== value) {
            antigo.setAttribute(name, value);
        }
    }
}
