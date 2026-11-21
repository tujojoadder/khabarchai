<?php

namespace App\Console\Commands;

use App\Support\MailDiagnostics;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class CheckMail extends Command
{
    protected $signature = 'mail:check';

    protected $description = 'Check configured SMTP connection, TLS and authentication without sending email';

    public function handle(): int
    {
        if (config('mail.default') !== 'smtp') {
            $this->error('Default mailer is not smtp. Check .env and clear cached configuration.');
            return self::FAILURE;
        }
        $host = (string) config('mail.mailers.smtp.host');
        if (! preg_match('/^[a-z0-9.-]+$/iD', $host)) {
            $this->error('SMTP host is missing or invalid.');
            return self::FAILURE;
        }
        if (! config('mail.mailers.smtp.username') || ! config('mail.mailers.smtp.password')) {
            $this->error('SMTP username or password is missing.');
            return self::FAILURE;
        }

        $this->line('SMTP host: '.$host.'; port: '.(int) config('mail.mailers.smtp.port'));
        $transport = null;
        try {
            config(['mail.mailers.smtp.timeout' => 20]);
            $transport = Mail::mailer('smtp')->getSymfonyTransport();
            if (! method_exists($transport, 'start')) {
                $this->error('SMTP transport cannot be checked by this command.');
                return self::FAILURE;
            }
            $transport->start();
            $this->info('SMTP_CONNECTION_TLS_AUTH_OK — কোনো email পাঠানো হয়নি।');
            $this->line('If reset still fails, retry once and inspect the latest Password reset delivery failed log category.');
            return self::SUCCESS;
        } catch (Throwable $error) {
            $this->error(json_encode(MailDiagnostics::context($error), JSON_UNESCAPED_SLASHES));
            return self::FAILURE;
        } finally {
            try {
                if ($transport && method_exists($transport, 'stop')) {
                    $transport->stop();
                }
            } catch (Throwable) {
                // Do not expose an SMTP transcript when the connection is already broken.
            }
        }
    }
}
