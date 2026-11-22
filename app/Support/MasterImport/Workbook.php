<?php

namespace App\Support\MasterImport;

use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as Reader;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as Writer;
use ZipArchive;

class Workbook
{
    public const MAX_ROWS = 500;

    public static function download(string $master, array $columns)
    {
        return response()->streamDownload(function () use ($columns) {
            $book = new Spreadsheet();
            $sheet = $book->getActiveSheet()->setTitle('Data');
            foreach ($columns as $i => $name) {
                $letter = Coordinate::stringFromColumnIndex($i + 1);
                $sheet->setCellValueExplicit($letter.'1', $name, DataType::TYPE_STRING);
                $sheet->getColumnDimension($letter)->setWidth(max(16, strlen($name) + 4));
                $sheet->getStyle($letter.'2:'.$letter.(self::MAX_ROWS + 1))->getNumberFormat()
                    ->setFormatCode(NumberFormat::FORMAT_TEXT);
            }
            $sheet->freezePane('A2');
            $sheet->getStyle('A1:'.$letter.'1')->getFont()->setBold(true);
            (new Writer($book))->save('php://output');
            $book->disconnectWorksheets();
        }, 'template-'.$master.'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public static function read(UploadedFile $file, array $columns): array
    {
        $raw = match (strtolower($file->getClientOriginalExtension())) {
            'xlsx' => self::xlsx($file->getRealPath(), $columns),
            'csv' => self::csv($file->getRealPath()),
            default => throw new InvalidArgumentException('Gunakan file .xlsx atau .csv.'),
        };
        $header = array_shift($raw) ?? [];
        $header = array_map('trim', $header);
        if ($header !== $columns) {
            throw new InvalidArgumentException('Nama atau urutan kolom berbeda. Gunakan template terbaru untuk master ini.');
        }
        $rows = [];
        foreach ($raw as $offset => $cells) {
            $cells = array_map(fn ($value) => trim((string) $value), $cells);
            if (!array_filter($cells, fn ($value) => $value !== '')) continue;
            if (count($cells) !== count($columns)) {
                throw new InvalidArgumentException('Jumlah kolom salah pada baris '.($offset + 2).'.');
            }
            $rows[$offset + 2] = array_combine($columns, $cells);
        }
        if (!$rows) throw new InvalidArgumentException('File belum memiliki baris data.');
        return $rows;
    }

    private static function csv(string $path): array
    {
        $fp = fopen($path, 'rb');
        try {
            $first = preg_replace('/^\xEF\xBB\xBF/', '', (string) fgets($fp));
            $separator = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
            $rows = [str_getcsv($first, $separator, '"', '')];
            while (($line = fgetcsv($fp, 0, $separator, '"', '')) !== false) {
                if (count($rows) > self::MAX_ROWS) throw new InvalidArgumentException('Batas impor 500 baris per file.');
                if (!mb_check_encoding($line, 'UTF-8')) throw new InvalidArgumentException('Simpan CSV dengan encoding UTF-8.');
                $rows[] = $line;
            }
            return $rows;
        } finally {
            fclose($fp);
        }
    }

    private static function xlsx(string $path, array $columns): array
    {
        $width = count($columns);
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) throw new InvalidArgumentException('File Excel tidak dapat dibaca.');
        try {
            $size = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $size += $zip->statIndex($i)['size'];
                if ($size > 16 * 1024 * 1024 || $zip->numFiles > 256) {
                    throw new InvalidArgumentException('Ukuran isi workbook terlalu besar.');
                }
            }
        } finally {
            $zip->close();
        }
        $reader = new Reader();
        $info = $reader->listWorksheetInfo($path);
        if (count($info) !== 1 || $info[0]['totalRows'] > self::MAX_ROWS + 1 || $info[0]['totalColumns'] > $width) {
            throw new InvalidArgumentException('Gunakan satu sheet sesuai template, maksimal 500 baris data.');
        }
        $reader->setReadEmptyCells(false);
        $book = $reader->load($path);
        try {
            $sheet = $book->getSheet(0);
            $rows = [];
            $lastRow = $sheet->getHighestDataRow();
            if ($lastRow > self::MAX_ROWS + 1 || Coordinate::columnIndexFromString($sheet->getHighestDataColumn()) > $width) {
                throw new InvalidArgumentException('Ukuran sheet melebihi batas template.');
            }
            for ($r = 1; $r <= $lastRow; $r++) {
                $cells = [];
                for ($c = 1; $c <= $width; $c++) {
                    $cell = $sheet->getCell([$c, $r]);
                    if ($cell->isFormula() || $cell->getDataType() === DataType::TYPE_ERROR) {
                        throw new InvalidArgumentException('Gunakan nilai biasa pada sel '.$cell->getCoordinate().'.');
                    }
                    $isDate = in_array($columns[$c - 1], ['tanggal_lahir', 'tanggal_masuk'], true)
                        && is_numeric($cell->getValue()) && Date::isDateTime($cell);
                    $cells[] = $isDate ? Date::excelToDateTimeObject($cell->getValue())->format('Y-m-d')
                        : (string) $cell->getFormattedValue();
                }
                $rows[] = $cells;
            }
            return $rows;
        } finally {
            $book->disconnectWorksheets();
        }
    }
}
