<?php

namespace Tests\Unit\Generators;

use IFresh\PackageHealth\DataObjects\Report;
use IFresh\PackageHealth\Generators\ReportGenerator;
use IFresh\PackageHealth\Repositories\PackageRepository;
use Tests\TestCase;

class ReportGeneratorTest extends TestCase
{
    public function test_generates_a_report()
    {
        $this->mock(PackageRepository::class, function ($mock) {
            $mock->shouldReceive('majorUpdates')->once()->andReturn(collect());
            $mock->shouldReceive('minorUpdates')->once()->andReturn(collect());
            $mock->shouldReceive('patchUpdates')->once()->andReturn(collect());
            $mock->shouldReceive('hasVulnerabilities')->once()->andReturn(false);
        });

        $report = app(ReportGenerator::class)->generate();

        $this->assertInstanceOf(Report::class, $report);
    }
}
