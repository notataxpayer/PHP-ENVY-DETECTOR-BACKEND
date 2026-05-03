<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\FileManagerService;
use App\Services\ParserService;
use App\Services\AnalyzerService;
use App\Services\MetricService;
use App\Services\DetectionService;

class AnalysisController extends Controller
{
    public function analyze(Request $request)
    {
        $files = $request->file('files');

        if (!$files) {
            return response()->json(['error' => 'No file uploaded'], 400);
        }

        if (!is_array($files)) {
            $files = [$files];
        }

        $fileManager = new FileManagerService();
        $phpFiles = $fileManager->filterPHP($files);

        if (empty($phpFiles)) {
            return response()->json(['error' => 'No PHP files found'], 400);
        }

        // STEP 1: PARSE
        $parser = new ParserService();
        $asts = $parser->parseFiles($phpFiles);

        // STEP 2: ANALYZE
        $analyzer = new AnalyzerService();
        $analysis = $analyzer->analyze($asts);

        // STEP 3: CALCULATE METRICS
        $metricService = new MetricService();
        $metrics = $metricService->calculate($analysis);

        // STEP 4: DETECT SMELL
        $detector = new DetectionService();
        $detection = $detector->detect($metrics);

        // RETURN HASIL ANALISIS
        return response()->json([
            'message'=> 'Analysis completed successfully',
            'total_files' => count($phpFiles),
            // 'analysis' => $analysis,
            // 'metrics' => $metrics,
            'detection' => $detection
        ]);
    }
}