<?php

declare(strict_types=1);

namespace Cms;

/** Quem pode entrar no painel: cadastro, papéis e senhas. */
final class Usuarios
{
    public const PAPEIS = ['administrador', 'editor'];
    public const SENHA_MINIMA = 10;
    private const SENHA_MAXIMA = 72; // o bcrypt ignora o que passa disso
    private const LETRAS_DIFERENTES = 4; // recusa senhas como "aaaaaaaaaa"

    public static function criar(string $nome, string $email, string $senha, string $papel): int
    {
        $nome = trim($nome);
        $email = self::email($email);
        self::validar($nome, $papel);
        self::validarSenha($senha, $email);

        return Banco::transacao(static function () use ($nome, $email, $senha, $papel): int {
            if (Banco::um('cms_usuarios', ['email' => $email])) {
                throw new Aviso(t('erro.email_repetido'));
            }
            $dados = [
                'nome' => $nome,
                'email' => $email,
                'senha' => self::hash($senha),
                'papel' => $papel,
                'ativo' => 1,
                'sessao' => 1,
                'criado_em' => agora(),
            ];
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
            $antes = Banco::um('cms_usuarios', ['id' => $id]) ?? throw new Aviso(t('erro.usuario_sumiu'));
            $depois = ['nome' => $nome, 'papel' => $papel, 'ativo' => (int) $ativo];
            Banco::atualizar('cms_usuarios', $depois, ['id' => $id]);
            if (!Banco::contar('cms_usuarios', ['papel' => 'administrador', 'ativo' => 1])) {
                throw new Aviso(t('erro.sem_administrador'));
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
            throw new Aviso(t('erro.tentativas'));
        }
        $usuario = Banco::um('cms_usuarios', ['email' => $email]);
        // Sem usuário, gera um hash: a demora é parecida e não revela quem existe
        $certa = $usuario ? password_verify($senha, $usuario['senha']) : self::hash($senha) === '';
        if (!$usuario || !$certa || !$usuario['ativo']) {
            throw new Aviso(t('erro.login'));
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
        $usuario = Banco::um('cms_usuarios', ['id' => $id]) ?? throw new Aviso(t('erro.usuario_sumiu'));
        self::validarSenha($nova, $usuario['email']);
        Banco::transacao(static function () use ($id, $nova, $usuario): void {
            Banco::executar(
                'UPDATE cms_usuarios SET senha = ?, sessao = sessao + 1 WHERE id = ?',
                [self::hash($nova), $id]
            );
            Banco::apagar('cms_recuperacoes', ['usuario_id' => $id]);
            Tentativas::limpar(['login:' . $usuario['email']]);
            Registro::anotar('trocou_senha', 'cms_usuarios', $id);
        });
    }

    public static function confereSenha(int $id, string $senha): bool
    {
        if (!Tentativas::permitir(["senha:$id"])) {
            throw new Aviso(t('erro.tentativas'));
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
            throw new Aviso(t('erro.email'));
        }

        return $email;
    }

    private static function validar(string $nome, string $papel): void
    {
        if ($nome === '' || mb_strlen($nome) > 100) {
            throw new Aviso(t('erro.nome'));
        }
        if (!in_array($papel, self::PAPEIS, true)) {
            throw new Aviso(t('erro.papel'));
        }
    }

    private static function validarSenha(string $senha, string $email): void
    {
        if (mb_strlen($senha) < self::SENHA_MINIMA) {
            throw new Aviso(t('erro.senha_curta', self::SENHA_MINIMA));
        }
        if (strlen($senha) > self::SENHA_MAXIMA) {
            throw new Aviso(t('erro.senha_longa', self::SENHA_MAXIMA));
        }
        $repetitiva = count(array_unique(mb_str_split($senha))) < self::LETRAS_DIFERENTES;
        if ($repetitiva || mb_strtolower($senha) === $email) {
            throw new Aviso(t('erro.senha_facil'));
        }
    }
}
