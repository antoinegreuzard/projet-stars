<?php

namespace App\Models;

use App\Enums\ActivityType;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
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
 * @property list<array{field: string, before: string|null, after: string|null}>|null $field_changes
 * @property int $field_changes_bytes
 * @property Carbon $created_at
 * @property-read bool $has_texts Only with the withoutTexts() scope
 * @property-read User|null $user
 */
class StarActivity extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'type', 'details', 'field_changes', 'field_changes_bytes'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ActivityType::class,
            'details' => 'array',
            // Escaped, an accented letter would take three times as much space.
            'field_changes' => 'json:unicode',
            'field_changes_bytes' => 'integer',
            'has_texts' => 'boolean',
        ];
    }

    /**
     * For lists: the texts may be long, so an entry only says whether it has some.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withoutTexts(Builder $query): void
    {
        $query->select(['id', 'star_id', 'user_id', 'type', 'details', 'created_at'])
            ->selectRaw('field_changes is not null as has_texts');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
