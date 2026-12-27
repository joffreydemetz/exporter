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
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv;

/**
 * Multi-worksheet spreadsheet exporter (xlsx / csv / ods / pdf).
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Exporter
{
    protected Spreadsheet $spreadsheet;

    /** @var array<Row[]> worksheet name => its rows, in order */
    protected array $worksheets = [];

    protected Writer $writer = Writer::Xlsx;

    /**
     * @param string $creator  The document's creator and last editor
     */
    public function __construct(string $creator = 'JDZ')
    {
        $this->spreadsheet = new Spreadsheet();

        $this->spreadsheet->getProperties()
          ->setCreator($creator)
          ->setLastModifiedBy($creator)
          ->setSubject('Export')
          ->setTitle('Export');
    }

    /**
     * The document's creator and last editor.
     */
    public function setCreator(string $creator): static
    {
        $this->spreadsheet->getProperties()
          ->setCreator($creator)
          ->setLastModifiedBy($creator);

        return $this;
    }

    /**
     * The document's title (a property, not a worksheet name).
     */
    public function setTitle(string $title): static
    {
        $this->spreadsheet->getProperties()
          ->setTitle($title);

        return $this;
    }

    /**
     * The document's subject.
     */
    public function setSubject(string $subject): static
    {
        $this->spreadsheet->getProperties()
          ->setSubject($subject);

        return $this;
    }

    /**
     * The document's description.
     */
    public function setDescription(string $description): static
    {
        $this->spreadsheet->getProperties()
          ->setDescription($description);

        return $this;
    }

    /**
     * false switches csv off: back to xlsx when csv was the writer, any other writer stays.
     */
    public function withCsv(bool $csv = true): static
    {
        return $this->toggle(Writer::Csv, $csv);
    }

    /**
     * false switches ods off: back to xlsx when ods was the writer, any other writer stays.
     */
    public function withOds(bool $ods = true): static
    {
        return $this->toggle(Writer::Ods, $ods);
    }

    /**
     * The output format, or its name: `xlsx`, `csv`, `ods`, `pdf` (needs tecnickcom/tcpdf).
     *
     * @throws \ValueError on any other name
     */
    public function setWriter(Writer|string $writer): static
    {
        $this->writer = is_string($writer) ? Writer::from($writer) : $writer;
        return $this;
    }

    /**
     * The output format.
     */
    public function getWriter(): Writer
    {
        return $this->writer;
    }

    /**
     * Fills a worksheet from associative rows: the header holds every key of every row, in
     * the order first met, and each value goes under its key (empty where a row lacks it).
     * The rows may be keyed any way (a list or not).
     *
     * @param array<array<mixed>> $rows
     * @param string $worksheet  Its name ('Sheet' when empty), made valid at render()
     * @throws \Exception  when $rows is empty, unless $canBeEmpty
     */
    public function setRows(array $rows, string $worksheet = '', bool $canBeEmpty = false): static
    {
        if (empty($rows)) {
            if (true === $canBeEmpty) {
                return $this;
            }

            throw new \Exception('Nothing to export to ' . $worksheet);
        }

        if ('' === $worksheet) {
            $worksheet = 'Sheet';
        }

        // every key of every row, first met first
        $fields = [];
        foreach ($rows as $row) {
            foreach (array_keys($row) as $field) {
                $fields[$field] = $field;
            }
        }
        $this->addWorksheetRow((new Header())->setData(array_values($fields)), $worksheet);

        foreach ($rows as $row) {
            $cells = [];
            foreach ($fields as $field) {
                $cells[] = $row[$field] ?? null;
            }
            $this->addWorksheetRow((new Line())->setData($cells), $worksheet);
        }

        return $this;
    }

    /**
     * Writes the worksheets to the spreadsheet, in the order they were filled; csv keeps
     * the first one only. A name PhpSpreadsheet refuses is made valid (see sheetTitle()).
     */
    public function render(): static
    {
        $sheetI = 0;

        foreach ($this->worksheets as $name => $rows) {
            if (0 === $sheetI) {
                $worksheet = $this->spreadsheet->getSheet(0);
            } else {
                if (Writer::Csv === $this->writer) {
                    // csv holds a single sheet — ignore the others
                    break;
                }
                $worksheet = $this->spreadsheet->createSheet($sheetI);
            }

            $worksheet->setTitle($this->sheetTitle((string) $name));

            $rowI = 1;
            foreach ($rows as $row) {
                $row->setRowNumber($rowI);
                $row->toSpreadsheet($worksheet);
                $rowI++;
            }

            $sheetI++;
        }

        return $this;
    }

    /**
     * Writes the rendered spreadsheet to $path in the chosen format. CSV is `;`-separated,
     * `"`-quoted, holds the first worksheet, and its text cells that would run as a formula
     * start with an apostrophe.
     */
    public function save(string $path): void
    {
        $this->spreadsheet->setActiveSheetIndex(0);

        if (Writer::Csv === $this->writer) {
            $this->neutraliseCsvFormulas($this->spreadsheet->getSheet(0));

            $writer = (new Csv($this->spreadsheet))
              ->setDelimiter(';')
              ->setEnclosure('"')
              ->setSheetIndex(0);
        } else {
            $writer = IOFactory::createWriter($this->spreadsheet, match ($this->writer) {
                Writer::Xlsx => 'Xlsx',
                Writer::Ods => 'Ods',
                Writer::Pdf => 'Tcpdf',
            });
        }

        $writer->save($path);
    }

    /**
     * Sends the download headers, then the file, to the browser.
     */
    public function output(string $filename = 'export.xlsx'): static
    {
        header('Content-Type: ' . $this->getContentType());
        header('Content-Disposition: ' . $this->contentDisposition($filename));
        header('Cache-Control: max-age=0, must-revalidate');
        header('Pragma: public');

        $this->save('php://output');

        return $this;
    }

    /**
     * The MIME type of the chosen format.
     */
    public function getContentType(): string
    {
        return $this->writer->contentType();
    }

    /**
     * The PhpSpreadsheet document, for anything this class does not cover.
     */
    public function getSpreadsheet(): Spreadsheet
    {
        return $this->spreadsheet;
    }

    /** $writer when $on; when not, xlsx in its place, any other writer staying. */
    private function toggle(Writer $writer, bool $on): static
    {
        if ($on) {
            return $this->setWriter($writer);
        }

        return $writer === $this->writer ? $this->setWriter(Writer::Xlsx) : $this;
    }

    /**
     * A CSV cell has no type: Excel and LibreOffice run any text that starts
     * with = + - @ (or a tab / CR) as a formula. Every text cell, a computed
     * `="…"` included, that would land in the file so starts with an
     * apostrophe instead; numbers keep their sign.
     */
    protected function neutraliseCsvFormulas(Worksheet $worksheet): void
    {
        foreach ($worksheet->getCoordinates() as $coordinate) {
            $cell = $worksheet->getCell($coordinate);
            $type = $cell->getDataType();

            if (DataType::TYPE_STRING === $type) {
                $value = $cell->getValue();
            } elseif (DataType::TYPE_FORMULA === $type) {
                $value = $cell->getCalculatedValue();
            } else {
                continue;
            }

            // a plain number ("-12.5" from a PDO row) cannot run, and stays a number
            if (\is_string($value) && '' !== $value && false === \is_numeric($value)
              && \in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                $cell->setValueExplicit("'" . $value, DataType::TYPE_STRING);
            }
        }
    }

    /**
     * The Content-Disposition value for a download named $filename: an ASCII fallback
     * (`"`, `\` and non-ASCII characters replaced by `_`: a quote breaks the header) and
     * the exact name, UTF-8 encoded, in `filename*` (RFC 6266).
     */
    protected function contentDisposition(string $filename): string
    {
        $ascii = (string) preg_replace('/[^\x20-\x7E]|["\\\\]/u', '_', $filename);

        return 'attachment; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($filename);
    }

    /**
     * A worksheet name PhpSpreadsheet accepts: `* : / \ ? [ ]` replaced by `-`, cut to 31
     * characters.
     */
    protected function sheetTitle(string $name): string
    {
        $title = str_replace(['*', ':', '/', '\\', '?', '[', ']'], '-', $name);

        return mb_substr($title, 0, Worksheet::SHEET_TITLE_MAXIMUM_LENGTH, 'UTF-8');
    }

    /**
     * Appends a row to a worksheet ('Worksheet' when no name is given).
     */
    protected function addWorksheetRow(Row $row, ?string $worksheet = null): static
    {
        if (null === $worksheet || '' === $worksheet) {
            $worksheet = 'Worksheet';
        }

        $this->worksheets[$worksheet][] = $row;
        return $this;
    }
}
