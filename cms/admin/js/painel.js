// Melhora o painel, que também funciona sem isto. Cada arquivo desta pasta cuida de uma parte da tela.
import { iniciarEditor } from './editor.js';
import { iniciarLista } from './lista.js';

const editor = document.querySelector('[data-editor]');
if (editor) {
    iniciarEditor(editor);
}

const lista = document.querySelector('[data-ordenar]');
if (lista) {
    iniciarLista(lista);
}
