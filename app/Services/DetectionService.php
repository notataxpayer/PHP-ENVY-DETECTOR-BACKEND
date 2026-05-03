<?php

namespace App\Services;

class DetectionService
{
    public function detect($metrics)
    {
        $results = [];

        foreach ($metrics as $fileData){
            $fileName = $fileData['file'];
            $methods = $fileData['methods'];

            $methodResults = [];

            foreach ($methods as $methodName => $data){
                $ATFD = $data['ATFD'];
                $LAA = $data['LAA'];
                $FDP = $data['FDP'];
                
                $isFeatureEnvy = $ATFD >= 2 && $LAA < 0.33 && $FDP >=2;

                $methodResults[$methodName] = [
                    'ATFD' => $ATFD,
                    'LAA' => $LAA,
                    'FDP' => $FDP,
                    'is_feature_envy' => $isFeatureEnvy
                ];
            }

            $results[] = [
                'file' => $fileName,
                'methods' => $methodResults
            ];
        }

        return $results;
    }
}