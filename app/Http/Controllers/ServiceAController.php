<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;
use App\Jobs\PublishToRabbitMQJob;

class ServiceAController extends Controller
{
    public function produce(Request $request)
    {
        $correlationId = $request->header('correlation_id') ?? (string) Str::uuid();

        Log::info("Service A received request", ['correlation_id' => $correlationId]);

        Cache::increment('requests_total');

        PublishToRabbitMQJob::dispatch([
            'correlation_id' => $correlationId,
            'payload' => $request->all(),
        ]);

        return response()->json([
            'message' => 'Message published and Consume trigger will follow',
            'correlation_id' => $correlationId,
        ]);
    }
}
