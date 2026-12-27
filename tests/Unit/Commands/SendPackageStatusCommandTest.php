<?php

namespace Tests\Unit\Commands;

use IFresh\PackageHealth\Commands\SendPackageStatusCommand;
use IFresh\PackageHealth\DataObjects\Report;
use IFresh\PackageHealth\Generators\ReportGenerator;
use IFresh\PackageHealth\Support\Decider;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SendPackageStatusCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('health.api_token', 'test-token');
        Http::fake();
    }

    public function test_skips_the_decider_and_request_when_the_token_is_empty()
    {
        Config::set('health.api_token', '');
        $this->mock(Decider::class)
            ->shouldNotReceive('generate');

        (new SendPackageStatusCommand)->handle();

        Http::assertNothingSent();
    }

    public function test_sends_the_package_status_request()
    {
        $fakeReportData = new Report(collect(), collect(), collect(), false, '8.4', '12.13.1');

        $this->mock(ReportGenerator::class)
            ->shouldReceive('generate')
            ->once()
            ->andReturn($fakeReportData);

        $this->mock(Decider::class)
            ->shouldReceive('shouldPost')
            ->once()
            ->andReturn(true);

        $command = new SendPackageStatusCommand;
        $command->handle();

        Http::assertSent(function (Request $request) {
            return $request->url() == 'https://monitor.ifresh.nl/notify';
        });

    }

    public function test_sends_the_package_status_request_to_other_url()
    {
        Config::set('health.url', 'https://foo.ifresh.nl/foo');

        $fakeReportData = new Report(collect(), collect(), collect(), false, '8.4', '12.13.1');

        $this->mock(ReportGenerator::class)
            ->shouldReceive('generate')
            ->once()
            ->andReturn($fakeReportData);

        $this->mock(Decider::class)
            ->shouldReceive('shouldPost')
            ->once()
            ->andReturn(true);

        $command = new SendPackageStatusCommand;
        $command->handle();

        Http::assertSent(function (Request $request) {
            return $request->url() == 'https://foo.ifresh.nl/foo';
        });

    }

    public function test_does_not_send_when_decider_returns_false()
    {

        $this->mock(Decider::class)
            ->shouldReceive('shouldPost')
            ->once()
            ->andReturn(false);

        $command = new SendPackageStatusCommand;
        $command->handle();

        Http::assertNothingSent();
    }
}
