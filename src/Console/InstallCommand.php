<?php

namespace Acindyan\Anpay\Laravel\Console;

use Acindyan\Anpay\Anpay as Client;
use Acindyan\Anpay\Exceptions\AnpayException;
use Acindyan\Anpay\Exceptions\NotFoundException;
use Illuminate\Console\Command;

/** Writes the ANPAY_* lines to .env and checks the key works. */
class InstallCommand extends Command
{
    protected $signature = 'anpay:install {--url= : Your anpay address} {--key= : Secret key sk_test_… or sk_live_…}
        {--secret= : Webhook signing secret whsec_…} {--return= : Return URL on this site} {--no-check : Skip the connection check}';

    protected $description = 'Set up anpay: write .env and test the connection';

    public function handle(): int
    {
        $url = rtrim((string) ($this->option('url') ?: $this->ask('anpay address (e.g. https://pay.example.lk)', config('anpay.base_url'))), '/');
        $key = (string) ($this->option('key') ?: $this->secret('Secret key (sk_test_… or sk_live_…)'));
        $secret = (string) ($this->option('secret') ?: $this->secret('Webhook signing secret (whsec_…)'));
        $return = (string) ($this->option('return') ?: $this->ask('Return URL on this site', rtrim((string) config('app.url'), '/').'/anpay/return'));

        if (! $this->option('no-check')) {
            try {
                (new Client($key, ['base_url' => $url, 'max_retries' => 0, 'timeout' => 15]))->checkoutSessions->retrieve('cs_connection_check');
            } catch (NotFoundException) {
                // Reached anpay and the key was accepted: there is just no such session.
            } catch (AnpayException $e) {
                $this->error('Could not use that key at '.$url.': '.$e->getMessage());

                return self::FAILURE;
            }
            $this->info('Connected to anpay ('.(str_contains($key, '_live_') ? 'live' : 'test').' mode).');
        }

        $this->writeEnv(['ANPAY_URL' => $url, 'ANPAY_KEY' => $key, 'ANPAY_WEBHOOK_SECRET' => $secret, 'ANPAY_RETURN_URL' => $return]);
        $this->info('Saved to .env. In anpay, set this site\'s webhook URL to '.rtrim((string) config('app.url'), '/').'/'.ltrim(config('anpay.webhook.path', 'anpay/webhook'), '/'));
        $this->line('Make sure '.$return.' is in the site\'s allowed return URLs.');

        return self::SUCCESS;
    }

    private function writeEnv(array $values): void
    {
        $path = $this->laravel->environmentFilePath();
        $env = is_file($path) ? (string) file_get_contents($path) : '';
        foreach ($values as $k => $v) {
            $line = $k.'='.(preg_match('/[\s#"\'$]/', $v) ? '"'.addcslashes($v, '"\\').'"' : $v);
            $env = preg_match("/^{$k}=.*/m", $env) ? preg_replace("/^{$k}=.*/m", $line, $env) : rtrim($env)."\n".$line."\n";
        }
        file_put_contents($path, $env);
    }
}
