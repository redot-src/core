<?php

namespace Redot\Traits;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Str;

trait LowercasesEmail
{
    /**
     * Save the email in lowercase, so the same address is never saved twice in different cases.
     */
    protected function email(): Attribute
    {
        return Attribute::set(fn (?string $email) => $email === null ? null : Str::lower($email));
    }

    /**
     * Determine if the email is about to change to another address, not only to another case.
     */
    public function emailWasChanged(): bool
    {
        return Str::lower((string) $this->email) !== Str::lower((string) $this->getOriginal('email'));
    }
}
