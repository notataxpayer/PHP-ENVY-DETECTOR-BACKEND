<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\FileManagerService;
use Illuminate\Http\UploadedFile;

class FileManagerServiceTest extends TestCase
{
    public function test_accept_php_files()
    {
        $files = [
            UploadedFile::fake()->create('User.php'),
            UploadedFile::fake()->create('Order.php')
        ];

        $service = new FileManagerService();

        $result = $service->filterPHP($files);

        $this->assertCount(2, $result);
    }

    public function test_reject_non_php_files()
    {
        $files = [
            UploadedFile::fake()->create('document.pdf'),
            UploadedFile::fake()->create('image.png'),
            UploadedFile::fake()->create('data.txt')
        ];

        $service = new FileManagerService();

        $result = $service->filterPHP($files);

        $this->assertCount(0, $result);
    }

    public function test_return_empty_array_when_files_empty()
    {
        $service = new FileManagerService();

        $result = $service->filterPHP([]);

        $this->assertEquals([], $result);
    }
}