<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AuditLog extends Model { public $timestamps=false; protected $fillable=['user_id','action','subject_type','subject_id','ip_address','metadata','created_at']; }
