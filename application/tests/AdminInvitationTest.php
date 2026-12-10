<?php

namespace Application\Tests;

defined('DS') or exit('No direct access.');

class AdminInvitationTest extends \PHPUnit\Framework\TestCase
{
    use \System\Testing\Http;

    public function testInvitationPageAndUploadRequireAnAdmin()
    {
        $this->get('admin/invitations')->assert_redirect('admin/login');
        $this->post('admin/invitations')->assert_redirect('admin/login');
        $this->post('admin/invitations/1/status', ['status' => 'sent'])->assert_redirect('admin/login');

        $this->acting_as((object) ['id' => 99, 'is_admin' => 0]);
        $this->get('admin/invitations')->assert_forbidden();
        $this->post('admin/invitations')->assert_forbidden();
        $this->post('admin/invitations/1/status', ['status' => 'sent'])->assert_forbidden();
    }

    public function testInvitationUploadRejectsIncorrectCsrfToken()
    {
        $this->acting_as((object) ['id' => 1, 'is_admin' => 1])
            ->post('admin/invitations', [], ['X-Csrf-Token' => 'invalid'])
            ->assert_status(422);
    }

    public function testInvitationStatusRequiresCsrfAndAValidStatus()
    {
        $this->acting_as((object) ['id' => 1, 'is_admin' => 1]);
        $this->post('admin/invitations/1/status', ['status' => 'sent'], ['X-Csrf-Token' => 'invalid'])
            ->assert_status(422);
        $this->post('admin/invitations/1/status', ['status' => 'delivered'])->assert_status(422);
        $this->post('admin/invitations/1/status', ['status' => ['sent']])->assert_status(422);
    }

    public function testReadsFirstWorkbookSheetAndKeepsCorrectRecipients()
    {
        $sheet = '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
            .'<row r="1"><c r="B1" t="s"><v>0</v></c><c r="D1" t="inlineStr"><is><t>No. WA</t></is></c></row>'
            .'<row r="2"><c r="B2" t="s"><v>1</v></c><c r="D2" t="s"><v>2</v></c></row>'
            .'<row r="3"><c r="B3" t="inlineStr"><is><t>Rian</t></is></c><c r="D3"><v>8.1234567891E+10</v></c></row>'
            .'<row r="4"><c r="B4" t="s"><v>1</v></c><c r="D4"><v>6281234567890</v></c></row>'
            .'<row r="6"><c r="B6" t="inlineStr"><is><t>Adi</t></is></c><c r="D6" t="inlineStr"><is><t>08123 ext 10</t></is></c></row>'
            .'<row r="7"><c r="D7"><v>6281234567892</v></c></row>'
            .'</sheetData></worksheet>';
        $file = $this->workbook($sheet);

        try {
            list($guests, $issues) = \Wedding_Guest_List::read($file);
            $this->assertSame([
                ['name' => 'Nadia & Keluarga', 'phone' => '6281234567890'],
                ['name' => 'Rian', 'phone' => '6281234567891'],
            ], $guests);
            $this->assertSame([4, 6, 7], array_keys($issues));
            $this->assertStringContainsString('baris 2', $issues[4]);
        } finally {
            unlink($file);
        }
    }

    public function testRejectsXmlWithDocumentTypeDeclarations()
    {
        $file = $this->workbook('<!DOCTYPE worksheet [<!ELEMENT worksheet ANY>]><worksheet/>');

        try {
            $this->expectException(\InvalidArgumentException::class);
            $this->expectExceptionMessage('Isi file Excel tidak valid');
            \Wedding_Guest_List::read($file);
        } finally {
            unlink($file);
        }
    }

    public function testReadsSheetsWithXmlNamespacePrefixes()
    {
        $sheet = '<x:worksheet xmlns:x="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><x:sheetData>'
            .'<x:row r="1"><x:c r="A1" t="s"><x:v>0</x:v></x:c><x:c r="B1" t="inlineStr"><x:is><x:t>No WA</x:t></x:is></x:c></x:row>'
            .'<x:row r="2"><x:c r="A2" t="inlineStr"><x:is><x:t>Nadia</x:t></x:is></x:c><x:c r="B2"><x:v>6281234567890</x:v></x:c></x:row>'
            .'</x:sheetData></x:worksheet>';
        $file = $this->workbook($sheet);

        try {
            $this->assertSame([[['name' => 'Nadia', 'phone' => '6281234567890']], []], \Wedding_Guest_List::read($file));
        } finally {
            unlink($file);
        }
    }

    private function workbook($sheet)
    {
        if (! class_exists('ZipArchive') || ! function_exists('simplexml_load_string')) {
            $this->markTestSkipped('ZIP and SimpleXML are required to read Excel files.');
        }

        $file = tempnam(sys_get_temp_dir(), 'wedding-test-');
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($file, \ZipArchive::OVERWRITE));
        $zip->addFromString('xl/workbook.xml', '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Tamu" sheetId="2" r:id="rId2"/><sheet name="Catatan" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="/xl/worksheets/sheet2.xml"/></Relationships>');
        $zip->addFromString('xl/worksheets/sheet1.xml', '<worksheet/>');
        $zip->addFromString('xl/worksheets/sheet2.xml', $sheet);
        $zip->addFromString('xl/sharedStrings.xml', '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><si><t>Nama</t></si><si><r><t xml:space="preserve">Nadia </t></r><r><t>&amp; Keluarga</t></r></si><si><t>+62 812-3456-7890</t></si></sst>');
        $zip->close();

        return $file;
    }
}
