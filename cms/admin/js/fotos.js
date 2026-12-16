// Campo de várias fotos: enviar, ordenar e tirar. Vale a posição de cada foto no formulário.
import { enviarArquivo, semSalvar } from './envio.js';
import { avisarMudanca } from './util.js';

export function iniciarFotos(campo, form) {
    const lista = campo.querySelector('.fotos');
    const entrada = campo.querySelector('input[type="file"]');

    lista.querySelectorAll('.foto-acoes').forEach((acoes) => {
        acoes.hidden = false;
    });
    entrada.addEventListener('change', () => {
        const arquivos = [...entrada.files];
        entrada.value = '';
        semSalvar(form, () => enviarVarias(campo, form, arquivos));
    });
    lista.addEventListener('click', (evento) => {
        const foto = evento.target.closest('li');
        const mover = evento.target.closest('[data-mover]');
        const tirar = evento.target.closest('[data-fora]');
        if (mover && trocarComVizinha(foto, mover.dataset.mover === '1')) {
            mover.focus();
            avisarMudanca(form);
        }
        if (tirar) {
            tirarFoto(foto, entrada);
            avisarMudanca(form);
        }
    });
    iniciarArrastar(lista, form);
}

/** Vão uma a uma, e a que falhar não impede as outras. */
async function enviarVarias(campo, form, arquivos) {
    const lista = campo.querySelector('.fotos');
    const entrada = campo.querySelector('input[type="file"]');
    const rotulo = campo.querySelector('.botao span');
    const erro = campo.querySelector('.erro-campo');
    const modelo = campo.querySelector('template');

    erro.textContent = '';
    if (lista.children.length + arquivos.length > Number(lista.dataset.max)) {
        erro.textContent = entrada.dataset.demais;
        return;
    }
    const rotuloAntes = rotulo.textContent;
    const falhas = [];
    entrada.disabled = true;
    for (const [posicao, arquivo] of arquivos.entries()) {
        rotulo.textContent = `${entrada.dataset.enviando} ${posicao + 1}/${arquivos.length}`;
        try {
            const foto = await enviarArquivo(arquivo, form, entrada.dataset.falha);
            lista.append(criarFoto(modelo, foto, form));
        } catch (falha) {
            falhas.push(`${arquivo.name}: ${falha.message}`);
        }
    }
    erro.textContent = falhas.join(' ');
    rotulo.textContent = rotuloAntes;
    entrada.disabled = false;
    if (falhas.length < arquivos.length) {
        avisarMudanca(form);
    }
}

/** Copia o <template> da página e preenche com a foto enviada. */
function criarFoto(modelo, foto, form) {
    const item = modelo.content.firstElementChild.cloneNode(true);
    for (const entrada of item.querySelectorAll('[name]')) {
        entrada.name = entrada.name.replace('[NOVA]', `[n${foto.id}]`);
    }
    item.querySelector('input[type="hidden"]').value = foto.id;

    const imagem = item.querySelector('img');
    imagem.sizes = '180px';
    imagem.srcset = foto.srcset;
    imagem.src = foto.src;

    const { idioma } = form.dataset; // com um idioma só, não existe
    for (const legenda of item.querySelectorAll('[data-em]')) {
        legenda.hidden = Boolean(idioma) && legenda.dataset.em !== idioma;
    }
    item.querySelector('.foto-acoes').hidden = false;
    return item;
}

/** Devolve false quando a foto já está na ponta. */
function trocarComVizinha(foto, paraDepois) {
    const vizinha = paraDepois ? foto.nextElementSibling : foto.previousElementSibling;
    if (!vizinha) {
        return false;
    }
    if (paraDepois) {
        vizinha.after(foto);
    } else {
        vizinha.before(foto);
    }
    return true;
}

/** Leva o foco para a foto ao lado: quem usa o teclado continua de onde estava. */
function tirarFoto(foto, entrada) {
    const vizinha = foto.nextElementSibling ?? foto.previousElementSibling;
    foto.remove();
    const proximoFoco = vizinha?.querySelector('[data-fora]') ?? entrada;
    proximoFoco.focus();
}

function iniciarArrastar(lista, form) {
    let arrastada = null;

    lista.addEventListener('dragstart', (evento) => {
        if (evento.target.tagName === 'IMG') {
            arrastada = evento.target.closest('li');
            arrastada.classList.add('levando');
        }
    });
    form.addEventListener('dragover', (evento) => {
        if (!arrastada) {
            return;
        }
        evento.preventDefault();
        const alvo = evento.target.closest('.fotos > li');
        if (alvo && alvo !== arrastada && alvo.parentElement === lista) {
            const alvoVemDepois = arrastada.compareDocumentPosition(alvo) & Node.DOCUMENT_POSITION_FOLLOWING;
            if (alvoVemDepois) {
                alvo.after(arrastada);
            } else {
                alvo.before(arrastada);
            }
        }
    });
    form.addEventListener('drop', (evento) => {
        if (arrastada) {
            evento.preventDefault(); // senão a foto arrastada seria enviada de novo
        }
    });
    lista.addEventListener('dragend', () => {
        if (arrastada) {
            arrastada.classList.remove('levando');
            arrastada = null;
            avisarMudanca(form);
        }
    });
}
