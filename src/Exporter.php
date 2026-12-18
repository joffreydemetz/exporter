<?php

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

/**
 * Multi-worksheet spreadsheet exporter (xlsx / csv / ods / pdf).
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Exporter
{
  protected Spreadsheet $spreadsheet;

  protected array $worksheets = [];

  protected string $writer = 'xlsx';
  protected bool $csv = false;
  protected bool $ods = false;

  public function __construct(string $creator = 'JDZ')
  {
    $this->spreadsheet = new Spreadsheet();

    $this->spreadsheet->getProperties()
      ->setCreator($creator)
      ->setLastModifiedBy($creator)
      ->setSubject('Export')
      ->setTitle('Export');
  }

  public function setCreator(string $creator): static
  {
    $this->spreadsheet->getProperties()
      ->setCreator($creator)
      ->setLastModifiedBy($creator);

    return $this;
  }

  public function setTitle(string $title): static
  {
    $this->spreadsheet->getProperties()
      ->setTitle($title);

    return $this;
  }

  public function setSubject(string $subject): static
  {
    $this->spreadsheet->getProperties()
      ->setSubject($subject);

    return $this;
  }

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
    if (true === $csv) {
      return $this->setWriter('csv');
    }

    return 'csv' === $this->writer ? $this->setWriter('xlsx') : $this;
  }

  /**
   * false switches ods off: back to xlsx when ods was the writer, any other writer stays.
   */
  public function withOds(bool $ods = true): static
  {
    if (true === $ods) {
      return $this->setWriter('ods');
    }

    return 'ods' === $this->writer ? $this->setWriter('xlsx') : $this;
  }

  public function setWriter(string $writer): static
  {
    $this->writer = $writer;
    $this->ods = 'ods' === $writer;
    $this->csv = 'csv' === $writer;
    return $this;
  }

  public function getWriter(): string
  {
    return $this->writer;
  }

  /**
   * Fill a worksheet from associative rows — first row's keys become the header.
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

    $fields = array_keys($rows[0]);
    $this->addWorksheetRow((new Header())->setData($fields), $worksheet);

    foreach ($rows as $row) {
      $this->addWorksheetRow((new Line())->setData(array_values($row)), $worksheet);
    }

    return $this;
  }

  public function render(): static
  {
    $sheetI = 0;

    foreach ($this->worksheets as $name => $rows) {
      if (0 === $sheetI) {
        $worksheet = $this->spreadsheet->getSheet(0);
      } else {
        if (true === $this->csv) {
          // csv holds a single sheet — ignore the others
          break;
        }
        $worksheet = $this->spreadsheet->createSheet($sheetI);
      }

      $worksheet->setTitle($name);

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

  public function save(string $path): void
  {
    $this->spreadsheet->setActiveSheetIndex(0);

    if ('csv' === $this->writer) {
      $this->neutraliseCsvFormulas($this->spreadsheet->getSheet(0));

      $writer = IOFactory::createWriter($this->spreadsheet, 'Csv')
        ->setDelimiter(';')
        ->setEnclosure('"')
        ->setSheetIndex(0);
    } elseif ('ods' === $this->writer) {
      $writer = IOFactory::createWriter($this->spreadsheet, 'Ods');
    } elseif ('pdf' === $this->writer) {
      $writer = IOFactory::createWriter($this->spreadsheet, 'Tcpdf');
    } else {
      $writer = IOFactory::createWriter($this->spreadsheet, 'Xlsx');
    }

    $writer->save($path);
  }

  public function output(string $filename = 'export.xlsx'): static
  {
    header('Content-Type: ' . $this->getContentType());
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0, must-revalidate');
    header('Pragma: public');

    $this->save('php://output');

    return $this;
  }

  public function getContentType(): string
  {
    return match ($this->writer) {
      'csv' => 'text/csv',
      'ods' => 'application/vnd.oasis.opendocument.spreadsheet',
      'pdf' => 'application/pdf',
      default => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    };
  }

  public function getSpreadsheet(): Spreadsheet
  {
    return $this->spreadsheet;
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

  protected function addWorksheetRow(Row $row, ?string $worksheet = null): static
  {
    if (!$worksheet) {
      $worksheet = 'Worksheet';
    }

    if (!isset($this->worksheets[$worksheet])) {
      $this->worksheets[$worksheet] = [];
    }

    $this->worksheets[$worksheet][] = $row;
    return $this;
  }
}
