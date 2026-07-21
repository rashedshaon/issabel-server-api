<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class Setting extends Model
{
    protected $fillable = ['category', 'key', 'value', 'is_encrypted'];
    protected $casts = ['is_encrypted' => 'boolean'];

    public function getDecodedValueAttribute()
    {
        return $this->is_encrypted && $this->value ? Crypt::decryptString($this->value) : $this->value;
    }

    public static function put($category, $key, $value, $encrypted = false)
    {
        return static::updateOrCreate(['key' => $key], [
            'category' => $category,
            'value' => $encrypted && $value !== null ? Crypt::encryptString($value) : $value,
            'is_encrypted' => $encrypted,
        ]);
    }
}
