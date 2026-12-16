// Envio de uma foto, usado pelo campo de uma e pelo campo de várias.

/** Manda o arquivo e devolve { id, src, srcset, largura, altura }. Com problema, lança Error com a mensagem. */
export async function enviarArquivo(arquivo, form, mensagemDeFalha) {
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
        throw new Error(mensagemDeFalha);
    }
    if (!resposta.ok) {
        throw new Error(retorno.erro);
    }
    return retorno;
}

let enviando = 0;

/** Trava os botões de salvar enquanto a tarefa não termina: sem isso, o item seria salvo sem a foto. */
export async function semSalvar(form, tarefa) {
    const atualizarBotoes = () => {
        for (const botao of form.querySelectorAll('.acoes button')) {
            botao.disabled = enviando > 0;
        }
    };
    enviando += 1;
    atualizarBotoes();
    try {
        await tarefa();
    } finally {
        enviando -= 1;
        atualizarBotoes();
    }
}
