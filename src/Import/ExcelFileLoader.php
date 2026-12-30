<?php

namespace Hboie\DataIOBundle\Import;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Iterator;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ExcelFileLoader implements \Iterator
{
    /**
     * @var Spreadsheet
     */
    private $phpSpreadsheet;

    /**
     * @var Iterator
     */
    private $phpSpreadsheetWorksheetIterator;

    /**
     * @param string $filename
     * @throws \PhpOffice\PhpSpreadsheet\Reader\Exception
     */
    public function openFile($filename)
    {
        $this->phpSpreadsheet = IOFactory::load($filename);
        $this->phpSpreadsheetWorksheetIterator = $this->phpSpreadsheet->getWorksheetIterator();
    }

    /**
     * close file
     */
    public function closeFile()
    {
        $this->phpSpreadsheet->disconnectWorksheets();
    }

    /**
     * @return int
     */
    public function getNbOfSheets()
    {
        return $this->phpSpreadsheet->getSheetCount();
    }

    /**
     * @return Worksheet
     */
    public function getCurrentWorksheet()
    {
        return $this->phpSpreadsheetWorksheetIterator->current();
    }

    /**
     * @return \Hboie\DataIOBundle\Import\ExcelSheetLoader
     * @throws \PhpOffice\PhpSpreadsheet\Exception
     */
    public function getCurrentExcelSheetLoader()
    {
        return new ExcelSheetLoader($this->phpSpreadsheetWorksheetIterator->current());
    }

    public function next(): void
    {
        $this->phpSpreadsheetWorksheetIterator->next();
    }

    public function key(): int
    {
        return $this->phpSpreadsheetWorksheetIterator->key();
    }

    public function valid(): bool
    {
        return $this->phpSpreadsheetWorksheetIterator->valid();
    }

    public function rewind(): void
    {
        $this->phpSpreadsheetWorksheetIterator->rewind();
    }

    public function current(): Worksheet
    {
        return $this->phpSpreadsheetWorksheetIterator->current();
    }
}
