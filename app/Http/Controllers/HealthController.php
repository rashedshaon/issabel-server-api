<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class HealthController extends Controller
{
    public function __invoke()
    {
        try {
            DB::select('select 1');
            $ok = true;
        } catch (\Throwable $e) {
            $ok = false;
        }
        return response()->json(['status' => $ok ? 'ok' : 'degraded', 'application' => 'Issabel Server API'], $ok ? 200 : 503);
    }
}
