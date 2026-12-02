<?php

namespace App\Support;

use App\Rules\StrongPassword;
use InvalidArgumentException;

class StrongPasswordGenerator
{
    public function generate(int $length = StrongPassword::MAX_LENGTH): string
    {
        if ($length < StrongPassword::MIN_LENGTH || $length > StrongPassword::MAX_LENGTH) {
            throw new InvalidArgumentException('Password length must be between 8 and 12.');
        }

        $groups = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnopqrstuvwxyz', '23456789', '!@#$%&*?'];
        $characters = [];
        foreach ($groups as $group) {
            $characters[] = $group[random_int(0, strlen($group) - 1)];
        }
        $alphabet = implode('', $groups);
        while (count($characters) < $length) {
            $characters[] = $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        for ($index = count($characters) - 1; $index > 0; $index--) {
            $other = random_int(0, $index);
            [$characters[$index], $characters[$other]] = [$characters[$other], $characters[$index]];
        }

        return implode('', $characters);
    }
}
