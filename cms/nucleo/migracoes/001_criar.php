<?php

use Cms\Banco;

return static function (): void {
    Banco::criarTabela('cms_usuarios', [
        'nome' => 'texto',
        'email' => 'texto',
        'senha' => 'texto',
        'papel' => 'texto',
        'ativo' => 'inteiro',
        'sessao' => 'inteiro', // muda junto com a senha: derruba os acessos abertos
        'criado_em' => 'data',
        'entrou_em' => 'data?',
    ], unicas: ['email']);
    Banco::criarTabela('cms_tentativas', [
        'chave' => 'texto',
        'erros' => 'inteiro',
        'ate' => 'data',
    ], unicas: ['chave'], indices: ['ate']);
    Banco::criarTabela('cms_recuperacoes', [
        'usuario_id' => 'inteiro',
        'codigo' => 'texto',
        'expira_em' => 'data',
    ], unicas: ['codigo'], indices: ['usuario_id']);
    Banco::criarTabela('cms_imagens', [
        'nome' => 'texto',
        'caminho' => 'texto',
        'largura' => 'inteiro',
        'altura' => 'inteiro',
        'tamanhos' => 'texto', // larguras das versões .webp, separadas por vírgula
        'descricao' => 'traduzivel?', // texto alternativo
        'usuario_id' => 'inteiro?',
        'criado_em' => 'data',
    ], unicas: ['caminho']);
    Banco::criarTabela('cms_registro', [
        'usuario_id' => 'inteiro?',
        'usuario' => 'texto',
        'acao' => 'texto',
        'tabela' => 'texto',
        'item_id' => 'inteiro',
        'antes' => 'longo?',
        'depois' => 'longo?',
        'criado_em' => 'data',
    ], indices: ['tabela', 'item_id']);
};
