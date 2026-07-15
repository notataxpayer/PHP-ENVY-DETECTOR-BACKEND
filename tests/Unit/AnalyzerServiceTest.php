<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\AnalyzerService;
use PhpParser\ParserFactory;

class AnalyzerServiceTest extends TestCase
{
    private function createAst(string $code)
    {
        $parser = (new ParserFactory())->createForNewestSupportedVersion();

        return [
            [
                'file' => 'Test.php',
                'ast' => $parser->parse($code)
            ]
        ];
    }

    public function test_detect_method_assignment_and_property_access()
    {
        $asts = $this->createAst(
            '<?php

            class OrderService {

                public function process()
                {
                    $user = new User();

                    $this->name;

                    $user->email;
                }
            }'
        );

        $service = new AnalyzerService();

        $result = $service->analyze($asts);

        $this->assertArrayHasKey('process', $result[0]['methods']);

        $this->assertEquals(
            1,
            $result[0]['methods']['process']['local_access']
        );

        $this->assertEquals(
            1,
            $result[0]['methods']['process']['foreign_access']
        );
    }

    public function test_process_property_access_without_method_information()
    {
        $asts = $this->createAst(
            '<?php

            class OrderService {

                public $name;
            }'
        );

        $service = new AnalyzerService();

        $result = $service->analyze($asts);

        $this->assertEmpty($result[0]['methods']);
    }

    public function test_detect_method_and_property_access_without_assignment()
    {
        $asts = $this->createAst(
            '<?php

            class OrderService {

                public function process()
                {
                    $customer->name;
                }
            }'
        );

        $service = new AnalyzerService();

        $result = $service->analyze($asts);

        $this->assertArrayHasKey('process', $result[0]['methods']);

        $this->assertEquals(
            1,
            $result[0]['methods']['process']['foreign_access']
        );
    }

    public function test_detect_method_and_assignment_without_property_access()
    {
        $asts = $this->createAst(
            '<?php

            class OrderService {

                public function process()
                {
                    $user = new User();
                }
            }'
        );

        $service = new AnalyzerService();

        $result = $service->analyze($asts);

        $this->assertArrayHasKey('process', $result[0]['methods']);

        $this->assertEquals(
            0,
            $result[0]['methods']['process']['local_access']
        );

        $this->assertEquals(
            0,
            $result[0]['methods']['process']['foreign_access']
        );
    }

    public function test_return_empty_result_when_ast_empty()
    {
        $service = new AnalyzerService();

        $result = $service->analyze([]);

        $this->assertEquals([], $result);
    }
}