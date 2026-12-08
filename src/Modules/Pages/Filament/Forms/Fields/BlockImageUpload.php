<?php

namespace Zuber\Kit\Modules\Pages\Filament\Forms\Fields;

use Filament\Forms\Components\FileUpload;
use Zuber\Kit\Modules\Pages\Services\BlockImageService;

/**
 * Картинка блока: диск и каталог — из kit.pages, до 4 МБ, WebP/JPEG/PNG, с обрезкой в редакторе.
 * Файлы, которые после сохранения нигде не упомянуты, кит удаляет сам.
 *
 * SVG не принимается: это документ со скриптами, а не картинка. Файл лежит на публичном диске сайта,
 * и скрипт из SVG, открытого по прямой ссылке, выполнился бы от имени того, кто его открыл.
 */
final class BlockImageUpload
{
    public const array ACCEPTED_TYPES = ['image/webp', 'image/jpeg', 'image/png'];

    public static function make(string $name = 'image'): FileUpload
    {
        $images = app(BlockImageService::class);

        return FileUpload::make($name)
            ->label(__('Картинка'))
            ->image()
            ->imageEditor()
            ->disk($images->diskName())
            ->directory($images->directory())
            ->visibility('public')
            ->maxSize(4096)
            ->acceptedFileTypes(self::ACCEPTED_TYPES);
    }
}
