<?php

namespace Zuber\Kit\Core\Filament\Forms\Fields;

use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Zuber\Kit\Core\Support\PhoneSupport;

/**
 * Телефон +7 с маской: на экране +7 (707) 123-45-67 (без скобок — kit.phone.brackets), в данные формы —
 * +77071234567. Номер без кода оператора не проходит проверку.
 */
final class PhoneInput
{
    public static function make(string $name = 'phone'): TextInput
    {
        return TextInput::make($name)
            ->label(__('Телефон'))
            // tel() добавил бы свою regex-проверку, которая не пускает скобки маски
            ->type('tel')
            ->inputMode('tel')
            ->mask(PhoneSupport::mask())
            ->placeholder(PhoneSupport::placeholder())
            ->prefixIcon(Heroicon::OutlinedPhone)
            ->rule('regex:' . PhoneSupport::pattern())
            ->validationMessages(['regex' => __('Введите номер полностью: :example.', ['example' => PhoneSupport::format('+77071234567')])])
            ->formatStateUsing(fn (?string $state): ?string => PhoneSupport::format($state))
            ->dehydrateStateUsing(fn (?string $state): ?string => PhoneSupport::normalize($state));
    }
}
