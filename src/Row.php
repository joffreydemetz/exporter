<?php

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
    /**
     * Trimmed around a string cell: trim()'s default list plus the form feed, which PHP 8.6
     * strips by default and 8.2-8.5 did not — the same text on every version.
     */
    private const WHITESPACE = " \n\r\t\v\0\f";

    /** @var \stdClass[] keyed by column letter */
    protected array $cells = [];

    protected int $rowNumber = 0;

    /**
     * Writes the row's cells to the worksheet, at row $rowNumber.
     */
    abstract public function toSpreadsheet(Worksheet $worksheet): void;

    /**
     * Adds one cell per value, in order (A, B, C…). A value is a plain value (a string
     * cell) or an object `{value, type}`.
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
     * Adds a cell in the next column: a plain value, or an object `{value, type}`.
     */
    public function addCell(mixed $value): static
    {
        $x = $this->getNextColumn();
        $this->cells[$x] = $this->checkCellValue($value);
        return $this;
    }

    /**
     * The cell as an object `{value, type}`: a copy of the caller's object (left as given),
     * `type` defaulting to `string`; a string cell's text is trimmed, an int or a float
     * there becomes its text.
     */
    protected function checkCellValue(mixed $value): \stdClass
    {
        $value = is_object($value)
          ? clone $value
          : (object) ['value' => $value];

        if (!isset($value->type)) {
            $value->type = 'string';
        }

        if ('string' === $value->type && (is_string($value->value) || is_int($value->value) || is_float($value->value))) {
            $value->value = trim((string) $value->value, self::WHITESPACE);
        }

        return $value;
    }

    /**
     * The letter of the next free column (A… Z, AA…).
     */
    protected function getNextColumn(): string
    {
        return Coordinate::stringFromColumnIndex(count($this->cells) + 1);
    }
}
