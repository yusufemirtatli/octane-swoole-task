<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use App\Jobs\ConsumeRabbitMQMessageJob;

class ServiceBController extends Controller
{
    public function consume(Request $request)
    {
        $correlationId = $request->header('correlation_id') ?? null;
        $payload = $request->all();

        Log::info("Service B /consume called", ['correlation_id' => $correlationId]);

        // ConsumeRabbitMQMessageJob'u dispatch et
        ConsumeRabbitMQMessageJob::dispatch([
            'correlation_id' => $correlationId,
            'payload' => $payload,
        ]);

        return response()->json([
            'message' => 'Consume job dispatched',
            'correlation_id' => $correlationId,
        ]);
    }

    public function metrics()
    {
        $messagesProcessed = Cache::get('messages_processed_total', 0);
        $activeIds = Cache::get('active_correlation_ids', []);
        $activeCorrelationIds = count($activeIds);

        $metrics = <<<METRICS
# HELP messages_processed_total Total number of messages processed
# TYPE messages_processed_total counter
messages_processed_total {$messagesProcessed}

# HELP active_correlation_ids Total active correlation IDs being tracked
# TYPE active_correlation_ids gauge
active_correlation_ids {$activeCorrelationIds}

METRICS;

        return response($metrics, 200)
            ->header('Content-Type', 'text/plain; version=0.0.4');
    }
}
