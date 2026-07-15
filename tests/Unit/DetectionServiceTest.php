<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\DetectionService;

class DetectionServiceTest extends TestCase
{
    /**
     * Skenario 1
     * Feature Envy terdeteksi dan rekomendasi Move Method diberikan.
     */
    public function test_detect_feature_envy()
    {
        $metrics = [
            [
                'file' => 'Test.php',
                'methods' => [
                    'process' => [
                        'ATFD' => 3,
                        'LAA' => 0.20,
                        'FDP' => 1,
                        'foreign_access_by_class' => [
                            'User' => 5
                        ]
                    ]
                ]
            ]
        ];

        $service = new DetectionService();

        $result = $service->detect($metrics);

        $this->assertEquals(
            'ENVY DETECTED',
            $result[0]['methods'][0]['status']
        );

        $this->assertEquals(
            'User',
            $result[0]['methods'][0]['dominant_class']
        );

        $this->assertStringContainsString(
            'User',
            $result[0]['methods'][0]['recommendation']
        );
    }

    /**
     * Skenario 2
     * Nilai metrik tidak memenuhi threshold sehingga status PASSED.
     */
    public function test_passed_when_threshold_not_met()
    {
        $metrics = [
            [
                'file' => 'Test.php',
                'methods' => [
                    'process' => [
                        'ATFD' => 1,
                        'LAA' => 0.80,
                        'FDP' => 1,
                        'foreign_access_by_class' => [
                            'User' => 2
                        ]
                    ]
                ]
            ]
        ];

        $service = new DetectionService();

        $result = $service->detect($metrics);

        $this->assertEquals(
            'PASSED',
            $result[0]['methods'][0]['status']
        );

        $this->assertEquals(
            'No refactoring needed',
            $result[0]['methods'][0]['recommendation']
        );
    }

    /**
     * Skenario 3
     * Feature Envy terpenuhi tetapi tidak terdapat dominant class.
     */
    public function test_no_dominant_class_when_distribution_empty()
    {
        $metrics = [
            [
                'file' => 'Test.php',
                'methods' => [
                    'process' => [
                        'ATFD' => 1,
                        'LAA' => 0.80,
                        'FDP' => 0,
                        'foreign_access_by_class' => []
                    ]
                ]
            ]
        ];

        $service = new DetectionService();

        $result = $service->detect($metrics);

        $this->assertEquals(
            'PASSED',
            $result[0]['methods'][0]['status']
        );

        $this->assertNull(
            $result[0]['methods'][0]['dominant_class']
        );

        $this->assertEquals(
            'No refactoring needed',
            $result[0]['methods'][0]['recommendation']
        );
    }

    /**
     * Skenario 4
     * File tidak memiliki method.
     */
    public function test_file_without_methods()
    {
        $metrics = [
            [
                'file' => 'Test.php',
                'methods' => []
            ]
        ];

        $service = new DetectionService();

        $result = $service->detect($metrics);

        $this->assertEquals(
            0,
            $result[0]['summary']['total_methods']
        );

        $this->assertEquals(
            0,
            $result[0]['summary']['passed_count']
        );

        $this->assertEquals(
            0,
            $result[0]['summary']['failed_count']
        );
    }

    /**
     * Skenario 5
     * Collection metrics kosong.
     */
    public function test_return_empty_result_when_metrics_empty()
    {
        $service = new DetectionService();

        $result = $service->detect([]);

        $this->assertEquals([], $result);
    }

    /**
     * Skenario 6
     * Memilih dominant class dengan jumlah foreign access terbesar.
     */
    public function test_multiple_distribution_choose_highest_access()
    {
        $metrics = [
            [
                'file' => 'Test.php',
                'methods' => [
                    'process' => [
                        'ATFD' => 3,
                        'LAA' => 0.20,
                        'FDP' => 1,
                        'foreign_access_by_class' => [
                            'User' => 2,
                            'Order' => 5,
                            'Product' => 3
                        ]
                    ]
                ]
            ]
        ];

        $service = new DetectionService();

        $result = $service->detect($metrics);

        $this->assertEquals(
            'ENVY DETECTED',
            $result[0]['methods'][0]['status']
        );

        $this->assertEquals(
            'Order',
            $result[0]['methods'][0]['dominant_class']
        );

        $this->assertStringContainsString(
            'Order',
            $result[0]['methods'][0]['recommendation']
        );
    }
}