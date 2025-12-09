<?php

namespace App;

use RuntimeException;

class FileHelper
{
    public function readFirstLine(string $filename): string
    {
        if (!file_exists($filename)) {
            throw new RuntimeException("Файл '$filename' не существует");
        }

        if (!is_readable($filename)) {
            throw new RuntimeException("Файл '$filename' недоступен для чтения");
        }

        $handle = fopen($filename, 'r');
        if ($handle === false) {
            throw new RuntimeException("Не удалось открыть файл '$filename'");
        }

        try {
            $firstLine = fgets($handle);
            if ($firstLine === false) {
                return '';
            }
            
            return rtrim($firstLine, "\r\n");
        } finally {
            fclose($handle);
        }
    }

    public function writeLine(string $filename, string $content): bool
    {
        $dir = dirname($filename);
        
        if ($dir !== '' && $dir !== '.' && !is_dir($dir)) {
            throw new RuntimeException("Директория '$dir' не существует");
        }

        $result = file_put_contents($filename, $content . PHP_EOL);
        
        if ($result === false) {
            throw new RuntimeException("Не удалось записать в файл '$filename'");
        }

        return true;
    }
}