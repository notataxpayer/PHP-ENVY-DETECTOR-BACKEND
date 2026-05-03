<?php

namespace App\Services;

class FileManagerService
{
    public function filterPHP($files)
    {
        $phpFiles = [];
        foreach ($files as $file) {
            if ($file->getClientOriginalExtension() === 'php') {
                $phpFiles[] = $file;
            }
        }
        return $phpFiles;
    }
}