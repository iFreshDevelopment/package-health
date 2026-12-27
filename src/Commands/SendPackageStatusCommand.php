<?php

namespace IFresh\PackageHealth\Commands;

use IFresh\PackageHealth\Generators\ReportGenerator;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class SendPackageStatusCommand extends Command
{
    protected $signature = 'health:send-package-status';

    public function handle(): void
    {
        if ($this->configIsValid() === false) {
            return;
        }

        $shouldPost = app()
            ->make(config('health.decider'))
            ->shouldPost();

        if ($shouldPost === false) {
            return;
        }

        $output = app(ReportGenerator::class)->generate();

        try {
            Http::withToken(config('health.api_token'))
                ->timeout(10)
                ->asJson()
                ->post(config('health.url'), $output);
        } catch (ConnectionException $exception) {
            Log::warning('Health check request failed', [
                'url' => config('health.url'),
                'message' => $exception->getMessage(),
            ]);
        }
    }

    private function configIsValid(): bool
    {
        return Validator::make(config('health', []), [
            'url' => 'required|url:http,https',
            'api_token' => 'required|string',
            'decider' => 'required|string',
        ])->passes();
    }
}
