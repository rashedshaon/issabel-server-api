<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClickToCallRequest;
use App\Http\Requests\DtmfCallbackRequest;
use App\Http\Requests\RvcCallRequest;
use App\Jobs\ProcessClickToCallJob;
use App\Jobs\ProcessDtmfCallbackJob;
use App\Jobs\ProcessRvcCallJob;
use App\Models\CallRequest;
use App\Models\Extension;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\QueryException;

class CallController extends Controller
{
    public function clickToCall(ClickToCallRequest $request)
    {
        $extension = Extension::with(['callerIds' => function ($query) {
            $query->where('is_active', true);
        }])->where('extension', $request->input('extension'))->where('is_active', true)->first();
        if (!$extension) {
            throw ValidationException::withMessages(['extension' => ['The extension is not configured or active.']]);
        }
        $mapping = $extension->callerIds->first();
        if (!$mapping) {
            throw ValidationException::withMessages(['extension' => ['The extension has no active caller-ID mapping.']]);
        }
        return $this->accept($request, CallRequest::TYPE_CLICK, ['extension' => $extension->extension, 'caller_id' => $mapping->caller_id], ProcessClickToCallJob::class);
    }
    public function rvc(RvcCallRequest $request)
    {
        return $this->accept($request, CallRequest::TYPE_RVC, ['caller_id' => $request->filled('caller_id') ? $request->input('caller_id') : config('telephony.default_caller_id')], ProcessRvcCallJob::class);
    }
    public function dtmf(DtmfCallbackRequest $request)
    {
        if ($request->filled('callback_extension') && !Extension::where('extension', $request->input('callback_extension'))->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['callback_extension' => ['The callback extension is not configured or active.']]);
        }
        return $this->accept($request, CallRequest::TYPE_DTMF, ['caller_id' => $request->filled('caller_id') ? $request->input('caller_id') : config('telephony.default_caller_id'), 'expected_user_input' => $request->input('user_input', '1'), 'callback_extension' => $request->input('callback_extension'), 'callback_status' => 'not_attempted', 'max_retry' => (int)$request->input('can_retry', 0)], ProcessDtmfCallbackJob::class);
    }

    public function show($uuid)
    {
        $call = $this->clientCalls()->where('uuid', $uuid)->firstOrFail();
        return $this->statusResponse($call);
    }
    public function external($type, $id)
    {
        if (!in_array($type, [CallRequest::TYPE_CLICK, CallRequest::TYPE_RVC, CallRequest::TYPE_DTMF], true)) {
            abort(404);
        }
        $call = $this->clientCalls()->where('type', $type)->where('external_id', $id)->firstOrFail();
        return $this->statusResponse($call);
    }

    private function accept($request, $type, array $extra, $jobClass)
    {
        $client = $request->attributes->get('api_client');
        $externalId = $request->input('id');
        $existing = CallRequest::where('api_client_id', $client->id)->where('external_id', $externalId)->where('type', $type)->first();
        if ($existing) {
            return response()->json(['success' => true, 'message' => 'The request already exists.', 'data' => ['id' => $externalId, 'request_uuid' => $existing->uuid, 'type' => $type, 'status' => $existing->status]], 200);
        }
        $payload = $request->validated();
        $uuid = (string)Str::uuid();
        try {
            $call = DB::transaction(function () use ($client, $externalId, $type, $extra, $payload, $uuid) {
                return CallRequest::create(array_merge(['uuid' => $uuid, 'api_client_id' => $client->id, 'external_id' => $externalId, 'type' => $type, 'phone_number' => $this->normalizePhone($payload['phone_number']), 'status' => 'queued', 'requested_at' => now(), 'request_payload' => $payload], $extra));
            });
        } catch (QueryException $e) {
            $existing = CallRequest::where('api_client_id', $client->id)->where('external_id', $externalId)->where('type', $type)->first();
            if ($existing) {
                return response()->json(['success' => true, 'message' => 'The request already exists.', 'data' => ['id' => $externalId, 'request_uuid' => $existing->uuid, 'type' => $type, 'status' => $existing->status]], 200);
            }
            throw $e;
        }
        $jobClass::dispatch($call->id)->onQueue('telephony');
        return response()->json(['success' => true, 'message' => 'Request accepted.', 'data' => ['id' => $externalId, 'request_uuid' => $call->uuid, 'type' => $type, 'status' => 'queued']], 202);
    }
    private function normalizePhone($phone)
    {
        $digits = preg_replace('/\D+/', '', $phone);
        if (strpos($digits, '880') === 0) {
            return '0' . substr($digits, 3);
        }
        return $digits;
    }
    private function clientCalls()
    {
        return CallRequest::where('api_client_id', request()->attributes->get('api_client')->id);
    }
    private function statusResponse(CallRequest $call)
    {
        return response()->json(['success' => true, 'message' => 'Call status retrieved.', 'data' => ['id' => $call->external_id, 'request_uuid' => $call->uuid, 'type' => $call->type, 'status' => $call->status, 'extension' => $call->extension, 'phone_number' => $call->phone_number, 'duration' => $call->duration_seconds, 'answered_at' => $call->answered_at ? $call->answered_at->toIso8601String() : null, 'ended_at' => $call->ended_at ? $call->ended_at->toIso8601String() : null, 'failure_reason' => $call->failure_reason]]);
    }
}
