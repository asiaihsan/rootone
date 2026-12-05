<?php

namespace App\Rules;

use App\Enums\TokenType;
use App\Models\Token;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

// Checks that a token's value fits its type, e.g. a color must be a hex code.
class ValidTokenValue implements DataAwareRule, ValidationRule
{
    private array $data = [];

    // Laravel gives us all the input here, so we can look up the type.
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // "value" or "dark_value", and in a bulk import "tokens.0.value" -> "value"
        $field = Str::afterLast($attribute, '.');

        // An alias like "{primary-500}" is checked by the form request (AliasResolver).
        // Only "value" can be an alias: an alias takes its dark value from the token it refers to.
        if ($field === 'value' && Token::aliasName($value) !== null) {
            return;
        }

        // "value" -> "type", and in a bulk import "tokens.0.dark_value" -> "tokens.0.type"
        $type = data_get($this->data, Str::replaceLast($field, 'type', $attribute));
        $type = is_string($type) ? TokenType::tryFrom($type) : null;

        // If the type itself is wrong, the rule on "type" already reports it.
        if ($type && ! preg_match($type->pattern(), $value)) {
            $fail("A {$type->value} value must look like {$type->example()}.");
        }
    }
}
