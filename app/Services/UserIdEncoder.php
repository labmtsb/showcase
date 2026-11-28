<?php

namespace App\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use InvalidArgumentException;

class UserIdEncoder
{
    private const MAX_LENGTH = 512;

    public function encode(int|string $userId): string
    {
        $encrypted = Crypt::encryptString((string) $userId);

        $encoded = rtrim(
            strtr(base64_encode($encrypted), '+/', '-_'),
            '='
        );

        if (strlen($encoded) > self::MAX_LENGTH) {
            throw new InvalidArgumentException(
                'Encoded user ID exceeds the maximum allowed length.'
            );
        }

        return $encoded;
    }

    public function decode(string $encoded): ?int
    {
        if (
            $encoded === '' ||
            strlen($encoded) > self::MAX_LENGTH
        ) {
            return null;
        }

        try {
            $base64 = strtr($encoded, '-_', '+/');

            $base64 .= str_repeat(
                '=',
                (4 - strlen($base64) % 4) % 4
            );

            $encrypted = base64_decode($base64, true);

            if ($encrypted === false) {
                return null;
            }

            $userId = Crypt::decryptString($encrypted);

            $id = filter_var($userId, FILTER_VALIDATE_INT);

            return $id !== false && $id > 0 ? $id : null;
        } catch (DecryptException $e) {
            return null;
        }
    }
}
