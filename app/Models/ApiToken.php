<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** A system-level REST API token. The plain token is shown once; only its SHA-256 hash is stored. */
class ApiToken extends Model
{
    public const PREFIX = 'lms_';

    public const ABILITIES = ['read', 'write'];

    protected $fillable = ['name', 'token_hash', 'abilities', 'created_by', 'last_used_at', 'expires_at', 'revoked_at'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'abilities' => 'array',
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /**
     * @param  list<string>  $abilities
     * @return array{0: self, 1: string} the stored token and its plain text value
     */
    public static function issue(string $name, array $abilities, ?Carbon $expiresAt, ?User $creator): array
    {
        $plain = self::PREFIX.Str::random(40);
        $token = self::query()->create([
            'name' => $name,
            'token_hash' => self::hash($plain),
            'abilities' => array_values(array_intersect(self::ABILITIES, $abilities)),
            'created_by' => $creator?->id,
            'expires_at' => $expiresAt,
        ]);

        return [$token, $plain];
    }

    public static function hash(string $plain): string
    {
        return hash('sha256', $plain);
    }

    /** The token matching a plain value, compared in constant time once found by its hash. */
    public static function findByPlain(string $plain): ?self
    {
        if (! str_starts_with($plain, self::PREFIX) || strlen($plain) > 100) {
            return null;
        }
        $hash = self::hash($plain);
        $token = self::query()->where('token_hash', $hash)->first();

        return $token && hash_equals($token->token_hash, $hash) ? $token : null;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function can(string $ability): bool
    {
        return in_array($ability, $this->abilities ?? [], true);
    }

    /** Record use, writing at most once a minute so busy integrations do not write on every call. */
    public function touchLastUsed(): void
    {
        if ($this->last_used_at === null || $this->last_used_at->lt(now()->subMinute())) {
            $this->forceFill(['last_used_at' => now()])->saveQuietly();
        }
    }
}
