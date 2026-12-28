<?php

namespace App\Models;

use App\Builders\StarBuilder;
use App\Enums\StarCategory;
use App\Enums\StarStatus;
use App\Support\SearchText;
use Database\Factories\StarFactory;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $slug
 * @property string $name
 * @property string $first_name
 * @property string $search_name
 * @property string|null $image
 * @property int $image_bytes
 * @property string|null $description
 * @property string|null $description_fr
 * @property StarCategory $category
 * @property StarStatus $status
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $full_name
 * @property-read User|null $author
 */
#[UseEloquentBuilder(StarBuilder::class)]
class Star extends Model
{
    /** @use HasFactory<StarFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'first_name',
        'category',
        'description',
        'description_fr',
        'image',
    ];

    protected $attributes = [
        'status' => StarStatus::Draft->value,
    ];

    protected static function booted(): void
    {
        static::saving(function (Star $star): void {
            if ($star->isDirty(['first_name', 'name'])) {
                $star->search_name = SearchText::normalize($star->full_name);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => StarCategory::class,
            'status' => StarStatus::class,
            'image_bytes' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return HasMany<StarActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(StarActivity::class);
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->name}";
    }
}
