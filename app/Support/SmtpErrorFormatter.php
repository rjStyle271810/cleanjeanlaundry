<?php

namespace App\Support;

class SmtpErrorFormatter
{
    public static function format(\Throwable $e): string
    {
        $msg = $e->getMessage();

        if (preg_match('/(535|534|BadCredentials|Failed to authenticate|Username and Password not accepted|Authentication failed|Invalid login)/i', $msg)) {
            return 'SMTP username or password is incorrect. For Gmail, please use an App Password.';
        }

        if (preg_match('/(STARTTLS|SSL|TLS|certificate|stream_socket_enable_crypto|wrong version number)/i', $msg)) {
            return 'SMTP encryption failed. Please check your port and TLS/SSL encryption setting.';
        }

        if (preg_match('/(Connection could not be established|getaddrinfo|No such host|Connection refused|timed out|stream_socket_client)/i', $msg)) {
            return 'Could not connect to the SMTP server. Please check your SMTP host and port.';
        }

        if (preg_match('/(550|553|Sender address rejected|relaying denied|Mailbox unavailable)/i', $msg)) {
            return 'SMTP rejected the sender or recipient email address. Please verify the From Email Address.';
        }

        return 'Unable to send email. Please check your SMTP settings and try again.';
    }
}
