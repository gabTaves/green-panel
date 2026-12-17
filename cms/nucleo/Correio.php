<?php

declare(strict_types=1);

namespace Cms;

use PHPMailer\PHPMailer\PHPMailer;

/** Envia e-mail pelo SMTP do mail/.env. Com CMS_EMAIL=arquivo, grava em dados/emails/. */
final class Correio
{
    public static function enviar(string $para, string $assunto, string $texto): void
    {
        if (Config::ler('CMS_EMAIL', 'smtp') === 'arquivo') {
            self::gravarEmArquivo("Para: $para\nAssunto: $assunto\n\n$texto\n");

            return;
        }
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->CharSet = PHPMailer::CHARSET_UTF8;
        $mail->Host = Config::ler('SMTP_HOST');
        $mail->Port = (int) Config::ler('SMTP_PORT', '587');
        $mail->SMTPSecure = Config::ler('SMTP_SECURE', PHPMailer::ENCRYPTION_STARTTLS);
        $mail->SMTPAuth = true;
        $mail->Username = Config::ler('SMTP_USER');
        $mail->Password = Config::ler('SMTP_PASS');
        $mail->Timeout = 15;
        $mail->setFrom(Config::ler('MAIL_FROM'), Config::ler('MAIL_FROM_NAME'));
        $mail->addAddress($para);
        $mail->Subject = $assunto;
        $mail->Body = $texto;
        $mail->send();
    }

    /** Para testar no computador, sem servidor de e-mail. */
    private static function gravarEmArquivo(string $mensagem): void
    {
        $pasta = Config::raiz('dados/emails');
        if (!is_dir($pasta)) {
            mkdir($pasta, 0700, true);
        }
        $nome = date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.txt';
        file_put_contents("$pasta/$nome", $mensagem);
    }
}
