<?php

namespace Zuber\Kit\Modules\Seo\Clients;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Zuber\Kit\Modules\Seo\Exceptions\IndexNowUnavailableException;

/**
 * Клиент IndexNow (https://www.indexnow.org/documentation) — только транспорт: общий адрес передаёт
 * адреса всем участникам (Bing, Яндекс, Seznam, Naver…), до 10 000 за запрос.
 */
final readonly class IndexNowClient
{
    private const string ENDPOINT = 'https://api.indexnow.org/indexnow';

    /**
     * @param array<int, string> $urls
     *
     * @throws IndexNowUnavailableException
     */
    public function submit(string $host, string $key, string $keyLocation, array $urls): void
    {
        try {
            // Только IPv4: api.indexnow.org отдаёт и AAAA-запись, а на хостинге с неработающим IPv6
            // соединение висело до таймаута — отправка падала, хотя по IPv4 сервис отвечает сразу
            Http::acceptJson()->timeout(30)->withOptions(['force_ip_resolve' => 'v4'])->post(self::ENDPOINT, [
                'host' => $host,
                'key' => $key,
                'keyLocation' => $keyLocation,
                'urlList' => $urls,
            ])->throw();
        } catch (RequestException $e) {
            throw IndexNowUnavailableException::because(self::reason($e->response->status()), $e);
        } catch (ConnectionException $e) {
            throw IndexNowUnavailableException::because($e->getMessage(), $e);
        }
    }

    private static function reason(int $status): string
    {
        return match ($status) {
            400 => __('неверный запрос (400)'),
            403 => __('файл ключа не открывается или ключ не совпадает (403)'),
            422 => __('адреса не с этого сайта или ключ не подходит к нему (422)'),
            429 => __('слишком много запросов (429)'),
            default => __('ответ :status', ['status' => $status]),
        };
    }
}
