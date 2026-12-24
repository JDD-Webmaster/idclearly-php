<?php

namespace IDclearly\Tests;

use IDclearly\Core\Multipart;
use PHPUnit\Framework\TestCase;

final class MultipartTest extends TestCase
{
    public function testProducesABodyWhoseDeclaredBoundaryActuallyDelimitsEveryPart(): void
    {
        $file = "%PDF-1.4 fake pdf bytes";
        $built = Multipart::build(['bank_code' => '011', 'reference' => 'ref-1'], 'statement', 'statement.pdf', 'application/pdf', $file);

        preg_match('/boundary=(.+)$/', $built['contentType'], $m);
        $this->assertNotEmpty($m);
        $boundary = $m[1];

        $this->assertStringContainsString("--{$boundary}", $built['body']);
        $this->assertStringContainsString('name="bank_code"', $built['body']);
        $this->assertStringContainsString('011', $built['body']);
        $this->assertStringContainsString('name="reference"', $built['body']);
        $this->assertStringContainsString('ref-1', $built['body']);
        $this->assertStringContainsString('name="statement"; filename="statement.pdf"', $built['body']);
        $this->assertStringContainsString('Content-Type: application/pdf', $built['body']);
        $this->assertStringEndsWith("--{$boundary}--\r\n", $built['body']);
        $this->assertStringContainsString($file, $built['body']);
    }

    public function testEscapesADoubleQuoteInAFilename(): void
    {
        $built = Multipart::build([], 'statement', 'evil".pdf', 'application/pdf', 'x');
        $this->assertStringContainsString('filename="evil\\".pdf"', $built['body']);
    }
}
