<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The admin's choice for one /services/{category}/{city} page, and when it
 * first had enough providers. No row means "auto, never qualified".
 */
class CategoryCityPage extends Model
{
    public const AUTO = 'auto';

    public const ON = 'on';

    public const OFF = 'off';

    public const MODES = [self::AUTO, self::ON, self::OFF];

    protected $fillable = ['category_key', 'location_key', 'mode', 'qualified_at'];

    protected $casts = ['qualified_at' => 'datetime'];
}
