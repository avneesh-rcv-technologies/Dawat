<?php

namespace Modules\Core\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Modules\Countries\Models\Country;

class PhoneNumber implements ValidationRule
{
    public const MESSAGE = 'Enter a phone number with exactly 10 digits.';
    public const HTML_PATTERN = '(?:\+[0-9]{1,4} *)?(?:[ \(\)\.\-]*[0-9]){10}[ \(\)\.\-]*';

    public function __construct(private bool $allowCountryPrefix = true) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^\+?[0-9 ().-]+$/D', $value)) {
            $fail(self::MESSAGE);
            return;
        }

        $digits = preg_replace('/[^0-9]/', '', $value);
        if (str_starts_with($value, '+')) {
            if (! $this->allowCountryPrefix) {
                $fail(self::MESSAGE);
                return;
            }
            // Stored international numbers include a dialing code; the limit is national digits.
            $codes = Country::query()->whereNotNull('phonecode')->pluck('phonecode')
                ->map(fn ($code) => preg_replace('/[^0-9]/', '', (string) $code))
                ->filter()->unique()->sortByDesc(fn ($code) => strlen($code));
            $code = $codes->first(fn ($code) => str_starts_with($digits, $code));
            if ($code === null) {
                $fail(self::MESSAGE);
                return;
            }
            $digits = substr($digits, strlen($code));
        }

        $length = strlen($digits);
        if ($length !== 10) {
            $fail(self::MESSAGE);
        }
    }
}
