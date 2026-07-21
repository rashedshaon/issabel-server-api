<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiClient extends Model
{
    protected $fillable = ['name', 'description', 'allowed_ips', 'rate_limit_per_minute', 'is_active', 'expires_at'];
    protected $casts = ['is_active' => 'boolean', 'expires_at' => 'datetime', 'last_used_at' => 'datetime'];

    public function tokens() { return $this->hasMany(ApiToken::class); }
    public function webhookEndpoint() { return $this->hasOne(WebhookEndpoint::class); }
    public function calls() { return $this->hasMany(CallRequest::class); }

    public function allowedIpList()
    {
        return array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', (string) $this->allowed_ips))));
    }
}
