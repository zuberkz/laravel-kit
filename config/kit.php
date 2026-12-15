<?php

// Настройки кита; проект меняет нужные ключи в своём config/kit.php (ключи первого уровня целиком).
return [
    // Права — в коде (PermissionEnum), роли — в базе: их заводят и правят в админке. kit:sync-roles
    // создаёт права из enum, недостающие роли из RoleEnum с правами по умолчанию (permissions()) и
    // выдаёт супер-администратору все права; права остальных ролей не трогает
    'access' => [
        'roles' => 'App\\Enums\\Access\\RoleEnum',
        'permissions' => 'App\\Enums\\Access\\PermissionEnum',
        'super_admin' => 'super_admin',
    ],

    // Заголовки безопасности на каждый ответ; HSTS отдаёт хостинг (галочка HSTS сайта в ISPmanager)
    'security_headers' => [
        'enabled' => true,
        'frame_options' => 'SAMEORIGIN',
        'referrer_policy' => 'strict-origin-when-cross-origin',
        // Камера, микрофон, геолокация и оплата — только для страниц самого сайта (QR-сканер, карта),
        // встроенные чужие iframe их не получают; сайту без них можно закрыть совсем: camera=()
        'permissions_policy' => 'camera=(self), microphone=(self), geolocation=(self), payment=(self), usb=()',
    ],

    // Телефоны +7 на экране и в маске поля: brackets — +7 (707) 123-45-67, без них — +7 707 123-45-67.
    // Код оператора есть всегда: номер без всех 10 цифр после +7 поле не пропускает
    'phone' => [
        'brackets' => true,
    ],

    // Публичные формы: заполненная быстрее этого форма — бот
    'spam' => [
        'min_seconds' => 3,
    ],

    // robots.txt, sitemap.xml и llms.txt из маршрутов кита; disallow — дополнительные закрытые пути на проде.
    // indexnow_key — ключ IndexNow (8–128 латинских букв, цифр и дефисов: openssl rand -hex 16): на проде каждые
    // 10 минут изменённые адреса sitemap уходят в Bing, Яндекс и других участников; null — выключено
    'seo' => [
        'routes' => true,
        'robots_disallow' => [],
        'indexnow_key' => null,
    ],

    // Конструктор страниц (enabled — проект его подключил): blocks — null (классы из app/Blocks) или
    // список классов; views — каталог шаблонов блоков (null — resources/views/blocks); layout —
    // Blade-компонент страницы сайта; картинки блоков — на disk в image_directory
    'pages' => [
        'enabled' => false,
        'blocks' => null,
        'views' => null,
        'layout' => 'layouts.app',
        'disk' => 'public',
        'image_directory' => 'blocks',
    ],

    // Заявки с сайта: mail_to — адреса для уведомлений (список или строка через запятую из .env),
    // per_minute — заявок с одного IP в минуту; в Telegram заявки уходят, когда он настроен (telegram)
    'leads' => [
        'enabled' => false,
        'mail_to' => [],
        'per_minute' => 5,
    ],

    // Уведомления команде в группу Telegram (заявки кита и любые уведомления сайта): токен бота (@BotFather),
    // chat id группы и id темы (thread_id, группа с «Темами»), узнать — php artisan kit:telegram;
    // без токена или чата Telegram выключен
    'telegram' => [
        'bot_token' => null,
        'chat_id' => null,
        'thread_id' => null,
    ],
];
