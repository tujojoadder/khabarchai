<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use Throwable;

class MailDiagnostics
{
    /** Classify errors without logging passwords, reset tokens, recipients or SMTP transcripts. */
    public static function context(Throwable $error): array
    {
        $message = strtolower($error->getMessage());
        $category = match (true) {
            $error instanceof QueryException && (str_contains($message, '42s02') || str_contains($message, 'no such table')) => 'database_missing_table',
            $error instanceof QueryException => 'database_error',
            str_contains($message, '535'), str_contains($message, 'authenticate'), str_contains($message, 'credentials') => 'smtp_authentication_rejected',
            str_contains($message, 'certificate'), str_contains($message, 'crypto'), str_contains($message, 'starttls') => 'smtp_tls_or_certificate_error',
            str_contains($message, 'timed out'), str_contains($message, 'timeout') => 'smtp_connection_timeout',
            str_contains($message, 'getaddrinfo'), str_contains($message, 'resolve host') => 'smtp_dns_error',
            str_contains($message, 'refused'), str_contains($message, 'could not be established'), str_contains($message, 'unable to connect') => 'smtp_connection_blocked_or_refused',
            str_contains($message, 'view ['), str_contains($message, 'no hint path') => 'email_template_error',
            str_contains($message, 'mailer'), str_contains($message, 'transport'), str_contains($message, 'address') => 'mail_configuration_or_transport_error',
            default => 'unclassified_error',
        };

        $context = ['category' => $category, 'exception' => get_class($error)];
        if (! ($error instanceof QueryException) && preg_match('/\b([45][0-9]{2})\b/', $message, $match)) {
            $context['smtp_status'] = $match[1];
        }

        return $context;
    }
}
