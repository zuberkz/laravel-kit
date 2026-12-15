<?php

namespace Zuber\Kit\Core\Support;

/**
 * Казахстанские номера (+7): в базе — +77071234567, на экране — +7 (707) 123-45-67 или, если проект выключил
 * скобки (kit.phone.brackets), +7 707 123-45-67. Код оператора — всегда: номер — 10 цифр после +7.
 */
final class PhoneSupport
{
    /**
     * Любая запись номера — в +77071234567; не номер из 10 цифр после +7 / 8 — null.
     */
    public static function normalize(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone) ?? '';

        if (strlen($digits) === 11 && in_array($digits[0], ['7', '8'], true)) {
            $digits = substr($digits, 1);
        }

        return strlen($digits) === 10 ? '+7' . $digits : null;
    }

    public static function format(?string $phone): ?string
    {
        $normalized = self::normalize($phone);

        if ($normalized === null) {
            return $phone;
        }

        return sprintf(self::brackets() ? '+7 (%s) %s-%s-%s' : '+7 %s %s-%s-%s', substr($normalized, 2, 3), substr($normalized, 5, 3), substr($normalized, 8, 2), substr($normalized, 10, 2));
    }

    /**
     * Маска поля ввода (Filament mask): 9 — цифра.
     */
    public static function mask(): string
    {
        return self::brackets() ? '+7 (999) 999-99-99' : '+7 999 999-99-99';
    }

    /**
     * Подсказка в пустом поле: маска с прочерками вместо цифр.
     */
    public static function placeholder(): string
    {
        return str_replace('9', '_', self::mask());
    }

    /**
     * Проверка заполненного по маске номера: все 10 цифр, с кодом оператора.
     */
    public static function pattern(): string
    {
        return self::brackets() ? '/^\+7 \(\d{3}\) \d{3}-\d{2}-\d{2}$/' : '/^\+7 \d{3} \d{3}-\d{2}-\d{2}$/';
    }

    private static function brackets(): bool
    {
        return config('kit.phone.brackets', true) !== false;
    }
}
