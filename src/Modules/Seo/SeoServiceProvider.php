<?php

namespace Zuber\Kit\Modules\Seo;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Support\ServiceProvider;
use Zuber\Kit\Modules\Seo\Commands\IndexNowCommand;
use Zuber\Kit\Modules\Seo\Contracts\SitemapSourceInterface;
use Zuber\Kit\Modules\Seo\Http\Middleware\NoIndexOutsideProductionMiddleware;
use Zuber\Kit\Modules\Seo\Services\SitemapService;

/**
 * robots.txt, sitemap.xml и llms.txt из разделов с тегом SitemapSourceInterface::TAG, noindex вне прода,
 * IndexNow: файл ключа и отправка изменённых адресов каждые 10 минут на проде.
 */
final class SeoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->when(SitemapService::class)
            ->needs('$sources')
            ->giveTagged(SitemapSourceInterface::TAG);
    }

    public function boot(Repository $config): void
    {
        $this->app->make(HttpKernel::class)->pushMiddleware(NoIndexOutsideProductionMiddleware::class);

        if ($config->get('kit.seo.routes') === true && ! $this->app->routesAreCached()) {
            $this->loadRoutesFrom(__DIR__ . '/../../../routes/seo.php');
        }

        // Файл ключа нужен и сайтам со своим sitemap (kit.seo.routes = false)
        if (filled($config->get('kit.seo.indexnow_key')) && ! $this->app->routesAreCached()) {
            $this->loadRoutesFrom(__DIR__ . '/../../../routes/indexnow.php');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([IndexNowCommand::class]);
        }

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) use ($config): void {
            if (filled($config->get('kit.seo.indexnow_key')) && $this->app->isProduction()) {
                $schedule->command(IndexNowCommand::class)->everyTenMinutes()->withoutOverlapping();
            }
        });
    }
}
