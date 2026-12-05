<?php

namespace App\Services;

use App\Models\DesignSystem;
use App\Models\Token;

// Handles values like "{primary-500}": a token that refers to another token.
class AliasResolver
{
    // What is wrong with an alias, or null if it is fine (or not an alias at all).
    // $self: the token being changed (null when creating).
    // $earlier: in a bulk import, the tokens before this one, like ["primary-500" => "color"].
    public function error(DesignSystem $system, string $value, ?string $type, ?Token $self = null, array $earlier = []): ?string
    {
        $name = Token::aliasName($value);

        if ($name === null) {
            return null;
        }

        $target = $system->tokens()->firstWhere('name', $name);
        $targetType = $target?->type->value ?? $earlier[$name] ?? null;

        if ($targetType === null) {
            return "There is no token named $name in this system.";
        }

        if ($targetType !== $type) {
            return "$name is a $targetType token, so this token must be a $targetType too.";
        }

        if ($self && $target && $self->wouldLoop($target)) {
            return "This makes a loop: $name already refers to {$self->name}.";
        }

        return null;
    }

    // An alias can't have its own dark value: it takes the one of the token it refers to.
    public function darkError(string $value, ?string $darkValue): ?string
    {
        $name = Token::aliasName($value);

        return $name && $darkValue !== null
            ? "An alias takes its dark value from $name. Leave dark_value empty."
            : null;
    }

    // The data to save. An alias gets alias_of_id and a copy of the values it refers to.
    // A normal value clears alias_of_id, so the token stops being an alias.
    public function resolve(DesignSystem $system, array $data): array
    {
        $name = Token::aliasName($data['value']);
        $target = $name ? $system->tokens()->firstWhere('name', $name) : null;

        return [
            ...$data,
            'value' => $target ? $target->value : $data['value'],
            'dark_value' => $target ? $target->dark_value : $data['dark_value'] ?? null,
            'alias_of_id' => $target?->id,
        ];
    }
}
