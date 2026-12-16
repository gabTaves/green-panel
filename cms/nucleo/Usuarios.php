<?php

declare(strict_types=1);

namespace Cms;

final class Usuarios
{
    public const PAPEIS = ['administrador' => 'Administrador', 'editor' => 'Editor'];
    public const SENHA_MINIMA = 10;

    public static function criar(string $nome, string $email, string $senha, string $papel): int
    {
        $nome = trim($nome);
        $email = self::email($email);
        self::validar($nome, $papel);
        self::validarSenha($senha, $email);

        return Banco::transacao(static function () use ($nome, $email, $senha, $papel): int {
            if (Banco::um('cms_usuarios', ['email' => $email])) {
                throw new Aviso('Já existe um usuário com este e-mail.');
            }
            $dados = ['nome' => $nome, 'email' => $email, 'senha' => self::hash($senha), 'papel' => $papel, 'ativo' => 1, 'sessao' => 1, 'criado_em' => agora()];
            $id = Banco::inserir('cms_usuarios', $dados);
            Registro::anotar('criou', 'cms_usuarios', $id, null, $dados);

            return $id;
        });
    }

    public static function alterar(int $id, string $nome, string $papel, bool $ativo): void
    {
        $nome = trim($nome);
        self::validar($nome, $papel);
        Banco::transacao(static function () use ($id, $nome, $papel, $ativo): void {
            $antes = Banco::um('cms_usuarios', ['id' => $id]) ?? throw new Aviso('Usuário não encontrado.');
            $depois = ['nome' => $nome, 'papel' => $papel, 'ativo' => (int) $ativo];
            Banco::atualizar('cms_usuarios', $depois, ['id' => $id]);
            if (!Banco::contar('cms_usuarios', ['papel' => 'administrador', 'ativo' => 1])) {
                throw new Aviso('O painel precisa de pelo menos um administrador ativo.');
            }
            Registro::anotar('alterou', 'cms_usuarios', $id, $antes, $depois + $antes);
        });
    }

    /**
     * Confere e-mail e senha. A resposta não diz qual dos dois está errado, nem se o usuário existe.
     *
     * @return array<string, mixed>
     */
    public static function entrar(string $email, string $senha): array
    {
        $email = mb_strtolower(trim($email));
        $chaves = ['login-ip:' . Tentativas::ip(), "login:$email"];
        if (!Tentativas::permitir($chaves)) {
            throw new Aviso('Muitas tentativas. Espere 15 minutos e tente de novo.');
        }
        $usuario = Banco::um('cms_usuarios', ['email' => $email]);
        // Sem usuário, gera um hash: a demora é parecida e não revela quem existe
        $certa = $usuario ? password_verify($senha, $usuario['senha']) : self::hash($senha) === '';
        if (!$usuario || !$certa || !$usuario['ativo']) {
            throw new Aviso('E-mail ou senha incorretos.');
        }
        Tentativas::limpar($chaves);
        $mudanca = ['entrou_em' => agora()];
        if (password_needs_rehash($usuario['senha'], PASSWORD_DEFAULT)) {
            $mudanca['senha'] = self::hash($senha);
        }
        Banco::atualizar('cms_usuarios', $mudanca, ['id' => $usuario['id']]);

        return $usuario;
    }

    /** Troca a senha e derruba todos os acessos abertos desse usuário. */
    public static function trocarSenha(int $id, string $nova): void
    {
        $usuario = Banco::um('cms_usuarios', ['id' => $id]) ?? throw new Aviso('Usuário não encontrado.');
        self::validarSenha($nova, $usuario['email']);
        Banco::transacao(static function () use ($id, $nova, $usuario): void {
            Banco::executar('UPDATE cms_usuarios SET senha = ?, sessao = sessao + 1 WHERE id = ?', [self::hash($nova), $id]);
            Banco::apagar('cms_recuperacoes', ['usuario_id' => $id]);
            Tentativas::limpar(['login:' . $usuario['email']]);
            Registro::anotar('trocou a senha', 'cms_usuarios', $id);
        });
    }

    public static function confereSenha(int $id, string $senha): bool
    {
        if (!Tentativas::permitir(["senha:$id"])) {
            throw new Aviso('Muitas tentativas. Espere 15 minutos e tente de novo.');
        }
        $certa = password_verify($senha, Banco::um('cms_usuarios', ['id' => $id])['senha'] ?? '');
        if ($certa) {
            Tentativas::limpar(["senha:$id"]);
        }

        return $certa;
    }

    private static function hash(string $senha): string
    {
        return password_hash($senha, PASSWORD_DEFAULT);
    }

    private static function email(string $email): string
    {
        $email = mb_strtolower(trim($email));
        if (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Aviso('Informe um e-mail válido.');
        }

        return $email;
    }

    private static function validar(string $nome, string $papel): void
    {
        if ($nome === '' || mb_strlen($nome) > 100) {
            throw new Aviso('Informe o nome, com até 100 letras.');
        }
        if (!isset(self::PAPEIS[$papel])) {
            throw new Aviso('Escolha um papel válido.');
        }
    }

    private static function validarSenha(string $senha, string $email): void
    {
        if (mb_strlen($senha) < self::SENHA_MINIMA) {
            throw new Aviso('A senha precisa ter pelo menos ' . self::SENHA_MINIMA . ' caracteres.');
        }
        if (strlen($senha) > 72) { // limite do bcrypt
            throw new Aviso('A senha é longa demais: use até 72 caracteres.');
        }
        if (mb_strtolower($senha) === $email || count(array_unique(mb_str_split($senha))) < 4) {
            throw new Aviso('Esta senha é fácil de adivinhar. Escolha outra.');
        }
    }
}
