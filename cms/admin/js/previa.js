// A prévia: o site num iframe, com o que está no formulário, sem gravar nada.
import { acharElementos, ajustarTraco, destacar, prepararDestaque, rolarAte } from './destaque.js';
import { trocarPartes } from './trocar.js';
import { apertar } from './util.js';

const COMPUTADOR = 1280;
const CELULAR = 390;
const TELA_PEQUENA = 820; // abaixo disso, o painel já abre a prévia no tamanho de celular
const ESPERA = 250; // milissegundos sem digitar antes de atualizar

export function iniciarPrevia(editor, form) {
    const iframe = editor.querySelector('iframe');
    const moldura = editor.querySelector('.moldura');
    const dica = editor.querySelector('.previa-topo .dica');
    const dicaComum = dica.textContent;
    const { modulo, item } = editor.dataset;
    const abreJanela = 'janela' in editor.dataset;
    const paginaDoModulo = editor.dataset.previa;

    let aberta = paginaDoModulo;
    let carregando = true;
    let idioma = '';
    let alvo = { campos: [], posicao: -1 }; // os campos destacados. Vazio, mostra o começo do bloco
    let largura = COMPUTADOR;
    let escala = 1;
    let ultimoPedido = 0;
    let espera;

    function endereco() {
        const completo = new URL(aberta, location.href);
        if (idioma) {
            completo.searchParams.set('idioma', idioma);
        }
        return completo;
    }

    // Pede a página com o que está no formulário e troca só o que mudou: assim a prévia não pisca
    async function atualizar() {
        if (carregando) {
            return; // ao terminar de abrir, a página se atualiza
        }
        ultimoPedido += 1;
        const pedido = ultimoPedido;
        try {
            const resposta = await fetch(endereco(), { method: 'POST', body: conteudoDo(form) });
            const pagina = new DOMParser().parseFromString(await resposta.text(), 'text/html');
            if (pedido === ultimoPedido) {
                trocarPartes(iframe.contentDocument, pagina, modulo);
                mostrarAlvo(true);
            }
        } catch {
            // sem conexão: a prévia fica como estava, e a próxima mudança tenta de novo
        }
    }

    function abrirPagina(pagina) {
        aberta = pagina;
        carregando = true;
        ultimoPedido += 1; // a resposta que ainda vier é da página anterior
        iframe.contentWindow.location.replace(endereco()); // sem criar um passo no botão Voltar
    }

    function aoCarregar() {
        const janela = iframe.contentWindow;
        if (!iframe.contentDocument || janela.location.href === 'about:blank') {
            return;
        }
        carregando = false;
        impedirSaida(iframe.contentDocument);
        prepararDestaque(janela);
        ajustarTraco(iframe.contentDocument, escala);
        if (!alvo.campos.length && !abreJanela) {
            const bloco = iframe.contentDocument.querySelector(`[data-cms="${modulo}"]`);
            if (bloco) {
                rolarAte(janela, bloco, false);
            }
        }
        mostrarAlvo(false);
        atualizar();
    }

    function mostrarAlvo(suave) {
        const elementos = alvo.campos.length ? acharElementos(iframe.contentDocument, { modulo, item, ...alvo }) : [];
        destacar(iframe.contentDocument, elementos);
        if (elementos.length) {
            rolarAte(iframe.contentWindow, elementos[0], suave);
        }
        const semLugar = alvo.campos.length > 0 && !elementos.length;
        const texto = semLugar ? dica.dataset.fora : dicaComum;
        if (dica.textContent !== texto) {
            dica.textContent = texto;
        }
    }

    /** Destaca um ou mais campos, abrindo antes a página em que eles aparecem. */
    function mostrarCampos(campos, posicao = -1) {
        alvo = { campos: campos.map((campo) => campo.dataset.campo), posicao };
        const pagina = campos[0].dataset.previa ?? paginaDoModulo;
        if (pagina !== aberta) {
            abrirPagina(pagina);
        } else if (!carregando) {
            mostrarAlvo(true);
        }
    }

    // A página aparece inteira, reduzida para caber na moldura
    function encaixar() {
        escala = Math.min(1, moldura.clientWidth / largura);
        const sobra = moldura.clientWidth - largura * escala;
        iframe.style.width = `${largura}px`;
        iframe.style.height = `${moldura.clientHeight / escala}px`;
        iframe.style.transform = `scale(${escala})`;
        iframe.style.left = `${Math.max(0, sobra / 2)}px`;
        ajustarTraco(iframe.contentDocument, escala);
    }

    function mudarLargura(nova) {
        largura = nova;
        apertar(editor.querySelector(`[data-largura="${nova}"]`));
        encaixar();
        if (!carregando) {
            mostrarAlvo(false);
        }
    }

    function mudarIdioma(novo) {
        idioma = novo;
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
    // Numa tela pequena, a prévia cobre o formulário. Voltar pelo histórico mantém o lugar em que a pessoa estava
    editor.querySelector('.fechar-previa').addEventListener('click', (evento) => {
        evento.preventDefault();
        history.back();
    });
    form.addEventListener('mudou', atualizar);
    form.addEventListener('input', (evento) => {
        const ehArquivo = evento.target.type === 'file'; // a foto atualiza a prévia depois de enviada
        if (!ehArquivo) {
            clearTimeout(espera);
            espera = setTimeout(atualizar, ESPERA);
        }
    });

    return { mudarLargura, mudarIdioma, mostrarCampos };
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
