<?php

namespace App\Providers;

use Illuminate\Database\Connectors\PostgresConnector;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind('db.connector.pgsql', function () {
            return new class extends PostgresConnector
            {
                protected function getDsn(array $config): string
                {
                    $dsn = parent::getDsn($config);
                    $host = $config['host'] ?? '';

                    if (is_string($host) && str_ends_with($host, '.neon.tech') && ! str_contains($dsn, 'options=')) {
                        $endpoint = preg_replace('/-pooler$/', '', strtok($host, '.') ?: '');
                        if ($endpoint !== '') {
                            $dsn .= ";options='endpoint={$endpoint}'";
                        }
                    }

                    return $dsn;
                }
            };
        });
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();
    }
}
