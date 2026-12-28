<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use SensitiveParameter;

class ApiKey extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['name', 'key'];

    protected $hidden = ['key'];

    private static function digest(#[SensitiveParameter] string $key): string
    {
        return 'sha256:'.hash('sha256', $key);
    }

    public function setKeyAttribute(#[SensitiveParameter] string $key): void
    {
        $this->attributes['key'] = self::digest($key);
    }

    public static function matchesKey(#[SensitiveParameter] ?string $key, bool $includeTrashed = false): bool
    {
        if (blank($key) || strlen($key) > 255 || str_starts_with($key, 'sha256:')) {
            return false;
        }

        $keys = self::withTrashed($includeTrashed);
        if ((clone $keys)->where('key', self::digest($key))->exists()) {
            return true;
        }

        // Legacy rows are compared in PHP to keep secrets out of SQL bindings.
        return $keys->where('key', 'not like', 'sha256:%')
            ->select('key')->cursor()
            ->contains(fn (self $record) => hash_equals($record->key, $key));
    }
}
