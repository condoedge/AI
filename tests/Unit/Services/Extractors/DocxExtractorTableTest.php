<?php

namespace Condoedge\Ai\Tests\Unit\Services\Extractors;

use Condoedge\Ai\Services\Extractors\DocxExtractor;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PHPUnit\Framework\TestCase;

class DocxExtractorTableTest extends TestCase
{
    public function test_a_table_is_read_row_by_row_with_its_links()
    {
        $word = new PhpWord();
        $section = $word->addSection();
        $section->addText('Coordonnées des copropriétaires');
        $table = $section->addTable();
        $table->addRow();
        $table->addCell()->addText('101');
        $table->addCell()->addText('Hélène Bouchard');
        $table->addCell()->addLink('mailto:helene@example.com', 'helene@example.com');
        $table->addRow();
        $table->addCell()->addText('102');
        $table->addCell()->addText('Marc Tremblay');
        $table->addCell()->addText('');

        $path = tempnam(sys_get_temp_dir(), 'docx_table_').'.docx';
        IOFactory::createWriter($word, 'Word2007')->save($path);

        try {
            $text = (new DocxExtractor())->extract($path);
        } finally {
            unlink($path);
        }

        $this->assertSame("Coordonnées des copropriétaires\n101 | Hélène Bouchard | helene@example.com\n102 | Marc Tremblay |", $text);
    }
}
