<?php

namespace App\Models;

use App\Enums\ActivityType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One entry in the history of a profile.
 *
 * @property int $id
 * @property int|null $user_id
 * @property ActivityType $type
 * @property array<string, string|null> $details
 * @property Carbon $created_at
 * @property-read User|null $user
 */
class StarActivity extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'type', 'details'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ActivityType::class,
            'details' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
