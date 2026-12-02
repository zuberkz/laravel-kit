<?php

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Zuber\Kit\Modules\Seo\Contracts\SitemapSourceInterface;
use Zuber\Kit\Modules\Seo\Data\SitemapUrlData;

const INDEXNOW_ENDPOINT = 'https://api.indexnow.org/indexnow';

beforeEach(function (): void {
    config(['app.url' => 'https://example.kz']);
    Http::preventStrayRequests();

    app()->instance('test.indexnow.sitemap', new class implements SitemapSourceInterface
    {
        public function urls(): iterable
        {
            yield new SitemapUrlData('/');
            yield new SitemapUrlData('/blog/new', Carbon::now()->subMinutes(5));
            yield new SitemapUrlData('/blog/earlier', Carbon::now()->subMinutes(40));
            yield new SitemapUrlData('/blog/old', Carbon::now()->subDays(3));
        }
    });
    app()->tag(['test.indexnow.sitemap'], SitemapSourceInterface::TAG);
});

it('serves the key file only for the configured key', function (): void {
    $this->get('/kit-test-indexnow-key.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertContent('kit-test-indexnow-key');

    $this->get('/another-key-value.txt')->assertNotFound();
});

it('hides the key file when IndexNow is switched off', function (): void {
    config(['kit.seo.indexnow_key' => null]);

    $this->get('/kit-test-indexnow-key.txt')->assertNotFound();
});

it('submits the sitemap urls changed in the last 15 minutes with the key location', function (): void {
    Http::fake([INDEXNOW_ENDPOINT => Http::response(null, 202)]);

    $this->artisan('kit:indexnow')
        ->expectsOutputToContain('Отправлено в IndexNow: 1')
        ->assertSuccessful();

    Http::assertSent(fn (Request $request): bool => $request->url() === INDEXNOW_ENDPOINT
        && $request['host'] === 'example.kz'
        && $request['key'] === 'kit-test-indexnow-key'
        && $request['keyLocation'] === 'https://example.kz/kit-test-indexnow-key.txt'
        && $request['urlList'] === ['https://example.kz/blog/new']);
});

it('submits the whole sitemap or the given urls', function (): void {
    Http::fake([INDEXNOW_ENDPOINT => Http::response(null, 200)]);

    $this->artisan('kit:indexnow', ['--all' => true])->assertSuccessful();
    $this->artisan('kit:indexnow', ['urls' => ['https://example.kz/contacts']])->assertSuccessful();

    Http::assertSent(fn (Request $request): bool => $request['urlList'] === ['https://example.kz', 'https://example.kz/blog/new', 'https://example.kz/blog/earlier', 'https://example.kz/blog/old']);
    Http::assertSent(fn (Request $request): bool => $request['urlList'] === ['https://example.kz/contacts']);
});

it('sends nothing when nothing changed', function (): void {
    $this->artisan('kit:indexnow', ['--since' => 1])
        ->expectsOutputToContain('Изменённых адресов нет')
        ->assertSuccessful();

    Http::assertNothingSent();
});

it('fails with the reason when IndexNow refuses the urls', function (): void {
    Http::fake([INDEXNOW_ENDPOINT => Http::response(null, 403)]);

    $this->artisan('kit:indexnow')
        ->expectsOutputToContain('файл ключа не открывается')
        ->assertFailed();
});

it('refuses to run without a key', function (): void {
    config(['kit.seo.indexnow_key' => null]);

    $this->artisan('kit:indexnow')->expectsOutputToContain('IndexNow выключен')->assertFailed();

    Http::assertNothingSent();
});

it('schedules the submission every 10 minutes in production only', function (): void {
    $scheduled = fn (): bool => collect(app(Schedule::class)->events())
        ->contains(fn (Event $event): bool => str_contains((string) $event->command, 'kit:indexnow') && $event->expression === '*/10 * * * *');

    expect($scheduled())->toBeFalse();

    app()->forgetInstance(Schedule::class);
    app()->detectEnvironment(fn (): string => 'production');

    expect($scheduled())->toBeTrue();
});
