<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\MetricService;

class MetricServiceTest extends TestCase
{
    public function test_calculate_metrics_with_local_and_foreign_access()
    {
        $analysis = [
            [
                'file' => 'Test.php',
                'methods' => [
                    'process' => [
                        'local_access' => 2,
                        'foreign_access' => 3,
                        'foreign_classes' => [
                            'User',
                            'Order'
                        ],
                        'foreign_access_by_class' => []
                    ]
                ]
            ]
        ];

        $service = new MetricService();

        $result = $service->calculate($analysis);

        $this->assertEquals(
            3,
            $result[0]['methods']['process']['ATFD']
        );

        $this->assertEquals(
            0.40,
            $result[0]['methods']['process']['LAA']
        );

        $this->assertEquals(
            2,
            $result[0]['methods']['process']['FDP']
        );
    }

    public function test_calculate_metrics_when_total_access_zero()
    {
        $analysis = [
            [
                'file' => 'Test.php',
                'methods' => [
                    'process' => [
                        'local_access' => 0,
                        'foreign_access' => 0,
                        'foreign_classes' => [],
                        'foreign_access_by_class' => []
                    ]
                ]
            ]
        ];

        $service = new MetricService();

        $result = $service->calculate($analysis);

        $this->assertEquals(
            0,
            $result[0]['methods']['process']['ATFD']
        );

        $this->assertEquals(
            0,
            $result[0]['methods']['process']['LAA']
        );

        $this->assertEquals(
            0,
            $result[0]['methods']['process']['FDP']
        );
    }

    public function test_return_empty_result_when_analysis_empty()
    {
        $service = new MetricService();

        $result = $service->calculate([]);

        $this->assertEquals([], $result);
    }
    public function test_return_empty_methods_when_method_collection_is_empty()
    {
        $analysis = [
            [
                'file' => 'Test.php',
                'methods' => []
            ]
        ];

        $service = new MetricService();

        $result = $service->calculate($analysis);

        $this->assertEquals('Test.php', $result[0]['file']);
        $this->assertEmpty($result[0]['methods']);
    }
}