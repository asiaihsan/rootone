<?php

namespace App\Observers;

use App\Enums\TokenType;
use App\Models\ContrastPair;
use App\Models\Token;
use App\Services\ContrastCalculator;

// Laravel calls this by itself every time a token changes.
class TokenObserver
{
    public function __construct(private ContrastCalculator $calculator) {}

    public function updated(Token $token): void
    {
        if (! $token->wasChanged(['type', 'value', 'dark_value'])) {
            return;
        }

        $pairs = ContrastPair::with(['foreground', 'background'])
            ->where('foreground_token_id', $token->id)
            ->orWhere('background_token_id', $token->id)
            ->get();

        foreach ($pairs as $pair) {
            if ($token->type === TokenType::Color) {
                $pair->update($this->calculator->checkTokens($pair->foreground, $pair->background));
            } else {
                $pair->delete(); // no longer a color, so there is nothing to compare
            }
        }

        // Tokens that refer to this one get the new value too. Saving them runs this
        // method again for them, so a chain like a -> b -> c is updated all the way.
        foreach ($token->aliases as $alias) {
            $alias->update(['type' => $token->type, 'value' => $token->value, 'dark_value' => $token->dark_value]);
        }
    }
}
