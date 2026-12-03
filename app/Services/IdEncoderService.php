<?php

namespace App\Services;

use InvalidArgumentException;
use Sqids\Sqids;

class IdEncoderService
{
    private Sqids $sqids;

    public function __construct()
    {
        $alphabet = config('services.sqids.id.alphabet');
        $minLength = config('services.sqids.id.min_length', 8);

        $this->sqids = new Sqids(
            alphabet: $alphabet,
            minLength: $minLength
        );
    }

    /**
     * Encode numeric user ID.
     */
    public function encode(int|string $id): string
    {
        $id = filter_var(
            $id,
            FILTER_VALIDATE_INT
        );

        if ($id === false || $id <= 0) {
            throw new InvalidArgumentException(
                'Invalid user ID.'
            );
        }

        return $this->sqids->encode([$id]);
    }

    /**
     * Decode token into original user ID.
     */
    public function decode(string $encoded): ?int
    {
        if (
            $encoded === '' ||
            strlen($encoded) > 32
        ) {
            return null;
        }

        if (! preg_match('/^[a-zA-Z0-9]+$/', $encoded)) {
            return null;
        }

        $decoded = $this->sqids->decode($encoded);

        if (count($decoded) !== 1) {
            return null;
        }

        $id = filter_var(
            $decoded[0],
            FILTER_VALIDATE_INT
        );

        if ($id === false || $id <= 0) {
            return null;
        }

        // Reject non-canonical or modified representations.
        if ($this->encode($id) !== $encoded) {
            return null;
        }

        return $id;
    }
}
