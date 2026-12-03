<?php

namespace App\Exceptions;

use RuntimeException;

class AssignmentRefused extends RuntimeException
{
    public static function unavailable(string $name, string $state): self
    {
        return new self($name.' is '.$state.' and cannot take new leads.');
    }

    public static function atCapacity(string $name, string $reason): self
    {
        return new self($name.' is '.$reason.'. Raise the cap or pick another rep.');
    }
}
