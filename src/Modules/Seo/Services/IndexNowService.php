<?php

namespace Zuber\Kit\Modules\Seo\Services;

use DateTimeInterface;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Collection;
use Zuber\Kit\Modules\Seo\Clients\IndexNowClient;
use Zuber\Kit\Modules\Seo\Data\SitemapUrlData;
use Zuber\Kit\Modules\Seo\Exceptions\IndexNowUnavailableException;
use Zuber\Kit\Modules\Seo\Support\CanonicalUrlSupport;

/**
 * IndexNow: сообщает поисковикам об изменённых адресах сайта. Что изменилось, видно по lastModified
 * разделов sitemap (SitemapSourceInterface), поэтому разделам сайта своих хуков не нужно.
 */
final readonly class IndexNowService
{
    private const int BATCH = 10000;

    public function __construct(
        private SitemapService $sitemap,
        private IndexNowClient $client,
        #[Config('kit.seo.indexnow_key')]
        private ?string $key = null,
        #[Config('app.url')]
        private ?string $appUrl = null,
    ) {}

    public function isConfigured(): bool
    {
        return is_string($this->key) && preg_match('/^[A-Za-z0-9-]{8,128}$/', $this->key) === 1;
    }

    public function isKey(string $key): bool
    {
        return $this->isConfigured() && hash_equals((string) $this->key, $key);
    }

    /**
     * Адреса sitemap, изменённые с этого момента; без даты изменения адрес не попадает.
     *
     * @return array<int, string>
     */
    public function changedSince(DateTimeInterface $since): array
    {
        return $this->urls()
            ->filter(fn (SitemapUrlData $url): bool => $url->lastModified !== null && $url->lastModified >= $since)
            ->map(fn (SitemapUrlData $url): string => $url->url)
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public function all(): array
    {
        return $this->urls()->map(fn (SitemapUrlData $url): string => $url->url)->values()->all();
    }

    /**
     * @param array<int, string> $urls
     *
     * @throws IndexNowUnavailableException
     *
     * @return int сколько адресов отправлено
     */
    public function submit(array $urls): int
    {
        if (! $this->isConfigured()) {
            throw IndexNowUnavailableException::because(__('не задан ключ kit.seo.indexnow_key'));
        }

        $base = (string) $this->appUrl;
        $urls = collect($urls)->unique()->values();

        $urls->chunk(self::BATCH)->each(fn (Collection $batch) => $this->client->submit(
            (string) parse_url($base, PHP_URL_HOST),
            (string) $this->key,
            CanonicalUrlSupport::make($base, '/' . $this->key . '.txt'),
            $batch->values()->all(),
        ));

        return $urls->count();
    }

    /**
     * @return Collection<int, SitemapUrlData>
     */
    private function urls(): Collection
    {
        return collect($this->sitemap->urls());
    }
}
