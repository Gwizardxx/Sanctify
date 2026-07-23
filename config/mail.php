<?php

/**
 * --------------------------------------------------------
 * Sanctify Mail Configuration
 * --------------------------------------------------------
 * Centralized email configuration using PHPMailer.
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

/*
|--------------------------------------------------------------------------
| Mail Configuration
|--------------------------------------------------------------------------
|
| Replace these with your SMTP provider credentials.
|
*/

define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_PORT', 587);

define('MAIL_USERNAME', 'your-email@gmail.com');
define('MAIL_PASSWORD', 'YOUR_APP_PASSWORD');

define('MAIL_FROM', 'your-email@gmail.com');
define('MAIL_FROM_NAME', 'Sanctify');

define('MAIL_ENCRYPTION', PHPMailer::ENCRYPTION_STARTTLS);

/**
 * Returns a configured PHPMailer instance.
 *
 * @return PHPMailer
 */
function getMailer(): PHPMailer
{
    $mail = new PHPMailer(true);

    $mail->isSMTP();

    $mail->Host = MAIL_HOST;

    $mail->SMTPAuth = true;

    $mail->Username = MAIL_USERNAME;

    $mail->Password = MAIL_PASSWORD;

    $mail->SMTPSecure = MAIL_ENCRYPTION;

    $mail->Port = MAIL_PORT;

    $mail->CharSet = 'UTF-8';

    $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);

    $mail->isHTML(true);

    return $mail;
}

/**
 * Send an email.
 *
 * @param string $to
 * @param string $name
 * @param string $subject
 * @param string $body
 * @return bool
 */

function sendMail(
    string $to,
    string $name,
    string $subject,
    string $body
): bool {

    try {

        $mail = getMailer();

        $mail->addAddress($to, $name);

        $mail->Subject = $subject;

        $mail->Body = $body;

        return $mail->send();

    } catch (Exception $e) {

        error_log($e->getMessage());

        return false;

    }

}