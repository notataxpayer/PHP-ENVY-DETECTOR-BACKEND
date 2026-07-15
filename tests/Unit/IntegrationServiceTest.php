<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Http\UploadedFile;
use App\Services\FileManagerService;
use App\Services\ParserService;
use App\Services\AnalyzerService;
use App\Services\MetricService;
use App\Services\DetectionService;

class IntegrationServiceTest extends TestCase
{
    private FileManagerService $fileManager;
    private ParserService $parser;
    private AnalyzerService $analyzer;
    private MetricService $metric;
    private DetectionService $detector;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fileManager = new FileManagerService();
        $this->parser = new ParserService();
        $this->analyzer = new AnalyzerService();
        $this->metric = new MetricService();
        $this->detector = new DetectionService();
    }

    /**
     * SCENARIO 1
     * Complete Analysis Flow
     */
    public function test_complete_analysis_flow()
    {
        $files = [
            UploadedFile::fake()->createWithContent(
                'OrderService.php',
'<?php

class User{
    public $email;
}

class OrderService{

    public $name;

    public function process(){

        $user = new User();

        $this->name;

        $user->email;
        $user->email;
        $user->email;
    }
}'
            )
        ];

        $phpFiles = $this->fileManager->filterPHP($files);

        $asts = $this->parser->parseFiles($phpFiles);

        $analysis = $this->analyzer->analyze($asts);

        $metrics = $this->metric->calculate($analysis);

        $result = $this->detector->detect($metrics);

        $this->assertCount(1, $result);

        $this->assertEquals(
            'OrderService.php',
            $result[0]['file']
        );

        $this->assertEquals(
            1,
            $result[0]['summary']['total_methods']
        );

        $this->assertEquals(
            'ENVY DETECTED',
            $result[0]['methods'][0]['status']
        );

        $this->assertEquals(
            'User',
            $result[0]['methods'][0]['dominant_class']
        );
    }

    /**
     * SCENARIO 2
     * Non PHP File
     */
    public function test_analysis_flow_with_non_php_file()
    {
        $files = [
            UploadedFile::fake()->create('document.pdf'),
            UploadedFile::fake()->create('image.png')
        ];

        $phpFiles = $this->fileManager->filterPHP($files);

        $asts = $this->parser->parseFiles($phpFiles);

        $analysis = $this->analyzer->analyze($asts);

        $metrics = $this->metric->calculate($analysis);

        $result = $this->detector->detect($metrics);

        $this->assertEquals([], $result);
    }

    /**
     * SCENARIO 3
     * Invalid PHP
     */
    public function test_analysis_flow_with_invalid_php_file()
    {
        $files = [
            UploadedFile::fake()->createWithContent(
                'Invalid.php',
'<?php

class User{

    public function process( {

'
            )
        ];

        $phpFiles = $this->fileManager->filterPHP($files);

        $asts = $this->parser->parseFiles($phpFiles);

        $analysis = $this->analyzer->analyze($asts);

        $metrics = $this->metric->calculate($analysis);

        $result = $this->detector->detect($metrics);

        $this->assertEquals([], $result);
    }

    /**
     * SCENARIO 4
     * Empty Input
     */
    public function test_analysis_flow_with_empty_input()
    {
        $files = [];

        $phpFiles = $this->fileManager->filterPHP($files);

        $asts = $this->parser->parseFiles($phpFiles);

        $analysis = $this->analyzer->analyze($asts);

        $metrics = $this->metric->calculate($analysis);

        $result = $this->detector->detect($metrics);

        $this->assertEquals([], $result);
    }
}