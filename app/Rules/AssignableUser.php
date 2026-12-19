<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class AssignableUser implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! User::query()->assignable()->whereKey($value)->exists()) {
            // The request that uses the rule carries the wording for the field;
            // this is the fallback for a caller that has no message for it.
            $fail('The selected assignee is not valid.');
        }
    }
}
