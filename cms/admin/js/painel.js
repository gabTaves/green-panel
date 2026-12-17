// Melhora o painel, que também funciona sem isto. Cada arquivo desta pasta cuida de uma parte da tela.
import { iniciarEditor } from './editor.js';
import { iniciarLista } from './lista.js';
import { conferirPrivados } from './privados.js';

const editor = document.querySelector('[data-editor]');
if (editor) {
    iniciarEditor(editor);
}

const lista = document.querySelector('[data-ordenar]');
if (lista) {
    iniciarLista(lista);
}

const avisoDePrivados = document.querySelector('[data-privados]');
if (avisoDePrivados) {
    conferirPrivados(avisoDePrivados);
}

// Numa tela baixa, o menu rola: mostra a página aberta, mesmo quando ela está no fim
document.querySelector('.lateral [aria-current]')?.scrollIntoView({ block: 'nearest' });
