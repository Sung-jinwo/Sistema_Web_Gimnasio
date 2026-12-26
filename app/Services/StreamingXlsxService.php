<?php

namespace App\Services;

use Illuminate\Support\Str;
use RuntimeException;
use XMLWriter;
use ZipArchive;

/** XLSX con cadenas inline: no conserva una celda ni un diccionario por registro. */
class StreamingXlsxService
{
    private const NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    private const MAX_FILAS_HOJA = 1048576;

    public function download(array $headings, iterable $rows, string $name)
    {
        $base = storage_path('app/private/report-exports');
        if (! is_dir($base) && ! mkdir($base, 0700, true) && ! is_dir($base)) {
            throw new RuntimeException('No se pudo preparar la exportación.');
        }
        $id = (string) Str::uuid();
        $dir = $base.'/'.$id;
        mkdir($dir, 0700);
        $path = $base.'/'.$id.'.xlsx';
        $zip = new ZipArchive;
        $xml = null;
        try {
            if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('No se pudo crear el Excel.');
            }
            $sheets = 1;
            $xml = $this->hoja($dir, $sheets, $headings);
            $number = 1;
            foreach ($rows as $row) {
                if ($number === self::MAX_FILAS_HOJA) {
                    $this->cerrarHoja($xml);
                    $xml = $this->hoja($dir, ++$sheets, $headings);
                    $number = 1;
                }
                $this->fila($xml, ++$number, array_values($row));
                if ($number % 500 === 0) {
                    $xml->flush();
                }
            }
            $this->cerrarHoja($xml);
            $xml = null;
            $types = '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
            $book = '<workbook xmlns="'.self::NS.'" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';
            $rels = '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
            for ($i = 1; $i <= $sheets; $i++) {
                $zip->addFile($dir.'/sheet'.$i.'.xml', 'xl/worksheets/sheet'.$i.'.xml');
                $types .= '<Override PartName="/xl/worksheets/sheet'.$i.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
                $book .= '<sheet name="Reporte '.$i.'" sheetId="'.$i.'" r:id="rId'.$i.'"/>';
                $rels .= '<Relationship Id="rId'.$i.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$i.'.xml"/>';
            }
            $rels .= '<Relationship Id="styles" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
            $zip->addFromString('[Content_Types].xml', $types.'</Types>');
            $zip->addFromString('xl/workbook.xml', $book.'</sheets></workbook>');
            $zip->addFromString('xl/_rels/workbook.xml.rels', $rels);
            $zip->addFromString('_rels/.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="workbook" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
            $zip->addFromString('xl/styles.xml', '<styleSheet xmlns="'.self::NS.'"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs></styleSheet>');
            if (! $zip->close()) {
                throw new RuntimeException('No se pudo completar el Excel.');
            }
        } catch (\Throwable $error) {
            if ($xml) {
                $this->cerrarHoja($xml);
            }
            if ($zip->status === ZipArchive::ER_OK) {
                try {
                    $zip->close();
                } catch (\Throwable) {
                }
            }
            if (is_file($path)) {
                unlink($path);
            }
            throw $error;
        } finally {
            foreach (glob($dir.'/sheet*.xml') ?: [] as $file) {
                unlink($file);
            }
            rmdir($dir);
        }

        return response()->download($path, $name, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Cache-Control' => 'private, no-store'])->deleteFileAfterSend(true);
    }

    private function hoja(string $dir, int $sheet, array $headings): XMLWriter
    {
        $xml = new XMLWriter;
        if (! $xml->openUri($dir.'/sheet'.$sheet.'.xml')) {
            throw new RuntimeException('No se pudo escribir la hoja.');
        }
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElementNS(null, 'worksheet', self::NS);
        $xml->startElement('cols');
        $xml->startElement('col');
        foreach (['min' => 1, 'max' => count($headings), 'width' => 24, 'customWidth' => 1] as $key => $value) {
            $xml->writeAttribute($key, (string) $value);
        }
        $xml->endElement();
        $xml->endElement();
        $xml->startElement('sheetData');
        $this->fila($xml, 1, $headings, true);

        return $xml;
    }

    private function fila(XMLWriter $xml, int $number, array $values, bool $heading = false): void
    {
        $xml->startElement('row');
        $xml->writeAttribute('r', (string) $number);
        foreach ($values as $i => $value) {
            $column = '';
            for ($n = $i + 1; $n > 0; $n = intdiv($n - 1, 26)) {
                $column = chr(65 + ($n - 1) % 26).$column;
            }
            $xml->startElement('c');
            $xml->writeAttribute('r', $column.$number);
            if ($heading) {
                $xml->writeAttribute('s', '1');
            }
            if (is_bool($value)) {
                $xml->writeAttribute('t', 'b');
                $xml->writeElement('v', $value ? '1' : '0');
            } elseif ((is_int($value) || is_float($value)) && is_finite((float) $value) && abs($value) < 1e15) {
                $xml->writeAttribute('t', 'n');
                $xml->writeElement('v', json_encode($value, JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR));
            } elseif ($value !== null) {
                $xml->writeAttribute('t', 'inlineStr');
                $xml->startElement('is');
                $xml->startElement('t');
                $xml->writeAttribute('xml:space', 'preserve');
                $xml->text(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', (string) $value));
                $xml->endElement();
                $xml->endElement();
            }
            $xml->endElement();
        }
        $xml->endElement();
    }

    private function cerrarHoja(XMLWriter $xml): void
    {
        $xml->endElement();
        $xml->endElement();
        $xml->endDocument();
        $xml->flush();
    }
}
