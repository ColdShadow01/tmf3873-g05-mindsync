<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function sendMindSyncEmail(
    string $recipientEmail,
    string $recipientName,
    string $subject,
    string $body
): bool {
    $autoloadPath = __DIR__ . '/../vendor/autoload.php';
    $configPath   = __DIR__ . '/mail.php';

    if (!file_exists($autoloadPath) || !file_exists($configPath)) {
        error_log('MindSync email skipped: vendor/autoload.php or config/mail.php is missing.');
        return false;
    }

    require_once $autoloadPath;
    $mailConfig = require $configPath;

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = $mailConfig['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $mailConfig['username'];
        $mail->Password   = $mailConfig['password'];
        $mail->SMTPSecure = $mailConfig['encryption'];
        $mail->Port       = $mailConfig['port'];

        $mail->setFrom($mailConfig['from_email'], $mailConfig['from_name']);
        $mail->addAddress($recipientEmail, $recipientName);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags($body);

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('MindSync email error: ' . $mail->ErrorInfo);
        return false;
    }
}