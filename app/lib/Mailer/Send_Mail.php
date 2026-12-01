<?php
/** Envía correo por SMTP y permite al llamador informar si falló. */
function Send_Mail($to, $subject, $body, $host, $username, $password, $port, $secure): bool
{
    global $db;
    require_once __DIR__ . '/class.phpmailer.php';
    require_once XC_ROOT . '/app/config/config.php';

    $query = $db->query("SELECT * FROM system WHERE item='site_name'");
    $row = $query ? $query->fetch_array(MYSQLI_ASSOC) : null;
    $siteName = ($row['content'] ?? '') !== '' ? $row['content'] : 'CyberOne';

    try {
        $mail = new PHPMailer();
        $mail->IsSMTP(true);
        $mail->IsHTML(true);
        $mail->CharSet = 'UTF-8';
        $mail->SMTPAuth = true;
        $mail->Host = $host;
        $mail->Port = $port;
        $mail->SMTPSecure = $secure;
        $mail->Username = $username;
        $mail->Password = $password;
        // SetFrom ya añade Reply-To automáticamente en esta versión.
        if (!$mail->SetFrom($username, $siteName . ' Team')
            || !$mail->AddAddress($to, $to)) {
            error_log('[CyberOne] No se pudo preparar el correo.');
            return false;
        }
        $mail->Subject = $subject;
        $mail->MsgHTML($body);
        if (!$mail->Send()) {
            error_log('[CyberOne] No se pudo enviar el correo por SMTP.');
            return false;
        }
        return true;
    } catch (Throwable $e) {
        // No registrar credenciales SMTP ni el contenido de los enlaces.
        error_log('[CyberOne] Error al enviar correo por SMTP.');
        return false;
    }
}
