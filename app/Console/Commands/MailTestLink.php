<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;

class MailTestLink extends Command
{
    protected $signature = 'mail:test-link {recipient : Initial recipient, editable on the private test page} {--minutes=30 : Link lifetime, between 1 and 60 minutes}';

    protected $description = 'Create a temporary private link to test SMTP delivery from a temporary private page';

    public function handle(): int
    {
        $recipient = (string) $this->argument('recipient');
        $minutes = (string) $this->option('minutes');
        $validator = Validator::make(compact('recipient', 'minutes'), ['recipient' => ['required', 'email:rfc', 'max:254'], 'minutes' => ['required', 'integer', 'between:1,60']]);
        if ($validator->fails()) {
            $this->error('Enter a valid email address and a lifetime between 1 and 60 minutes.');

            return self::FAILURE;
        }
        $this->line(URL::temporarySignedRoute('mail.diagnostics', now()->addMinutes((int) $minutes), ['to' => $recipient]));
        $this->info('Private link valid for '.$minutes.' minutes. Open it in your browser; the email is sent only when you press the send button.');

        return self::SUCCESS;
    }
}
