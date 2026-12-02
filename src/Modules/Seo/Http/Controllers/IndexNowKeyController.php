<?php

namespace Zuber\Kit\Modules\Seo\Http\Controllers;

use Illuminate\Http\Response;
use Zuber\Kit\Modules\Seo\Services\IndexNowService;

final class IndexNowKeyController
{
    public function __invoke(string $key, IndexNowService $indexNow): Response
    {
        abort_unless($indexNow->isKey($key), 404);

        return new Response($key, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
