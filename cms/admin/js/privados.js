// Confere se a hospedagem protege mesmo os arquivos privados. Cada uma lê o .htaccess de um jeito.

/** Tenta abrir os arquivos como um visitante faria. Se algum abrir, mostra o aviso. */
export async function conferirPrivados(aviso) {
    const enderecos = aviso.dataset.privados.split(' ');
    const abertos = await Promise.all(enderecos.map(abre));
    aviso.hidden = !abertos.includes(true);
}

async function abre(endereco) {
    try {
        // Sem seguir redirecionamentos: com o site em manutenção, o bloqueio leva para a página inicial, que abre
        const opcoes = { method: 'HEAD', credentials: 'omit', cache: 'no-store', redirect: 'manual' };
        const resposta = await fetch(endereco, opcoes);
        return resposta.ok;
    } catch {
        return false; // sem conexão, não dá para saber
    }
}
