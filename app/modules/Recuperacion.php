<?php
namespace Server\Modules;

/** Solicitudes de recuperación y reenvío de activación por correo. */
trait Recuperacion
{
    private function xcAccountConfig(): array
    {
        global $db;
        $result = $db->query('SELECT * FROM config');
        return ($result ? $result->fetch_array(MYSQLI_ASSOC) : null) ?: [];
    }

    private function xcAccountUser(string $email): ?array
    {
        global $db;
        $stmt = $db->prepare('SELECT id, user_email, estatus, code FROM users WHERE user_email=? LIMIT 1');
        if (!$stmt) return null;
        $stmt->bind_param('s', $email);
        $ok = $stmt->execute();
        $result = $ok ? $stmt->get_result() : false;
        $row = $result ? $result->fetch_array(MYSQLI_ASSOC) : null;
        $stmt->close();
        return is_array($row) ? $row : null;
    }

    private function xcAccountTemplate(string $name): string
    {
        global $db;
        $stmt = $db->prepare('SELECT code FROM mail_templates WHERE name=? LIMIT 1');
        if (!$stmt) return '';
        $stmt->bind_param('s', $name);
        $result = $stmt->execute() ? $stmt->get_result() : false;
        $row = $result ? $result->fetch_array(MYSQLI_ASSOC) : null;
        $stmt->close();
        return (string) ($row['code'] ?? '');
    }

    private function xcAccountStoreCode(int $id, string $code, ?string $expected = null): bool
    {
        global $db;
        $sql = 'UPDATE users SET code=? WHERE id=?';
        if ($expected !== null) $sql .= ' AND BINARY code=?';
        $stmt = $db->prepare($sql);
        if (!$stmt) return false;
        if ($expected === null) $stmt->bind_param('si', $code, $id);
        else $stmt->bind_param('sis', $code, $id, $expected);
        $ok = $stmt->execute() && $stmt->affected_rows === 1;
        $stmt->close();
        return $ok;
    }

    private function xcAccountSend(string $email, string $subject, string $template, string $placeholder, string $link, array $config): bool
    {
        require_once XC_ROOT . '/app/lib/Mailer/Send_Mail.php';
        $body = str_replace(
            ['{var_site_name}', $placeholder],
            [htmlspecialchars((string) getvar('site_name'), ENT_QUOTES, 'UTF-8'), htmlspecialchars($link, ENT_QUOTES, 'UTF-8')],
            $template
        );
        return Send_Mail($email, $subject, $body, $config['smtp_host'] ?? '',
            $config['smtp_user'] ?? '', $config['smtp_pass'] ?? '', $config['smtp_port'] ?? 25, $config['smtp_secure'] ?? '');
    }

    function rpass()
    {
        global $POST, $POST_RAW, $ret;
        require_once XC_ROOT . '/app/lib/AccountLinks.php';
        $email = is_string($POST_RAW['email_us'] ?? null) ? $POST_RAW['email_us'] : (string) ($POST['email_us'] ?? '');
        $user = $this->xcAccountUser($email);
        if (!$user) { $ret['exe'][] = 'rpass_error|0'; return; }
        $config = $this->xcAccountConfig();
        // Las cuentas antiguas creadas con reg_mail=0 podían tener estatus 0.
        if ((int) ($config['reg_mail'] ?? 0) === 1 && (int) $user['estatus'] === 0) {
            $ret['exe'][] = 'rpass_error|1';
            return;
        }
        $issued = xc_recovery_issue();
        $link = xc_account_email_link('recuperar/' . $issued['token']);
        $template = $this->xcAccountTemplate('recover_pass_link');
        if ($link === null || strpos($template, '{var_confirm_link}') === false) {
            error_log('[CyberOne] La URL pública o la plantilla de recuperación no están configuradas.');
            $ret['exe'][] = 'rpass_error|2';
            return;
        }
        $id = (int) $user['id'];
        $old = (string) $user['code'];
        if (!$this->xcAccountStoreCode($id, $issued['record'])) {
            $ret['exe'][] = 'rpass_error|2';
            return;
        }
        if (!$this->xcAccountSend($email, 'Verificacion de cambio de clave', $template, '{var_confirm_link}', $link, $config)) {
            // No invalidar una solicitud anterior si el nuevo envío ha fallado.
            $this->xcAccountStoreCode($id, $old, $issued['record']);
            $ret['exe'][] = 'rpass_error|2';
            return;
        }
        $ret['exe'][] = 'signup|2';
    }

    function rcode()
    {
        global $POST, $POST_RAW, $ret;
        require_once XC_ROOT . '/app/lib/AccountLinks.php';
        $email = is_string($POST_RAW['email_us'] ?? null) ? $POST_RAW['email_us'] : (string) ($POST['email_us'] ?? '');
        $user = $this->xcAccountUser($email);
        if (!$user) { $ret['exe'][] = 'rcode_error|0'; return; }
        if ((int) $user['estatus'] === 1) { $ret['exe'][] = 'rcode_error|1'; return; }
        $config = $this->xcAccountConfig();
        $activation = bin2hex(random_bytes(16));
        $link = xc_account_email_link('activar/' . $activation);
        $template = $this->xcAccountTemplate('register');
        if ($link === null || strpos($template, '{var_varification_link}') === false) {
            error_log('[CyberOne] La URL pública o la plantilla de activación no están configuradas.');
            $ret['exe'][] = 'rcode_error|2';
            return;
        }
        $id = (int) $user['id'];
        $old = (string) $user['code'];
        if (!$this->xcAccountStoreCode($id, $activation)) {
            $ret['exe'][] = 'rcode_error|2';
            return;
        }
        if (!$this->xcAccountSend($email, 'Verificacion de Email', $template, '{var_varification_link}', $link, $config)) {
            $this->xcAccountStoreCode($id, $old, $activation);
            $ret['exe'][] = 'rcode_error|2';
            return;
        }
        $ret['exe'][] = 'signup|3';
    }
}
