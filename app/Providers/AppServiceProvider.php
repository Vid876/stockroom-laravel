<?php

namespace App\Providers;

use App\Inventory\Inventory;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(Inventory::class, fn () => new Inventory(storage_path('app/private')));

        if (blank(config('app.key'))) {
            config(['app.key' => $this->installationKey()]);
        }
    }

    /**
     * Give each extracted copy a private key without shipping a shared secret.
     */
    private function installationKey(): string
    {
        $file = fopen(storage_path('app/private/app.key'), 'c+');

        try {
            if (! flock($file, LOCK_EX)) {
                throw new RuntimeException('Cannot lock the application key.');
            }

            $key = stream_get_contents($file);
            if ($key === '') {
                $key = 'base64:'.base64_encode(Encrypter::generateKey(config('app.cipher')));
                if (fwrite($file, $key) !== strlen($key)) {
                    throw new RuntimeException('Cannot save the application key.');
                }
            }

            return $key;
        } finally {
            fclose($file);
        }
    }
}
