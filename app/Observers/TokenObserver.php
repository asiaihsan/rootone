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
        if (! $token->wasChanged(['type', 'value'])) {
            return;
        }

        $pairs = ContrastPair::with(['foreground', 'background'])
            ->where('foreground_token_id', $token->id)
            ->orWhere('background_token_id', $token->id)
            ->get();

        foreach ($pairs as $pair) {
            if ($token->type === TokenType::Color) {
                $pair->update($this->calculator->check($pair->foreground->value, $pair->background->value));
            } else {
                $pair->delete(); // no longer a color, so there is nothing to compare
            }
        }
    }
}
