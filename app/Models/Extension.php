<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Extension extends Model { protected $fillable = ['extension', 'name', 'is_active']; protected $casts = ['is_active' => 'boolean']; public function callerIds() { return $this->hasMany(CallerIdMapping::class); } }
