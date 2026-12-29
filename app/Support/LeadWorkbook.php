<?php

namespace App\Support;

use Generator;
use RuntimeException;
use XMLWriter;
use ZipArchive;

class LeadWorkbook
{
    public static function download(Generator $rows)
    {
        $sheet = tempnam(sys_get_temp_dir(), 'cj-sheet-');
        $workbook = tempnam(sys_get_temp_dir(), 'cj-xlsx-');
        try {
            $xml = new XMLWriter();
            $xml->openUri($sheet);
            $xml->startDocument('1.0', 'UTF-8');
            $xml->startElementNs(null, 'worksheet', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $xml->startElement('sheetData');
            foreach ($rows as $index => $row) {
                $xml->startElement('row');
                $xml->writeAttribute('r', (string) ($index + 1));
                foreach ($row as $column => $value) {
                    $xml->startElement('c');
                    $xml->writeAttribute('r', chr(65 + $column) . ($index + 1));
                    $xml->writeAttribute('t', 'inlineStr');
                    $xml->startElement('is');
                    $xml->startElement('t');
                    $xml->writeAttribute('xml:space', 'preserve');
                    $xml->text(preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string) $value) ?? '');
                    $xml->endElement();
                    $xml->endElement();
                    $xml->endElement();
                }
                $xml->endElement();
            }
            $xml->endDocument();
            $xml->flush();
            unset($xml);

            $zip = new ZipArchive();
            if ($zip->open($workbook, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Could not create lead workbook.');
            }
            $zip->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
            $zip->addFromString('_rels/.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
            $zip->addFromString('xl/workbook.xml', '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Leads" sheetId="1" r:id="rId1"/></sheets></workbook>');
            $zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
            $zip->addFile($sheet, 'xl/worksheets/sheet1.xml');
            if (!$zip->close()) {
                throw new RuntimeException('Could not save lead workbook.');
            }

            return response()->download($workbook, 'clean-jean-leads.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend();
        } catch (\Throwable $exception) {
            unlink($workbook);
            throw $exception;
        } finally {
            unlink($sheet);
        }
    }
}
