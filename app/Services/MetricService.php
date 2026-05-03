<?php

namespace App\Services;

class MetricService
{
    public function calculate($analysis){
        $results = [];

        foreach ($analysis as $fileData){
            $fileName = $fileData['file'];
            $methods = $fileData['methods'];

            $methodResults = [];

            foreach ($methods as $methodName => $data){
                $local = $data['local_access'];
                $foreign = $data['foreign_access'];

                $total = $local + $foreign;
                
                // ATFD
                $ATFD = $foreign;

                // LAA
                $LAA = $total > 0 ? $local / $total : 0;

                // FDP
                $FDP = count($data['foreign_classes']);

                $methodResults[$methodName] = [
                    'ATFD' => $ATFD,
                    'LAA' => round($LAA, 2),
                    'FDP' => $FDP,
                    'foreign_access_by_class' => $data['foreign_access_by_class'] ?? []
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