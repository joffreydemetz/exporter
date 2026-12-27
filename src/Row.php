<?php

declare(strict_types=1);

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\Exporter;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Spreadsheet row — cells are assigned to columns in insertion order.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
abstract class Row
{
    /** @var array<string, Cell> keyed by column letter */
    protected array $cells = [];

    protected int $rowNumber = 0;

    /**
     * Writes the row's cells to the worksheet, at row $rowNumber.
     */
    abstract public function toSpreadsheet(Worksheet $worksheet): void;

    /**
     * Adds one cell per value, in order (A, B, C…), as addCell() does.
     *
     * @param array<mixed> $data
     */
    public function setData(array $data): static
    {
        foreach ($data as $value) {
            $this->addCell($value);
        }
        return $this;
    }

    /**
     * The spreadsheet row the cells go to (1 is the first).
     */
    public function setRowNumber(int $rowNumber): static
    {
        $this->rowNumber = $rowNumber;
        return $this;
    }

    /**
     * Adds a cell in the next column: a Cell, an object `{value, type}`, or a plain value
     * (a String cell).
     *
     * @throws \ValueError when the type is not one of CellType's
     */
    public function addCell(mixed $value): static
    {
        $this->cells[$this->getNextColumn()] = Cell::from($value);
        return $this;
    }

    /**
     * The letter of the next free column (A… Z, AA…).
     */
    protected function getNextColumn(): string
    {
        return Coordinate::stringFromColumnIndex(count($this->cells) + 1);
    }
}
