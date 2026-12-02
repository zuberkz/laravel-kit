<?php

namespace Zuber\Kit\Modules\Seo\Commands;

use Illuminate\Console\Command;
use Zuber\Kit\Modules\Seo\Exceptions\IndexNowUnavailableException;
use Zuber\Kit\Modules\Seo\Services\IndexNowService;

/**
 * Отправка адресов в IndexNow. Без аргументов — адреса sitemap, изменённые за --since минут (так её
 * каждые 10 минут запускает планировщик на проде, окно шире — правка на стыке запусков не теряется); --all — весь sitemap один раз после подключения.
 */
final class IndexNowCommand extends Command
{
    protected $signature = 'kit:indexnow
        {urls?* : Полные адреса страниц сайта}
        {--all : Все адреса sitemap}
        {--since=15 : Адреса sitemap, изменённые за столько минут}';

    protected $description = 'Сообщить Bing, Яндексу и другим поисковикам об изменённых страницах (IndexNow)';

    public function handle(IndexNowService $indexNow): int
    {
        if (! $indexNow->isConfigured()) {
            $this->components->error(__('IndexNow выключен: задайте kit.seo.indexnow_key (openssl rand -hex 16).'));

            return self::FAILURE;
        }

        $urls = $this->urls($indexNow);

        if ($urls === []) {
            $this->components->info(__('Изменённых адресов нет.'));

            return self::SUCCESS;
        }

        try {
            $this->components->info(__('Отправлено в IndexNow: :count', ['count' => $indexNow->submit($urls)]));
        } catch (IndexNowUnavailableException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * @return array<int, string>
     */
    private function urls(IndexNowService $indexNow): array
    {
        $urls = array_values(array_filter((array) $this->argument('urls'), 'is_string'));

        return match (true) {
            $urls !== [] => $urls,
            (bool) $this->option('all') => $indexNow->all(),
            default => $indexNow->changedSince(now()->subMinutes(max(1, (int) $this->option('since')))),
        };
    }
}
