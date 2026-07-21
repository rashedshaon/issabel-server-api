<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateIssabelServerApiTables extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 32)->default('administrator')->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('last_login_at')->nullable();
        });

        Schema::create('api_clients', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->text('allowed_ips')->nullable();
            $table->unsignedInteger('rate_limit_per_minute')->default(60);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('last_used_at')->nullable();
            $table->string('last_used_ip', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('api_tokens', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('api_client_id');
            $table->string('name', 120);
            $table->char('token_hash', 64)->unique();
            $table->string('token_prefix', 16);
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('revoked_at')->nullable()->index();
            $table->timestamp('last_used_at')->nullable();
            $table->string('last_used_ip', 45)->nullable();
            $table->timestamps();
            $table->foreign('api_client_id')->references('id')->on('api_clients')->onDelete('cascade');
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('category', 40)->index();
            $table->string('key', 120)->unique();
            $table->text('value')->nullable();
            $table->boolean('is_encrypted')->default(false);
            $table->timestamps();
        });

        Schema::create('extensions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('extension', 20)->unique();
            $table->string('name', 120)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('caller_id_mappings', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('extension_id');
            $table->string('caller_id', 32);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->foreign('extension_id')->references('id')->on('extensions')->onDelete('cascade');
        });

        Schema::create('audio_assets', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('uuid', 36)->unique();
            $table->text('source_url')->nullable();
            $table->char('sha256', 64)->nullable()->unique();
            $table->string('source_path', 255)->nullable();
            $table->string('converted_path', 255)->nullable();
            $table->string('asterisk_name', 160)->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('status', 32)->default('pending')->index();
            $table->text('failure_reason')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('call_requests', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('uuid', 36)->unique();
            $table->unsignedBigInteger('api_client_id');
            $table->string('external_id', 100);
            $table->string('type', 32)->index();
            $table->string('extension', 20)->nullable();
            $table->string('phone_number', 32);
            $table->string('caller_id', 32)->nullable();
            $table->unsignedBigInteger('audio_asset_id')->nullable();
            $table->unsignedBigInteger('success_audio_asset_id')->nullable();
            $table->unsignedBigInteger('fallback_audio_asset_id')->nullable();
            $table->string('expected_user_input', 8)->nullable();
            $table->string('received_user_input', 8)->nullable();
            $table->string('callback_extension', 20)->nullable();
            $table->string('callback_status', 32)->nullable();
            $table->unsignedInteger('max_retry')->default(0);
            $table->unsignedInteger('retry_count')->default(0);
            $table->string('ami_action_id', 100)->nullable()->index();
            $table->string('asterisk_uniqueid', 100)->nullable()->index();
            $table->string('asterisk_linkedid', 100)->nullable()->index();
            $table->string('status', 32)->default('queued')->index();
            $table->text('failure_reason')->nullable();
            $table->string('hangup_cause', 100)->nullable();
            $table->timestamp('requested_at');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('answered_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->text('request_payload')->nullable();
            $table->text('result_payload')->nullable();
            $table->timestamps();
            $table->unique(['api_client_id', 'external_id', 'type'], 'call_requests_idempotency_unique');
            $table->foreign('api_client_id')->references('id')->on('api_clients');
        });

        Schema::create('call_legs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('call_request_id');
            $table->string('type', 32);
            $table->string('channel', 160)->nullable();
            $table->string('uniqueid', 100)->nullable()->index();
            $table->string('linkedid', 100)->nullable()->index();
            $table->string('status', 32)->default('created');
            $table->timestamp('answered_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
            $table->foreign('call_request_id')->references('id')->on('call_requests')->onDelete('cascade');
        });

        Schema::create('call_events', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('call_request_id')->nullable();
            $table->string('event_name', 100)->index();
            $table->string('action_id', 100)->nullable()->index();
            $table->string('uniqueid', 100)->nullable()->index();
            $table->string('linkedid', 100)->nullable()->index();
            $table->text('payload')->nullable();
            $table->timestamp('occurred_at');
            $table->foreign('call_request_id')->references('id')->on('call_requests')->onDelete('set null');
        });

        Schema::create('webhook_endpoints', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('api_client_id')->nullable();
            $table->text('url');
            $table->text('secret')->nullable();
            $table->text('events')->nullable();
            $table->unsignedInteger('timeout_seconds')->default(10);
            $table->unsignedInteger('max_attempts')->default(5);
            $table->unsignedInteger('retry_delay_seconds')->default(30);
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();
            $table->foreign('api_client_id')->references('id')->on('api_clients')->onDelete('cascade');
        });

        Schema::create('webhook_deliveries', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('event_uuid', 36)->unique();
            $table->unsignedBigInteger('call_request_id');
            $table->unsignedBigInteger('webhook_endpoint_id')->nullable();
            $table->string('event_name', 100);
            $table->text('url');
            $table->text('payload');
            $table->string('status', 32)->default('pending')->index();
            $table->unsignedInteger('attempt_count')->default(0);
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->text('response_body')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamp('next_attempt_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
            $table->foreign('call_request_id')->references('id')->on('call_requests')->onDelete('cascade');
        });

        Schema::create('api_request_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('request_uuid', 36)->unique();
            $table->unsignedBigInteger('api_client_id')->nullable();
            $table->string('method', 10);
            $table->string('path', 255);
            $table->string('ip_address', 45)->nullable();
            $table->unsignedSmallInteger('response_status')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamp('created_at');
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action', 100)->index();
            $table->string('subject_type', 160)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('metadata')->nullable();
            $table->timestamp('created_at');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('jobs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });
    }

    public function down()
    {
        foreach (['audit_logs', 'api_request_logs', 'webhook_deliveries', 'webhook_endpoints', 'call_events', 'call_legs', 'call_requests', 'audio_assets', 'caller_id_mappings', 'extensions', 'settings', 'api_tokens', 'api_clients', 'jobs'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'is_active', 'last_login_at']);
        });
    }
}
