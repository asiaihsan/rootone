<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['name', 'slug', 'description', 'is_public', 'figma_file_key', 'figma_token', 'owner_id'])]
#[Hidden(['figma_token'])]
class DesignSystem extends Model
{
    use HasFactory;

    // New systems are private unless the user says otherwise.
    protected $attributes = ['is_public' => false];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'figma_token' => 'encrypted',
        ];
    }

    // URLs use the slug: /systems/my-brand instead of /systems/1
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    // The members of this system, each with a role.
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    public function tokens(): HasMany
    {
        return $this->hasMany(Token::class);
    }

    public function contrastPairs(): HasMany
    {
        return $this->hasMany(ContrastPair::class);
    }

    public function webhooks(): HasMany
    {
        return $this->hasMany(Webhook::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(Version::class);
    }

    // The user's role in this system, or null if they are not a member.
    public function roleOf(User $user): ?Role
    {
        $member = $this->users()->find($user->id);

        return $member ? Role::from($member->pivot->role) : null;
    }

    public function isOnlyOwner(User $user): bool
    {
        $owners = $this->users()->wherePivot('role', Role::Owner->value)->get();

        return $owners->count() === 1 && $owners->first()->is($user);
    }

    // "My Brand" becomes my-brand, then my-brand-2 if that is taken.
    public static function makeSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'system';
        $slug = $base;

        for ($i = 2; self::where('slug', $slug)->exists(); $i++) {
            $slug = "$base-$i";
        }

        return $slug;
    }
}
