<?php

namespace App\Services;

class DetectionService
{
    public function detect($metrics)
    {
        $results = [];

        foreach ($metrics as $fileData) {

            $fileName = $fileData['file'];
            $methods = $fileData['methods'];

            $methodResults = [];

            foreach ($methods as $methodName => $data) {

                $ATFD = $data['ATFD'];
                $LAA = $data['LAA'];
                $FDP = $data['FDP'];

                $distribution = $data['foreign_access_by_class'] ?? [];

                // Feature Envy rule
                $isFeatureEnvy =
                    $ATFD >= 2 &&
                    $LAA < 0.33 &&
                    $FDP >= 2;

                // Status (USER-FRIENDLY)
                $status = $isFeatureEnvy ? 'ENVY DETECTED' : 'PASSED';

                // Cari dominant class
                $dominantClass = null;
                $maxAccess = 0;

                foreach ($distribution as $class => $count) {
                    if ($count > $maxAccess) {
                        $maxAccess = $count;
                        $dominantClass = $class;
                    }
                }

                // Recommendation
                if ($isFeatureEnvy && $dominantClass) {
                    $recommendation = "Move method '{$methodName}' to class '{$dominantClass}'";
                } else {
                    $recommendation = "No refactoring needed";
                }

                $methodResults[] = [
                    'method' => $methodName,
                    'status' => $status,
                    'dominant_class' => $dominantClass,
                    'recommendation' => $recommendation
                ];
            }

            // Summary
            $passedCount = count(array_filter($methodResults, function ($m) {
                return $m['status'] === 'PASSED';
            }));

            $failedCount = count(array_filter($methodResults, function ($m) {
                return $m['status'] === 'ENVY DETECTED';
            }));

            $results[] = [
                'file' => $fileName,
                'summary' => [
                    'total_methods' => count($methodResults),
                    'passed_count' => $passedCount,
                    'failed_count' => $failedCount
                ],
                'methods' => $methodResults
            ];
        }

        return $results;
    }
}