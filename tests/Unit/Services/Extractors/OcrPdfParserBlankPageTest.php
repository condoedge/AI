<?php

namespace Condoedge\Ai\Tests\Unit\Services\Extractors;

use Condoedge\Ai\Services\Extractors\OcrPdfParser;
use PHPUnit\Framework\TestCase;

class OcrPdfParserBlankPageTest extends TestCase
{
    public function test_a_blank_scanned_page_does_not_lose_the_rest_of_the_document()
    {
        foreach (['gs', 'tesseract'] as $binary) {
            exec('command -v '.$binary.' 2>/dev/null', $output, $exitCode);
            if ($exitCode !== 0) {
                $this->markTestSkipped($binary.' is not installed.');
            }
        }

        $sentence = 'The syndicate of co-owners keeps a register of every unit and of the owners who hold it. ';
        $path = $this->pdf(str_repeat($sentence, 4));

        try {
            $text = (new OcrPdfParser())->extractText($path);
        } finally {
            unlink($path);
        }

        $pages = preg_split('/\f/', $text);
        $this->assertCount(2, $pages);
        $this->assertStringContainsString('register of every unit', $pages[0]);
        $this->assertSame('', trim($pages[1]));
    }

    /* A first page with text the parser reads, then a blank page that only OCR looks at. */
    private function pdf(string $text): string
    {
        $content = 'BT /F1 9 Tf 20 720 Td ('.$text.') Tj ET';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R 5 0 R] /Count 2 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 6 0 R >> >> >>',
            "<< /Length ".strlen($content)." >>\nstream\n".$content."\nendstream",
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << >> >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF\n";

        $path = tempnam(sys_get_temp_dir(), 'ocr_blank_').'.pdf';
        file_put_contents($path, $pdf);

        return $path;
    }
}
