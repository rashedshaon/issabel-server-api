<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AudioAsset extends Model { protected $fillable = ['uuid','source_url','sha256','source_path','converted_path','asterisk_name','mime_type','size_bytes','status','failure_reason','last_used_at']; protected $casts = ['last_used_at' => 'datetime']; public function calls(){return $this->hasMany(CallRequest::class);} }
