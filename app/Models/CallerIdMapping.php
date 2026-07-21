<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CallerIdMapping extends Model { protected $fillable = ['extension_id', 'caller_id', 'is_active']; protected $casts = ['is_active' => 'boolean']; public function extension() { return $this->belongsTo(Extension::class); } }
