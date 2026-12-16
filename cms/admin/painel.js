// Melhora o painel, que também funciona sem isto: prévia ao vivo, envio da foto na hora, idiomas e arrastar.

const editor = document.querySelector('[data-editor]');
if (editor) {
    iniciarEditor(editor);
}

const ordenar = document.querySelector('[data-ordenar]');
if (ordenar) {
    iniciarOrdenar(ordenar);
}

function iniciarEditor(raiz) {
    const form = raiz.querySelector('form');
    const iframe = raiz.querySelector('iframe');
    const moldura = raiz.querySelector('.moldura');
    const bloco = `[data-cms="${raiz.dataset.modulo}"]`;
    const endereco = new URL(raiz.dataset.previa, location.href);
    let idioma = '';
    let largura = 1280;
    let pedido = 0;
    let espera;
    let mudou = false;

    // Pede a página com o que está no formulário, sem gravar, e troca só o bloco: a prévia não pisca
    async function atualizar() {
        const numero = ++pedido;
        const dados = new FormData(form);
        for (const [nome, valor] of [...dados]) {
            if (nome === 'token' || valor instanceof File) {
                dados.delete(nome);
            }
        }
        try {
            const resposta = await fetch(endereco, { method: 'POST', body: dados });
            const pagina = new DOMParser().parseFromString(await resposta.text(), 'text/html');
            const atuais = iframe.contentDocument?.querySelectorAll(bloco) ?? [];
            if (numero === pedido) {
                pagina.querySelectorAll(bloco).forEach((novo, i) => {
                    if (atuais[i]) {
                        atuais[i].innerHTML = novo.innerHTML;
                    }
                });
            }
        } catch {
            // sem conexão: a prévia fica como estava, e a próxima mudança tenta de novo
        }
    }

    function agendar() {
        clearTimeout(espera);
        espera = setTimeout(atualizar, 250);
    }

    // A página aparece inteira, reduzida para caber
    function ajustar() {
        const escala = Math.min(1, moldura.clientWidth / largura);
        iframe.style.width = `${largura}px`;
        iframe.style.height = `${moldura.clientHeight / escala}px`;
        iframe.style.transform = `scale(${escala})`;
        iframe.style.left = `${Math.max(0, (moldura.clientWidth - largura * escala) / 2)}px`;
    }

    function preparar() {
        const pagina = iframe.contentDocument;
        if (!pagina?.querySelector(bloco)) {
            return;
        }
        // Na prévia, clicar num link não sai da página
        for (const evento of ['click', 'submit']) {
            pagina.addEventListener(evento, (e) => {
                if (evento === 'submit' || e.target.closest('a, button')) {
                    e.preventDefault();
                }
            }, true);
        }
        // Rola só a prévia: scrollIntoView rolaria também o painel
        const alvo = pagina.querySelector(bloco);
        if (!('janela' in raiz.dataset)) {
            iframe.contentWindow.scrollBy(0, alvo.getBoundingClientRect().top - 80);
        }
        atualizar();
    }

    iframe.addEventListener('load', preparar);
    if (iframe.contentDocument?.readyState === 'complete') {
        preparar();
    }
    if (innerWidth < 820) {
        mudarTela(390);
    }
    new ResizeObserver(ajustar).observe(moldura);

    form.addEventListener('input', (e) => {
        mudou = true;
        if (e.target.type !== 'file') {
            agendar();
        }
    });
    form.addEventListener('submit', () => {
        mudou = false;
    });
    addEventListener('beforeunload', (e) => {
        if (mudou) {
            e.preventDefault();
        }
    });

    raiz.querySelector('.telas').addEventListener('click', (e) => {
        const botao = e.target.closest('[data-largura]');
        if (botao) {
            mudarTela(botao.dataset.largura);
        }
    });

    function mudarTela(nova) {
        largura = Number(nova);
        marcar(raiz.querySelector(`[data-largura="${nova}"]`));
        ajustar();
    }

    // Tirar uma foto opcional
    form.addEventListener('click', (e) => {
        const botao = e.target.closest('[data-tirar]');
        if (!botao) {
            return;
        }
        const caixa = botao.closest('.campo');
        caixa.querySelector('input[type="hidden"]').value = '';
        caixa.querySelector('img').hidden = true;
        caixa.querySelector('.botao span').textContent = botao.dataset.tirar;
        caixa.querySelector('input[type="file"]').focus();
        botao.hidden = true;
        mudou = true;
        atualizar();
    });

    for (const campo of form.querySelectorAll('input[type="file"]')) {
        campo.addEventListener('change', () => (campo.multiple ? enviarFotos(campo) : enviarFoto(campo)));
    }
    form.querySelectorAll('.fotos').forEach(iniciarFotos);

    // Envia uma foto e devolve o que o painel respondeu
    async function enviar(campo, arquivo) {
        const dados = new FormData();
        dados.set('token', form.elements.token.value);
        dados.set('acao', 'enviar-imagem');
        dados.set('json', '1');
        dados.set('imagem', arquivo);
        let resposta;
        let retorno;
        try {
            resposta = await fetch('?p=imagens', { method: 'POST', body: dados });
            retorno = await resposta.json();
        } catch {
            throw new Error(campo.dataset.falha);
        }
        if (!resposta.ok) {
            throw new Error(retorno.erro);
        }
        return retorno;
    }

    // Enquanto uma foto sobe, não dá para salvar sem ela
    let enviando = 0;
    function ocupar(soma) {
        enviando += soma;
        form.querySelectorAll('.acoes button').forEach((b) => { b.disabled = enviando > 0; });
    }

    // Várias de uma vez: vão uma a uma, e a que falhar não impede as outras
    async function enviarFotos(campo) {
        const caixa = campo.closest('.campo');
        const lista = caixa.querySelector('.fotos');
        const erro = caixa.querySelector('.erro-campo');
        const rotulo = campo.previousElementSibling;
        const antes = rotulo.textContent;
        const arquivos = [...campo.files];
        const falhas = [];
        campo.value = '';
        erro.textContent = '';
        if (lista.children.length + arquivos.length > Number(lista.dataset.max)) {
            erro.textContent = campo.dataset.demais;
            return;
        }
        campo.disabled = true;
        ocupar(1);
        for (const [i, arquivo] of arquivos.entries()) {
            rotulo.textContent = `${campo.dataset.enviando} ${i + 1}/${arquivos.length}`;
            try {
                lista.append(novaFoto(caixa.querySelector('template'), await enviar(campo, arquivo)));
                mudou = true;
            } catch (falha) {
                falhas.push(`${arquivo.name}: ${falha.message}`);
            }
        }
        erro.textContent = falhas.join(' ');
        rotulo.textContent = antes;
        campo.disabled = false;
        ocupar(-1);
        atualizar();
    }

    function novaFoto(modelo, foto) {
        const item = modelo.content.firstElementChild.cloneNode(true);
        for (const entrada of item.querySelectorAll('[name]')) {
            entrada.name = entrada.name.replace('[NOVA]', `[n${foto.id}]`);
        }
        item.querySelector('input[type="hidden"]').value = foto.id;
        Object.assign(item.querySelector('img'), { sizes: '180px', srcset: foto.srcset, src: foto.src });
        for (const parte of item.querySelectorAll('[data-em]')) {
            parte.hidden = idioma !== '' && parte.dataset.em !== idioma;
        }
        item.querySelector('.foto-acoes').hidden = false;
        return item;
    }

    // Ordem das fotos: arrastar ou usar as setas. Vale a posição no formulário
    function iniciarFotos(lista) {
        let levando = null;
        const mexeu = () => {
            mudou = true;
            atualizar();
        };
        lista.querySelectorAll('.foto-acoes').forEach((acoes) => { acoes.hidden = false; });
        lista.addEventListener('click', (e) => {
            const item = e.target.closest('li');
            const mover = e.target.closest('[data-mover]');
            if (mover) {
                const depois = mover.dataset.mover === '1';
                const vizinho = depois ? item.nextElementSibling : item.previousElementSibling;
                if (vizinho) {
                    vizinho[depois ? 'after' : 'before'](item);
                    mover.focus();
                    mexeu();
                }
            } else if (e.target.closest('[data-fora]')) {
                const proximo = item.nextElementSibling ?? item.previousElementSibling;
                item.remove();
                (proximo?.querySelector('[data-fora]') ?? lista.closest('.campo').querySelector('input[type="file"]')).focus();
                mexeu();
            }
        });
        lista.addEventListener('dragstart', (e) => {
            if (e.target.tagName === 'IMG') {
                levando = e.target.closest('li');
                levando.classList.add('levando');
            }
        });
        form.addEventListener('dragover', (e) => {
            if (!levando) {
                return;
            }
            e.preventDefault();
            const alvo = e.target.closest('.fotos > li');
            if (alvo && alvo !== levando && alvo.parentElement === lista) {
                const depois = levando.compareDocumentPosition(alvo) & Node.DOCUMENT_POSITION_FOLLOWING;
                alvo[depois ? 'after' : 'before'](levando);
            }
        });
        form.addEventListener('drop', (e) => {
            if (levando) {
                e.preventDefault(); // senão a foto arrastada seria enviada de novo
            }
        });
        lista.addEventListener('dragend', () => {
            if (levando) {
                levando.classList.remove('levando');
                levando = null;
                mexeu();
            }
        });
    }

    async function enviarFoto(campo) {
        const caixa = campo.closest('.campo');
        const erro = caixa.querySelector('.erro-campo');
        const rotulo = campo.previousElementSibling;
        const antes = rotulo.textContent;
        if (!campo.files[0]) {
            return;
        }
        rotulo.textContent = campo.dataset.enviando;
        erro.textContent = '';
        ocupar(1);
        try {
            const retorno = await enviar(campo, campo.files[0]);
            caixa.querySelector('input[type="hidden"]').value = retorno.id;
            const foto = caixa.querySelector('img');
            foto.src = retorno.src;
            foto.hidden = false;
            rotulo.textContent = campo.dataset.trocar;
            caixa.querySelector('[data-tirar]')?.removeAttribute('hidden');
            mudou = true;
            mudarTela(campo.dataset.tela);
            atualizar();
        } catch (falha) {
            erro.textContent = falha.message;
            rotulo.textContent = antes;
        } finally {
            campo.value = ''; // já foi enviada: não vai de novo com o formulário
            ocupar(-1);
        }
    }

    const idiomas = raiz.querySelector('.idiomas');
    function mostrarIdioma(botao) {
        idioma = botao.dataset.idioma;
        marcar(botao);
        for (const parte of form.querySelectorAll('[data-em]')) {
            parte.hidden = parte.dataset.em !== idioma;
        }
        endereco.searchParams.set('idioma', idioma);
    }
    if (idiomas) {
        idiomas.hidden = false;
        mostrarIdioma(idiomas.querySelector('[aria-pressed="true"]'));
        idiomas.addEventListener('click', (e) => {
            const botao = e.target.closest('[data-idioma]');
            if (botao) {
                mostrarIdioma(botao);
                atualizar();
            }
        });
        // Campo obrigatório vazio num idioma escondido: abre o idioma, senão o aviso do navegador não aparece
        form.addEventListener('invalid', (e) => {
            const parte = e.target.closest('[data-em][hidden]');
            if (parte) {
                mostrarIdioma(idiomas.querySelector(`[data-idioma="${parte.dataset.em}"]`));
            }
        }, true);
    }
}

function marcar(botao) {
    for (const outro of botao.parentElement.children) {
        outro.setAttribute('aria-pressed', String(outro === botao));
    }
}

// Arrastar com o mouse. No celular e no teclado, valem os botões de subir e descer
function iniciarOrdenar(form) {
    const lista = form.querySelector('ol');
    const ordem = () => [...lista.children].map((item) => item.dataset.id).join(',');
    const inicial = ordem();
    let levando = null;

    for (const item of lista.children) {
        item.draggable = true;
    }
    lista.addEventListener('dragstart', (e) => {
        levando = e.target.closest('li');
        e.dataTransfer.effectAllowed = 'move';
        levando.classList.add('levando');
    });
    lista.addEventListener('dragover', (e) => {
        const alvo = e.target.closest('li');
        if (!levando) {
            return;
        }
        e.preventDefault();
        if (alvo && alvo !== levando) {
            const { top, height } = alvo.getBoundingClientRect();
            lista.insertBefore(levando, e.clientY < top + height / 2 ? alvo : alvo.nextSibling);
        }
    });
    lista.addEventListener('drop', (e) => e.preventDefault());
    lista.addEventListener('dragend', () => {
        levando?.classList.remove('levando');
        levando = null;
        if (ordem() !== inicial) {
            form.elements.ids.value = ordem();
            form.submit();
        }
    });
}
