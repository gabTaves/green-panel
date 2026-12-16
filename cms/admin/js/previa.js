// A prévia: o site num iframe, com o que está no formulário, sem gravar nada.
import { apertar } from './util.js';

const COMPUTADOR = 1280;
const CELULAR = 390;
const TELA_PEQUENA = 820; // abaixo disso, o painel já abre a prévia no tamanho de celular
const ESPERA = 250; // milissegundos sem digitar antes de atualizar

export function iniciarPrevia(editor, form) {
    const iframe = editor.querySelector('iframe');
    const moldura = editor.querySelector('.moldura');
    const bloco = `[data-cms="${editor.dataset.modulo}"]`;
    const abreJanela = 'janela' in editor.dataset;
    const endereco = new URL(editor.dataset.previa, location.href);
    let largura = COMPUTADOR;
    let ultimoPedido = 0;
    let espera;

    // Pede a página com o que está no formulário e troca só o bloco: assim a prévia não pisca
    async function atualizar() {
        ultimoPedido += 1;
        const pedido = ultimoPedido;
        try {
            const resposta = await fetch(endereco, { method: 'POST', body: conteudoDo(form) });
            const pagina = new DOMParser().parseFromString(await resposta.text(), 'text/html');
            if (pedido === ultimoPedido) {
                trocarBlocos(iframe.contentDocument, pagina, bloco);
            }
        } catch {
            // sem conexão: a prévia fica como estava, e a próxima mudança tenta de novo
        }
    }

    function aoCarregar() {
        const alvo = iframe.contentDocument?.querySelector(bloco);
        if (!alvo) {
            return;
        }
        impedirSaida(iframe.contentDocument);
        if (!abreJanela) {
            // Rola só a prévia: scrollIntoView rolaria também o painel
            iframe.contentWindow.scrollBy(0, alvo.getBoundingClientRect().top - 80);
        }
        atualizar();
    }

    // A página aparece inteira, reduzida para caber na moldura
    function encaixar() {
        const escala = Math.min(1, moldura.clientWidth / largura);
        const sobra = moldura.clientWidth - largura * escala;
        iframe.style.width = `${largura}px`;
        iframe.style.height = `${moldura.clientHeight / escala}px`;
        iframe.style.transform = `scale(${escala})`;
        iframe.style.left = `${Math.max(0, sobra / 2)}px`;
    }

    function mudarLargura(nova) {
        largura = nova;
        apertar(editor.querySelector(`[data-largura="${nova}"]`));
        encaixar();
    }

    function mudarIdioma(idioma) {
        endereco.searchParams.set('idioma', idioma);
        atualizar();
    }

    iframe.addEventListener('load', aoCarregar);
    if (iframe.contentDocument?.readyState === 'complete') {
        aoCarregar();
    }
    if (window.innerWidth < TELA_PEQUENA) {
        mudarLargura(CELULAR);
    }
    new ResizeObserver(encaixar).observe(moldura);

    editor.querySelector('.telas').addEventListener('click', (evento) => {
        const botao = evento.target.closest('[data-largura]');
        if (botao) {
            mudarLargura(Number(botao.dataset.largura));
        }
    });
    form.addEventListener('mudou', atualizar);
    form.addEventListener('input', (evento) => {
        const ehArquivo = evento.target.type === 'file'; // a foto atualiza a prévia depois de enviada
        if (!ehArquivo) {
            clearTimeout(espera);
            espera = setTimeout(atualizar, ESPERA);
        }
    });

    return { mudarLargura, mudarIdioma };
}

/** Os campos do formulário, sem o token e sem arquivos: a página do site não precisa deles. */
function conteudoDo(form) {
    const dados = new FormData(form);
    for (const [nome, valor] of [...dados]) {
        if (nome === 'token' || valor instanceof File) {
            dados.delete(nome);
        }
    }
    return dados;
}

function trocarBlocos(atual, nova, bloco) {
    const atuais = atual?.querySelectorAll(bloco) ?? [];
    nova.querySelectorAll(bloco).forEach((novo, posicao) => {
        const antigo = atuais[posicao];
        if (antigo && antigo.innerHTML !== novo.innerHTML) {
            antigo.innerHTML = novo.innerHTML;
        }
    });
}

/** Na prévia, clicar num link ou enviar um formulário não sai da página. */
function impedirSaida(pagina) {
    const cancelarClique = (evento) => {
        if (evento.target.closest('a, button')) {
            evento.preventDefault();
        }
    };
    pagina.addEventListener('click', cancelarClique, true);
    pagina.addEventListener('submit', (evento) => evento.preventDefault(), true);
}
