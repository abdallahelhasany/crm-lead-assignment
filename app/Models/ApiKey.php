<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable(['name', 'key_hash', 'last_used_at', 'created_by'])]
class ApiKey extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['last_used_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Create a key and return the plaintext exactly once.
     *
     * @return array{0: ApiKey, 1: string}
     */
    public static function issue(string $name, ?User $creator = null): array
    {
        $plain = 'lra_'.Str::random(40);

        $key = static::create([
            'name' => $name,
            'key_hash' => hash('sha256', $plain),
            'created_by' => $creator?->getKey(),
        ]);

        return [$key, $plain];
    }

    public static function findByPlaintext(string $plain): ?self
    {
        return static::query()->where('key_hash', hash('sha256', $plain))->first();
    }
}
