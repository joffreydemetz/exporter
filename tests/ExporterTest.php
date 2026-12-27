<?php

declare(strict_types=1);

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\Exporter\Tests;

use JDZ\Exporter\Cell;
use JDZ\Exporter\CellType;
use JDZ\Exporter\Exporter;
use JDZ\Exporter\Header;
use JDZ\Exporter\Line;
use JDZ\Exporter\Writer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\TestCase;

#[CoversClass(Cell::class)]
#[CoversClass(CellType::class)]
#[CoversClass(Writer::class)]
#[CoversClass(Exporter::class)]
#[CoversClass(\JDZ\Exporter\Row::class)]
#[CoversClass(Header::class)]
#[CoversClass(Line::class)]
class ExporterTest extends TestCase
{
    /** @var string[] */
    private array $tmpFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->tmpFiles as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
        $this->tmpFiles = [];
    }

    private function tmpPath(string $extension): string
    {
        $path = sys_get_temp_dir() . '/jdz-exporter-' . uniqid('', true) . '.' . $extension;
        $this->tmpFiles[] = $path;

        return $path;
    }

    private function rows(): array
    {
        return [
            ['id' => 1, 'title' => 'One', 'price' => 10],
            ['id' => 2, 'title' => 'Two', 'price' => 20],
        ];
    }

    public function testSetRowsBuildsHeaderAndLines(): void
    {
        $exporter = (new Exporter())->setRows($this->rows(), 'Items')->render();

        $sheet = $exporter->getSpreadsheet()->getSheet(0);

        $this->assertEquals('Items', $sheet->getTitle());
        // header from first row's keys
        $this->assertEquals('id', $sheet->getCell('A1')->getValue());
        $this->assertEquals('title', $sheet->getCell('B1')->getValue());
        $this->assertTrue($sheet->getStyle('A1')->getFont()->getBold());
        // data rows
        $this->assertEquals('One', $sheet->getCell('B2')->getValue());
        $this->assertEquals('Two', $sheet->getCell('B3')->getValue());
    }

    public function testSetRowsEmptyThrowsUnlessAllowed(): void
    {
        $exporter = new Exporter();

        $this->assertSame($exporter, $exporter->setRows([], 'Empty', true));

        $this->expectExceptionMessage('Nothing to export to Empty');
        $exporter->setRows([], 'Empty');
    }

    public static function writerToggles(): array
    {
        return [
            'default' => [fn(Exporter $e) => $e, Writer::Xlsx],
            'withCsv()' => [fn(Exporter $e) => $e->withCsv(), Writer::Csv],
            'withOds()' => [fn(Exporter $e) => $e->withOds(), Writer::Ods],
            'setWriter() with a name' => [fn(Exporter $e) => $e->withCsv()->setWriter('xlsx'), Writer::Xlsx],
            'setWriter() with a Writer' => [fn(Exporter $e) => $e->setWriter(Writer::Pdf), Writer::Pdf],
            'withCsv(false) by default' => [fn(Exporter $e) => $e->withCsv(false), Writer::Xlsx],
            'withCsv(false) after withCsv()' => [fn(Exporter $e) => $e->withCsv()->withCsv(false), Writer::Xlsx],
            'withOds(false) keeps csv' => [fn(Exporter $e) => $e->withCsv()->withOds(false), Writer::Csv],
            'withCsv(false) keeps ods' => [fn(Exporter $e) => $e->withOds()->withCsv(false), Writer::Ods],
        ];
    }

    #[DataProvider('writerToggles')]
    public function testWriterToggles(\Closure $toggle, Writer $writer): void
    {
        $this->assertSame($writer, $toggle(new Exporter())->getWriter());
    }

    /** 1.x wrote an xlsx for a name it did not know ('xls', 'CSV'). */
    public function testAnUnknownWriterIsRefused(): void
    {
        $this->expectException(\ValueError::class);

        (new Exporter())->setWriter('xls');
    }

    public function testSaveWritesFilePerWriter(): void
    {
        foreach (['xlsx', 'csv', 'ods'] as $writer) {
            $path = $this->tmpPath($writer);

            (new Exporter())
                ->setWriter($writer)
                ->setRows($this->rows(), 'Items')
                ->render()
                ->save($path);

            $this->assertFileExists($path);
            $this->assertGreaterThan(0, filesize($path), $writer . ' output is empty');
        }
    }

    public function testCreatorIsConfigurable(): void
    {
        $exporter = new Exporter('Custom Creator');
        $this->assertEquals('Custom Creator', $exporter->getSpreadsheet()->getProperties()->getCreator());

        $exporter->setCreator('Other');
        $this->assertEquals('Other', $exporter->getSpreadsheet()->getProperties()->getCreator());
        $this->assertEquals('Other', $exporter->getSpreadsheet()->getProperties()->getLastModifiedBy());
    }

    public function testLineCellTyping(): void
    {
        $exporter = new Exporter();
        $sheet = $exporter->getSpreadsheet()->getSheet(0);

        $line = (new Line())->setData([
            (object) ['type' => 'id', 'value' => 12],
            (object) ['type' => 'bool', 'value' => true],
            (object) ['type' => 'phone', 'value' => '0660000000'],
            'plain string ',
        ]);
        $line->setRowNumber(1);
        $line->toSpreadsheet($sheet);

        $this->assertEquals(12, $sheet->getCell('A1')->getValue());
        $this->assertEquals('X', $sheet->getCell('B1')->getValue());
        // phone renders as formula-wrapped text to preserve leading zeros
        $this->assertEquals('="0660000000"', $sheet->getCell('C1')->getValue());
        // plain string values are trimmed
        $this->assertEquals('plain string', $sheet->getCell('D1')->getValue());
    }

    public function testQuotesAreEscapedInFormulaCells(): void
    {
        $exporter = new Exporter();
        $sheet = $exporter->getSpreadsheet()->getSheet(0);

        $line = (new Line())->setData([
            (object) ['type' => 'text', 'value' => 'Ecole dite "Nationale"'],
        ]);
        $line->setRowNumber(1);
        $line->toSpreadsheet($sheet);

        $this->assertEquals('="Ecole dite ""Nationale"""', $sheet->getCell('A1')->getValue());
    }

    public function testMoreThan26Columns(): void
    {
        $exporter = new Exporter();
        $sheet = $exporter->getSpreadsheet()->getSheet(0);

        $header = (new Header())->setData(array_map(
            static fn(int $i): string => 'col' . $i,
            range(1, 30),
        ));
        $header->setRowNumber(1);
        $header->toSpreadsheet($sheet);

        $this->assertEquals('col26', $sheet->getCell('Z1')->getValue());
        $this->assertEquals('col27', $sheet->getCell('AA1')->getValue());
        $this->assertEquals('col30', $sheet->getCell('AD1')->getValue());
    }

    public function testContentTypeFollowsWriter(): void
    {
        $this->assertEquals('text/csv', (new Exporter())->withCsv()->getContentType());
        $this->assertEquals('application/vnd.oasis.opendocument.spreadsheet', (new Exporter())->withOds()->getContentType());
        $this->assertEquals('application/pdf', (new Exporter())->setWriter('pdf')->getContentType());
        $this->assertEquals(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (new Exporter())->getContentType(),
        );
    }

    public function testEverySheetIsRenderedInOrder(): void
    {
        $book = (new Exporter())
            ->setRows([['a' => 'first']], 'First')
            ->setRows([['b' => 'x'], ['b' => 'y']], 'Second')
            ->render()
            ->getSpreadsheet();

        $this->assertSame(['First', 'Second'], $book->getSheetNames());
        $this->assertSame([['a'], ['first']], $book->getSheet(0)->toArray());
        $this->assertSame([['b'], ['x'], ['y']], $book->getSheet(1)->toArray());
    }

    public function testCsvHoldsTheFirstSheetOnlySemicolonSeparatedAndQuoted(): void
    {
        $path = $this->tmpPath('csv');

        (new Exporter())
            ->setRows([['id' => 1, 'title' => 'One "quoted"'], ['id' => 2, 'title' => 'Two;semi']], 'Items')
            ->setRows([['x' => 'other']], 'Other')
            ->withCsv()
            ->render()
            ->save($path);

        $this->assertSame(
            implode(PHP_EOL, ['"id";"title"', '"1";"One ""quoted"""', '"2";"Two;semi"']) . PHP_EOL,
            file_get_contents($path),
        );
    }

    /**
     * A CSV cell has no type: Excel and LibreOffice run any text that starts
     * with = + - @ as a formula. Text cells that would start so get a leading
     * apostrophe in the CSV; numbers keep their sign.
     */
    public function testCsvNeutralisesFormulaPrefixes(): void
    {
        $path = $this->tmpPath('csv');

        (new Exporter())
            ->setRows([
                ['v' => '=HYPERLINK("http://x","clic")'],
                ['v' => '+33 1 23 45 67 89'],
                ['v' => '-2+3'],
                ['v' => '@SUM(A1)'],
                ['v' => (object) ['type' => 'text', 'value' => '=cmd|calc']],
                ['v' => (object) ['type' => 'number', 'value' => -5]],
                ['v' => 'sans risque'],
                ['v' => '-12.5'],
            ], 'Items')
            ->withCsv()
            ->render()
            ->save($path);

        $this->assertSame(
            implode(PHP_EOL, [
                '"v"',
                '"\'=HYPERLINK(""http://x"",""clic"")"',
                '"\'+33 1 23 45 67 89"',
                '"\'-2+3"',
                '"\'@SUM(A1)"',
                '"\'=cmd|calc"',
                '"-5"',
                '"sans risque"',
                '"-12.5"',
            ]) . PHP_EOL,
            file_get_contents($path),
        );
    }

    public function testXlsxKeepsTheTextAsWritten(): void
    {
        $path = $this->tmpPath('xlsx');

        (new Exporter())
            ->setRows([['v' => '=HYPERLINK("http://x")']], 'Items')
            ->render()
            ->save($path);

        $cell = IOFactory::load($path)->getSheet(0)->getCell('A2');

        $this->assertSame('=HYPERLINK("http://x")', $cell->getValue());
        $this->assertSame(DataType::TYPE_STRING, $cell->getDataType());
    }

    public static function nonNumericValues(): array
    {
        return [
            'id, empty' => ['id', ''],
            'number, French decimal' => ['number', '12,50'],
            'euro, text' => ['euro', 'n/a'],
        ];
    }

    /**
     * Regression: a numeric cell holding '' or a non-numeric text made
     * PhpSpreadsheet throw, and the whole export with it.
     */
    #[DataProvider('nonNumericValues')]
    public function testANonNumericValueInANumericCellIsWrittenAsText(string $type, string $value): void
    {
        $sheet = (new Exporter())->getSpreadsheet()->getSheet(0);

        $line = (new Line())->setData([(object) ['type' => $type, 'value' => $value]]);
        $line->setRowNumber(1);
        $line->toSpreadsheet($sheet);

        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('A1')->getDataType());
        $this->assertSame($value, $sheet->getCell('A1')->getValue());
    }

    public function testANumericStringStaysNumeric(): void
    {
        $sheet = (new Exporter())->getSpreadsheet()->getSheet(0);

        $line = (new Line())->setData([(object) ['type' => 'number', 'value' => '12.5']]);
        $line->setRowNumber(1);
        $line->toSpreadsheet($sheet);

        $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('A1')->getDataType());
    }

    public static function cellStyles(): array
    {
        return [
            'id: right, numeric' => ['id', 12, Alignment::HORIZONTAL_RIGHT, DataType::TYPE_NUMERIC, NumberFormat::FORMAT_GENERAL],
            'number: right, numeric' => ['number', 3.5, Alignment::HORIZONTAL_RIGHT, DataType::TYPE_NUMERIC, NumberFormat::FORMAT_GENERAL],
            'euro: numeric, whole euros' => ['euro', 12, Alignment::HORIZONTAL_LEFT, DataType::TYPE_NUMERIC, NumberFormat::FORMAT_CURRENCY_EUR_INTEGER],
            'date: centred text' => ['date', '2024-03-05', Alignment::HORIZONTAL_CENTER, DataType::TYPE_STRING, NumberFormat::FORMAT_GENERAL],
            'bool: centred' => ['bool', false, Alignment::HORIZONTAL_CENTER, DataType::TYPE_STRING, NumberFormat::FORMAT_GENERAL],
            'string: left text' => ['string', 'abc', Alignment::HORIZONTAL_LEFT, DataType::TYPE_STRING, NumberFormat::FORMAT_GENERAL],
        ];
    }

    #[DataProvider('cellStyles')]
    public function testCellAlignmentTypeAndFormat(string $type, mixed $value, string $horizontal, string $dataType, string $format): void
    {
        $sheet = (new Exporter())->getSpreadsheet()->getSheet(0);

        $line = (new Line())->setData([(object) ['type' => $type, 'value' => $value]]);
        $line->setRowNumber(1);
        $line->toSpreadsheet($sheet);

        $this->assertSame($horizontal, $sheet->getStyle('A1')->getAlignment()->getHorizontal());
        $this->assertSame($dataType, $sheet->getCell('A1')->getDataType());
        $this->assertSame($format, $sheet->getStyle('A1')->getNumberFormat()->getFormatCode());
    }

    /**
     * One cell rendered on a fresh sheet, as A1.
     */
    private static function cell(mixed $cell): \PhpOffice\PhpSpreadsheet\Cell\Cell
    {
        $sheet = (new Exporter())->getSpreadsheet()->getSheet(0);

        $line = (new Line())->setData([$cell]);
        $line->setRowNumber(1);
        $line->toSpreadsheet($sheet);

        return $sheet->getCell('A1');
    }

    /**
     * PHP 8.6's trim() strips a form feed, 8.2-8.5 did not: stripped on every version.
     */
    public function testAFormFeedAroundAStringCellIsTrimmed(): void
    {
        $this->assertSame('text', self::cell("\f text \f")->getValue());
    }

    /**
     * An int or a float in a default (string) cell is written as its text.
     */
    public function testANumberInAStringCellIsWrittenAsText(): void
    {
        $cell = self::cell(42);

        $this->assertSame('42', $cell->getValue());
        $this->assertSame(DataType::TYPE_STRING, $cell->getDataType());
    }

    /**
     * Rows keyed otherwise than 0, 1, 2… (an array_filter() result, rows keyed by id)
     * are exported; they gave an "Undefined array key 0" warning, then a TypeError.
     */
    public function testRowsThatAreNotAListAreExported(): void
    {
        $rows = [5 => ['id' => 5, 'title' => 'Five'], 9 => ['id' => 9, 'title' => 'Nine']];

        $sheet = (new Exporter())->setRows($rows, 'Items')->render()->getSpreadsheet()->getSheet(0);

        $this->assertSame(
            [['id', 'title'], ['5', 'Five'], ['9', 'Nine']],
            $sheet->rangeToArray('A1:B3', null, false, false),
        );
    }

    /**
     * The header holds every key of every row, in the order first met, and each value
     * goes under its key (rows with other keys, or the same keys in another order, were
     * laid out by position under the first row's keys).
     */
    public function testRowsWithOtherKeysAreAlignedByKey(): void
    {
        $rows = [
            ['title' => 'One', '2025' => 10],
            ['2024' => 3, 'title' => 'Two', '2025' => 20],
        ];

        $sheet = (new Exporter())->setRows($rows, 'Items')->render()->getSpreadsheet()->getSheet(0);

        $this->assertSame(
            [['title', '2025', '2024'], ['One', '10', ''], ['Two', '20', '3']],
            $sheet->rangeToArray('A1:C3', null, false, false),
        );
    }

    public static function boolValues(): array
    {
        return [
            'true' => [true, 'X'],
            'the int 1' => [1, 'X'],
            'the string "1"' => ['1', 'X'],
            'false' => [false, ''],
            'the int 0' => [0, ''],
            'the string "0"' => ['0', ''],
            'null' => [null, ''],
            'another string' => ['yes', ''],
        ];
    }

    /**
     * A cell may be a Cell, or an object `{value, type}` whose type is a name or a CellType:
     * the same result.
     */
    #[DataProvider('cellForms')]
    public function testEveryFormOfACellGivesTheSame(mixed $form): void
    {
        $cell = self::cell($form);

        $this->assertSame(['="0660"', DataType::TYPE_FORMULA], [$cell->getValue(), $cell->getDataType()]);
    }

    public static function cellForms(): array
    {
        return [
            'a Cell' => [new Cell('0660', CellType::Phone)],
            'an object, the type by name' => [(object) ['type' => 'phone', 'value' => '0660']],
            'an object, the type as a CellType' => [(object) ['type' => CellType::Phone, 'value' => '0660']],
        ];
    }

    /** 1.x wrote it as text, unnoticed. */
    public function testAnUnknownCellTypeIsRefused(): void
    {
        $this->expectException(\ValueError::class);
        $this->expectExceptionMessage('Unknown cell type "nombre", expected one of string, email, date');

        (new Line())->addCell((object) ['type' => 'nombre', 'value' => 1]);
    }

    public function testAnEmailIsTrimmedText(): void
    {
        $cell = self::cell(new Cell(' jane@example.com ', CellType::Email));

        $this->assertSame(['jane@example.com', DataType::TYPE_STRING], [$cell->getValue(), $cell->getDataType()]);
    }

    /** An object that has a text (a Carbon date) is written as that text. */
    public function testAStringableValueInATextCell(): void
    {
        $value = new class implements \Stringable {
            public function __toString(): string
            {
                return '2026-12-27';
            }
        };

        $this->assertSame('="2026-12-27"', self::cell(new Cell($value, CellType::Text))->getValue());
        $this->assertSame('2026-12-27', self::cell(new Cell($value, CellType::Date))->getValue());
        $this->assertSame('2026-12-27', self::cell($value)->getValue());
    }

    /**
     * A database flag (1 / "1") renders X like true; it rendered empty.
     */
    #[DataProvider('boolValues')]
    public function testABoolCellRendersXForTrueAndOne(mixed $value, string $text): void
    {
        $this->assertSame($text, self::cell((object) ['type' => 'bool', 'value' => $value])->getValue());
    }

    /**
     * The caller's cell object is left as given (it gained a `type` and lost its spaces).
     */
    public function testTheCallerCellObjectIsNotChanged(): void
    {
        $cell = (object) ['value' => '  padded  '];

        (new Line())->setData([$cell]);

        $this->assertEquals((object) ['value' => '  padded  '], $cell);
    }

    public static function sheetNames(): array
    {
        return [
            'invalid characters' => ['Offres / Inscriptions: [2026]?*\\', 'Offres - Inscriptions- -2026---'],
            'longer than 31 characters' => ['Inscriptions des stagiaires en 2026', 'Inscriptions des stagiaires en '],
            'accents count as one character' => ['Références éditées à la main ééé', 'Références éditées à la main éé'],
            'a valid name' => ['Effectuées', 'Effectuées'],
        ];
    }

    /**
     * A worksheet name PhpSpreadsheet refuses (more than 31 characters, one of * : / \ ? [ ])
     * is made valid instead of aborting render().
     */
    #[DataProvider('sheetNames')]
    public function testWorksheetNamesAreMadeValid(string $name, string $title): void
    {
        $sheet = (new Exporter())->setRows($this->rows(), $name)->render()->getSpreadsheet()->getSheet(0);

        $this->assertSame($title, $sheet->getTitle());
    }

    public static function filenames(): array
    {
        return [
            'plain' => ['export.xlsx', 'attachment; filename="export.xlsx"; filename*=UTF-8\'\'export.xlsx'],
            'a quote and a backslash' => ['a"b\\c.csv', 'attachment; filename="a_b_c.csv"; filename*=UTF-8\'\'a%22b%5Cc.csv'],
            'accents' => ['résumé été.csv', 'attachment; filename="r_sum_ _t_.csv"; filename*=UTF-8\'\'r%C3%A9sum%C3%A9%20%C3%A9t%C3%A9.csv'],
        ];
    }

    /**
     * The download name: an ASCII fallback with `"` and `\` replaced (a quote broke the
     * header), and the exact UTF-8 name in `filename*`.
     */
    #[DataProvider('filenames')]
    public function testTheContentDispositionCarriesTheFilenameSafely(string $filename, string $header): void
    {
        $exporter = new class extends Exporter {
            public function disposition(string $filename): string
            {
                return $this->contentDisposition($filename);
            }
        };

        $this->assertSame($header, $exporter->disposition($filename));
    }
}
