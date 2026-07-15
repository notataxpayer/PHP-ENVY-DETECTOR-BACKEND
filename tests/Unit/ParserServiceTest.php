<?php

namespace Tests\Unit;

use App\Services\ParserService;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ParserServiceTest extends TestCase
{
    public function test_parse_valid_php_file()
    {
        $file = UploadedFile::fake()->createWithContent(
            'ValidClass.php',
            '<?php
            class User {
                public function getName() {
                    return "John";
                }
            }'
        );

        $service = new ParserService();

        $result = $service->parseFiles([$file]);

        $this->assertCount(1, $result);
        $this->assertEquals('ValidClass.php', $result[0]['file']);
        $this->assertNotEmpty($result[0]['ast']);
    }

    public function test_skip_invalid_php_file()
    {
        $file = UploadedFile::fake()->createWithContent(
            'InvalidClass.php',
            '<?php
            class User {
                public function getName( {
            '
        );

        $service = new ParserService();

        $result = $service->parseFiles([$file]);

        $this->assertCount(0, $result);
    }

    public function test_return_empty_array_when_no_files()
    {
        $service = new ParserService();

        $result = $service->parseFiles([]);

        $this->assertIsArray($result);
        $this->assertCount(0, $result);
    }
}