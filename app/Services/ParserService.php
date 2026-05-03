<?php

namespace App\Services;
use PhpParser\ParserFactory;

class ParserService
{
    public function parseFiles($files)
    {
        $parser = (new ParserFactory)->createForNewestSupportedVersion(); // Sebelumnya coba yg versi 7 gabisa, jadi lgsg pakai ke NewestSupportedVersion
        $asts = [];
        foreach ($files as $file) {
            $code = file_get_contents($file->getPathname());
            try {
                $ast = $parser->parse($code);
                $asts[] = [
                    'file' => $file->getClientOriginalName(),
                    'ast' => $ast
                ];
            } catch (\Exception $e) {
                continue;
            }
        }
        return $asts;
    }
}