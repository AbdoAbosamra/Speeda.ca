<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Old slugs of renamed categories and providers, so links already shared or
 * indexed keep landing on the right page.
 */
class SlugRedirect extends Model
{
    public const CATEGORY = 'category';

    public const PROVIDER = 'provider';

    protected $fillable = ['model_type', 'old_slug', 'model_id'];

    /** Remember $oldSlug for the model; a slug taken by a new owner stops redirecting. */
    public static function remember(string $type, ?string $oldSlug, string $newSlug, int $modelId): void
    {
        static::where('model_type', $type)->where('old_slug', $newSlug)->delete();

        if (filled($oldSlug) && $oldSlug !== $newSlug) {
            static::updateOrCreate(['model_type' => $type, 'old_slug' => $oldSlug], ['model_id' => $modelId]);
        }
    }

    public static function target(string $type, string $oldSlug): ?int
    {
        return static::where('model_type', $type)->where('old_slug', $oldSlug)->value('model_id');
    }
}
