// Arrastar os itens da lista com o mouse. No celular e no teclado, valem os botões de subir e descer.

export function iniciarLista(form) {
    const lista = form.querySelector('ol');
    const ordem = () => [...lista.children].map((item) => item.dataset.id).join(',');
    const ordemInicial = ordem();
    let arrastado = null;

    for (const item of lista.children) {
        item.draggable = true;
    }
    lista.addEventListener('dragstart', (evento) => {
        arrastado = evento.target.closest('li');
        arrastado.classList.add('levando');
        evento.dataTransfer.effectAllowed = 'move';
    });
    lista.addEventListener('dragover', (evento) => {
        if (!arrastado) {
            return;
        }
        evento.preventDefault();
        const alvo = evento.target.closest('li');
        if (alvo && alvo !== arrastado) {
            const { top, height } = alvo.getBoundingClientRect();
            const naMetadeDeCima = evento.clientY < top + height / 2;
            lista.insertBefore(arrastado, naMetadeDeCima ? alvo : alvo.nextSibling);
        }
    });
    lista.addEventListener('drop', (evento) => evento.preventDefault());
    lista.addEventListener('dragend', () => {
        arrastado?.classList.remove('levando');
        arrastado = null;
        if (ordem() !== ordemInicial) {
            form.elements.ids.value = ordem();
            form.submit();
        }
    });
}
