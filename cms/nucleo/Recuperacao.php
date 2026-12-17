<?php

declare(strict_types=1);

namespace Cms;

/** Recuperação de senha. No banco fica só o hash do código, que vale 1 hora e uma única vez. */
final class Recuperacao
{
    private const VALIDADE = 3600; // segundos
    private const PEDIDOS_POR_IP = 10; // por hora
    private const PEDIDOS_POR_EMAIL = 3;

    /** Nunca diz se o e-mail existe. $endereco é a URL do painel. */
    public static function pedir(string $email, string $endereco): void
    {
        $email = mb_strtolower(trim($email));
        $podePeloIp = Tentativas::permitir(['recuperar-ip:' . Tentativas::ip()], self::PEDIDOS_POR_IP, self::VALIDADE);
        if (!$podePeloIp || !Tentativas::permitir(["recuperar:$email"], self::PEDIDOS_POR_EMAIL, self::VALIDADE)) {
            return;
        }
        $usuario = Banco::um('cms_usuarios', ['email' => $email, 'ativo' => 1]);
        if (!$usuario) {
            return;
        }
        $codigo = bin2hex(random_bytes(32));
        Banco::transacao(static function () use ($usuario, $codigo): void {
            Banco::apagar('cms_recuperacoes', ['expira_em <' => agora()]);
            Banco::apagar('cms_recuperacoes', ['usuario_id' => $usuario['id']]);
            Banco::inserir('cms_recuperacoes', [
                'usuario_id' => $usuario['id'],
                'codigo' => hash('sha256', $codigo),
                'expira_em' => agora(self::VALIDADE),
            ]);
        });
        try {
            $link = "$endereco?p=redefinir&codigo=$codigo";
            Correio::enviar($email, t('email.assunto'), t('email.texto', $usuario['nome'], $link));
        } catch (\Throwable $erro) {
            error_log('cms, recuperação de senha: ' . $erro->getMessage());
        }
    }

    public static function valida(string $codigo): bool
    {
        return self::buscar($codigo) !== null;
    }

    public static function redefinir(string $codigo, string $nova): void
    {
        Banco::transacao(static function () use ($codigo, $nova): void {
            $pedido = self::buscar($codigo) ?? throw new Aviso(t('erro.link'));
            Usuarios::trocarSenha((int) $pedido['usuario_id'], $nova);
        });
    }

    /** @return array<string, mixed>|null */
    private static function buscar(string $codigo): ?array
    {
        return Banco::um('cms_recuperacoes', ['codigo' => hash('sha256', $codigo), 'expira_em >' => agora()]);
    }
}
