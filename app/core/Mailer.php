<?php

namespace App\Core;

use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;

class Mailer
{
    /** Fichier ou sont copies les e-mails en mode debug (envoi simule). */
    public const LOG_FILE = __DIR__ . '/../../storage/logs/mail.log';

    public static function send(string $toEmail, string $toName, string $subject, string $htmlBody): bool
    {
        $fullConfig = require __DIR__ . '/../config/config.php';
        $config = $fullConfig['mail'];
        $debug = (bool) $fullConfig['app']['debug'];

        // Envoi simule : en mode debug, chaque e-mail est aussi ecrit dans storage/logs/mail.log
        // (permet de suivre les liens sans boite mail reelle et sans rien afficher a l'ecran).
        if ($debug) {
            self::writeLog($toEmail, $subject, $htmlBody);
        }

        // Pas de compte SMTP configure : l'envoi simule (log) suffit en developpement.
        if ($config['host'] === '' || trim($config['username']) === '') {
            return $debug;
        }

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = $config['host'];
            $mail->Port = $config['port'];
            $mail->SMTPAuth = true;
            $mail->Username = $config['username'];
            $mail->Password = $config['password'];
            $mail->SMTPSecure = $config['encryption'];
            $mail->CharSet = 'UTF-8';

            $mail->setFrom($config['from_address'], $config['from_name']);
            $mail->addAddress($toEmail, $toName);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;
            $mail->AltBody = strip_tags($htmlBody);

            $mail->send();
            return true;
        } catch (PHPMailerException $e) {
            error_log('Mailer: envoi echoue vers ' . $toEmail . ' - ' . $mail->ErrorInfo);
            return false;
        }
    }

    private static function writeLog(string $toEmail, string $subject, string $htmlBody): void
    {
        $dir = dirname(self::LOG_FILE);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $entry = '[' . date('Y-m-d H:i:s') . "] A : $toEmail\nSujet : $subject\n"
            . html_entity_decode(strip_tags(str_replace(['</p>', '<br>'], "\n", $htmlBody)))
            . "\n----------------------------------------\n";
        @file_put_contents(self::LOG_FILE, $entry, FILE_APPEND | LOCK_EX);
    }
}
