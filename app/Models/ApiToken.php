<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiToken extends Model
{
    protected $fillable = ['api_client_id', 'name', 'token_hash', 'token_prefix', 'expires_at', 'revoked_at'];
    protected $hidden = ['token_hash'];
    protected $casts = ['expires_at' => 'datetime', 'revoked_at' => 'datetime', 'last_used_at' => 'datetime'];
    public function client() { return $this->belongsTo(ApiClient::class, 'api_client_id'); }

    public static function issue(ApiClient $client, $name, $expiresAt = null)
    {
        $raw = 'isa_' . bin2hex(random_bytes(32));
        $token = static::create([
            'api_client_id' => $client->id,
            'name' => $name,
            'token_hash' => hash('sha256', $raw),
            'token_prefix' => substr($raw, 0, 12),
            'expires_at' => $expiresAt,
        ]);
        return [$token, $raw];
    }
}
