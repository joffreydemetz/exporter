<?php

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
 * Spreadsheet data row — cell rendering driven by the cell `type`
 * (string / bool / formula / text / phone / id / number / euro / date).
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Line extends Row
{
    /**
     * Writes each cell by its type: `string` as text (left); `bool` X for true, 1 or "1",
     * else empty (centred); `formula`, `text`, `phone` as a `="…"` formula, which keeps
     * leading zeros; `id` and `number` as numbers (right) and `euro` as whole euros —
     * text when the value is not numeric; `date` as centred text.
     */
    public function toSpreadsheet(Worksheet $worksheet): void
    {
        foreach ($this->cells as $column => $cell) {
            $style = [];
            $style['horizontal'] = Alignment::HORIZONTAL_LEFT;
            $style['vertical'] = Alignment::VERTICAL_TOP;
            $style['wrapText'] = false;

            $dataType = DataType::TYPE_STRING;
            $text = $cell->value;

            if ('bool' === $cell->type) {
                // a database flag (1 / "1") counts as true
                $text = true === $cell->value || 1 === $cell->value || '1' === $cell->value ? 'X' : '';
            }

            if ('formula' === $cell->type || 'text' === $cell->type || 'phone' === $cell->type) {
                $text = '="' . str_replace('"', '""', (string) $cell->value) . '"';
                $dataType = DataType::TYPE_FORMULA;
            }

            // a value PhpSpreadsheet refuses as a number ('' from an empty column,
            // a French 12,50) is written as text instead of aborting the export
            $numeric = null === $cell->value || \is_bool($cell->value) || \is_numeric($cell->value);

            if ('id' === $cell->type || 'number' === $cell->type) {
                $style['horizontal'] = Alignment::HORIZONTAL_RIGHT;
                $dataType = $numeric ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING;
            }

            if ('euro' === $cell->type) {
                $dataType = $numeric ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING;
            }

            if ('date' === $cell->type || 'bool' === $cell->type) {
                $style['horizontal'] = Alignment::HORIZONTAL_CENTER;
            }

            $worksheet->setCellValueExplicit($column . $this->rowNumber, $text, $dataType);

            $worksheet->getStyle($column . $this->rowNumber)->getAlignment()
              ->applyFromArray($style);

            if ('euro' === $cell->type) {
                $worksheet->getStyle($column . $this->rowNumber)->getNumberFormat()
                  ->setFormatCode(NumberFormat::FORMAT_CURRENCY_EUR_INTEGER);
            }
        }
    }
}
