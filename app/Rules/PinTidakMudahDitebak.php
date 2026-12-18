<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class PinTidakMudahDitebak implements ValidationRule
{
    /**
     * Deret angka berurutan yang sering dipakai sebagai PIN.
     *
     * @var array<int, string>
     */
    private const BERURUTAN = [
        '012345',
        '123456',
        '234567',
        '345678',
        '456789',
        '987654',
        '876543',
        '765432',
        '654321',
        '543210',
    ];

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $pin = (string) $value;

        $mudahDitebak = preg_match('/^(\d)\1{5}$/', $pin) === 1
            || in_array($pin, self::BERURUTAN, true)
            || preg_match('/^(\d{2})\1{2}$/', $pin) === 1
            || preg_match('/^(\d{3})\1$/', $pin) === 1;

        if ($mudahDitebak) {
            $fail('PIN terlalu gampang ditebak. Hindari angka kembar, berurutan, atau berpola (mis. 111111, 123456, 121212).');
        }
    }
}
