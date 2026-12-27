<?php

declare(strict_types=1);

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\Exporter;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Spreadsheet data row — each cell written as its CellType says.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Line extends Row
{
    /**
     * Writes each cell by its type (see CellType).
     */
    public function toSpreadsheet(Worksheet $worksheet): void
    {
        foreach ($this->cells as $column => $cell) {
            $value = $cell->value;

            [$value, $dataType, $horizontal] = match ($cell->type) {
                CellType::String, CellType::Email => [$value, DataType::TYPE_STRING, Alignment::HORIZONTAL_LEFT],
                CellType::Date => [$value, DataType::TYPE_STRING, Alignment::HORIZONTAL_CENTER],
                // a database flag (1 / "1") counts as true
                CellType::Bool => [in_array($value, [true, 1, '1'], true) ? 'X' : '', DataType::TYPE_STRING, Alignment::HORIZONTAL_CENTER],
                CellType::Text, CellType::Phone, CellType::Formula => [
                    '="' . str_replace('"', '""', is_scalar($value) || $value instanceof \Stringable ? (string) $value : '') . '"',
                    DataType::TYPE_FORMULA,
                    Alignment::HORIZONTAL_LEFT,
                ],
                CellType::Number, CellType::Id => [$value, self::numericType($value), Alignment::HORIZONTAL_RIGHT],
                CellType::Euro => [$value, self::numericType($value), Alignment::HORIZONTAL_LEFT],
            };

            $coordinate = $column . $this->rowNumber;

            $worksheet->setCellValueExplicit($coordinate, $value, $dataType);

            $style = $worksheet->getStyle($coordinate);
            $style->getAlignment()->applyFromArray([
                'horizontal' => $horizontal,
                'vertical' => Alignment::VERTICAL_TOP,
                'wrapText' => false,
            ]);

            if (CellType::Euro === $cell->type) {
                $style->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_CURRENCY_EUR_INTEGER);
            }
        }
    }

    /**
     * A value PhpSpreadsheet refuses as a number ('' from an empty column, a French 12,50)
     * is written as text instead of aborting the export.
     */
    private static function numericType(mixed $value): string
    {
        return null === $value || is_bool($value) || is_numeric($value)
            ? DataType::TYPE_NUMERIC
            : DataType::TYPE_STRING;
    }
}
