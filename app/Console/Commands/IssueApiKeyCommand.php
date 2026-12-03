<?php

namespace App\Console\Commands;

use App\Models\ApiKey;
use Illuminate\Console\Command;

class IssueApiKeyCommand extends Command
{
    protected $signature = 'api-key:issue {name : A label so you can tell keys apart later}';

    protected $description = 'Create an API key for the lead intake endpoint and print it once';

    public function handle(): int
    {
        [$key, $plain] = ApiKey::issue((string) $this->argument('name'));

        $this->info('Created API key #'.$key->getKey().' "'.$key->name.'".');
        $this->line($plain);
        $this->comment('This is the only time the key is shown. Only its SHA-256 hash is stored.');

        return self::SUCCESS;
    }
}
