<?php

namespace Tests;

use App\FileHelper;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class FileHelperTest extends TestCase
{
    private FileHelper $fileHelper;
    private string $tempDir;

    protected function setUp(): void
    {
        $this->fileHelper = new FileHelper();
        $this->tempDir = sys_get_temp_dir() . '/filehelper_test_' . uniqid();
        
        if (!is_dir($this->tempDir)) {
            mkdir($this->tempDir, 0777, true);
        }
    }

    protected function tearDown(): void
    {
        $files = glob($this->tempDir . '/*');
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        
        if (is_dir($this->tempDir)) {
            @rmdir($this->tempDir);
        }
    }

    private function createTempFile(?string $content = null): string
    {
        $filename = $this->tempDir . '/test_' . uniqid() . '.txt';
        
        if ($content !== null) {
            file_put_contents($filename, $content);
        }
        
        return $filename;
    }

    public function testReadFirstLineFromExistingFile(): void
    {
        $filename = $this->createTempFile("Первая строка\nВторая строка");
        
        $result = $this->fileHelper->readFirstLine($filename);
        
        $this->assertEquals("Первая строка", $result);
    }

    public function testReadFirstLineFromEmptyFile(): void
    {
        $filename = $this->createTempFile("");
        
        $result = $this->fileHelper->readFirstLine($filename);
        
        $this->assertEquals("", $result);
    }

    public function testReadFirstLineFromFileWithoutNewline(): void
    {
        $filename = $this->createTempFile("Только одна строка");
        
        $result = $this->fileHelper->readFirstLine($filename);
        
        $this->assertEquals("Только одна строка", $result);
    }

    public function testReadFirstLineThrowsExceptionWhenFileNotExists(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("не существует");
        
        $this->fileHelper->readFirstLine($this->tempDir . '/nonexistent.txt');
    }

    public function testReadFirstLineFromFileWithMultipleEmptyLines(): void
    {
        $filename = $this->createTempFile("\n\n\nТретья строка");
        
        $result = $this->fileHelper->readFirstLine($filename);
        
        $this->assertEquals("", $result);
    }

    public function testWriteLineCreatesNewFile(): void
    {
        $filename = $this->tempDir . '/newfile.txt';
        
        $result = $this->fileHelper->writeLine($filename, "Новое содержимое");
        
        $this->assertTrue($result);
        $this->assertFileExists($filename);
        $this->assertStringEqualsFile($filename, "Новое содержимое" . PHP_EOL);
    }

    public function testWriteLineOverwritesExistingFile(): void
    {
        $filename = $this->createTempFile("Старое содержимое");
        
        $result = $this->fileHelper->writeLine($filename, "Новое содержимое");
        
        $this->assertTrue($result);
        $this->assertStringEqualsFile($filename, "Новое содержимое" . PHP_EOL);
    }

    public function testWriteLineToNestedDirectoryThrowsException(): void
    {
        $filename = $this->tempDir . '/nested/deep/test.txt';
        
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("не существует");
        
        $this->fileHelper->writeLine($filename, "test");
    }


    public function testWriteAndReadFirstLine(): void
    {
        $filename = $this->tempDir . '/testfile.txt';
        
        $this->fileHelper->writeLine($filename, "Первая запись");
        
        $result = $this->fileHelper->readFirstLine($filename);
        
        $this->assertEquals("Первая запись", $result);
    }

    public function testWriteLineWithSpecialCharacters(): void
    {
        $filename = $this->tempDir . '/special.txt';
        
        $content = "Строка с табуляцией: \t и кавычками: \"'";
        $this->fileHelper->writeLine($filename, $content);
        
        $result = $this->fileHelper->readFirstLine($filename);
        
        $this->assertEquals($content, $result);
    }

    public function testMultipleWriteOperations(): void
    {
        $filename = $this->tempDir . '/multi.txt';
        
        $this->fileHelper->writeLine($filename, "Строка 1");
        $this->assertEquals("Строка 1", $this->fileHelper->readFirstLine($filename));
        
        $this->fileHelper->writeLine($filename, "Строка 2");
        $this->assertEquals("Строка 2", $this->fileHelper->readFirstLine($filename));
    }

    public function testWriteEmptyString(): void
    {
        $filename = $this->tempDir . '/empty.txt';
        
        $this->fileHelper->writeLine($filename, "");
        
        $this->assertFileExists($filename);
        $result = $this->fileHelper->readFirstLine($filename);
        $this->assertEquals("", $result);
    }

    public function testWriteVeryLongLine(): void
    {
        $filename = $this->tempDir . '/long.txt';
        
        $longString = str_repeat("a", 10000);
        $this->fileHelper->writeLine($filename, $longString);
        
        $result = $this->fileHelper->readFirstLine($filename);
        $this->assertEquals($longString, $result);
    }

    public function testWriteLineWithUnicode(): void
    {
        $filename = $this->tempDir . '/unicode.txt';
        
        $content = "Привет мир!";
        $this->fileHelper->writeLine($filename, $content);
        
        $result = $this->fileHelper->readFirstLine($filename);
        $this->assertEquals($content, $result);
    }

    public function testWriteLineCreatesFileInCurrentDirectory(): void
    {
        $originalDir = getcwd();
        chdir($this->tempDir);
        
        try {
            $filename = './current_dir_test.txt';
            $this->fileHelper->writeLine($filename, "Тест в текущей директории");
            
            $this->assertFileExists($filename);
            $result = $this->fileHelper->readFirstLine($filename);
            $this->assertEquals("Тест в текущей директории", $result);
            
            unlink($filename);
        } finally {
            chdir($originalDir);
        }
    }
}