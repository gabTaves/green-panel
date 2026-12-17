// Campo de uma foto: envia assim que a pessoa escolhe.
import { enviarArquivo, semSalvar } from './envio.js';
import { avisarMudanca } from './util.js';

export function iniciarFoto(campo, form, mudarLargura) {
    const entrada = campo.querySelector('input[type="file"]');
    const numero = campo.querySelector('input[type="hidden"]');
    const imagem = campo.querySelector('img');
    const rotulo = campo.querySelector('.botao span');
    const erro = campo.querySelector('.erro-campo');
    const tirar = campo.querySelector('[data-tirar]'); // só existe quando a foto é opcional

    async function enviar(arquivo) {
        const rotuloAntes = rotulo.textContent;
        rotulo.textContent = entrada.dataset.enviando;
        erro.textContent = '';
        try {
            const foto = await enviarArquivo(arquivo, form, entrada.dataset.falha);
            numero.value = foto.id;
            imagem.src = foto.src;
            imagem.hidden = false;
            rotulo.textContent = entrada.dataset.trocar;
            tirar?.removeAttribute('hidden');
            mudarLargura(Number(entrada.dataset.tela)); // a foto de celular aparece na tela de celular
            avisarMudanca(form);
        } catch (falha) {
            erro.textContent = falha.message;
            rotulo.textContent = rotuloAntes;
        } finally {
            entrada.value = ''; // já foi enviada: não vai de novo com o formulário
        }
    }

    entrada.addEventListener('change', () => {
        const arquivo = entrada.files[0];
        if (arquivo) {
            semSalvar(form, () => enviar(arquivo));
        }
    });

    tirar?.addEventListener('click', () => {
        numero.value = '';
        imagem.hidden = true;
        rotulo.textContent = tirar.dataset.tirar;
        tirar.hidden = true;
        entrada.focus();
        avisarMudanca(form);
    });
}
