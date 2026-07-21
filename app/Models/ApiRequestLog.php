<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ApiRequestLog extends Model { public $timestamps=false; protected $fillable=['request_uuid','api_client_id','method','path','ip_address','response_status','duration_ms','created_at']; }
