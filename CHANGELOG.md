# Changelog

All notable changes to `jdz/exporter`. Versions follow [semantic versioning](https://semver.org/).

## 2.0.0 — 2026-12-27

PHP >= 8.5, tested on 8.5 and 8.6. The files are the same as with 1.3. The 1.3 line stays open for fixes on
PHP 8.2 to 8.4. How to move: [UPGRADE.md](UPGRADE.md).

### Added

- `Cell` and the `CellType` enum. An object `{value, type}` and a plain value still work.
- The `email` type: text, trimmed.
- The `Writer` enum; `setWriter()` takes one or its name.

### Changed

- An unknown cell type or writer name is refused with a `\ValueError`. 1.x wrote the cell as text, and an
  xlsx for a writer such as `xls` or `CSV`.
- `getWriter()` returns a `Writer`.
- For subclasses: a row's `$cells` hold `Cell` objects; `Exporter::$writer` is a `Writer`.
- `declare(strict_types=1)` in every file.

### Removed

- For subclasses: `Row::checkCellValue()` (see `Cell::from()`), `Exporter::$csv` and `Exporter::$ods`.

### Tests

- PHPUnit 13.

## 1.3.0 — 2026-12-20

PHP 8.2 to 8.6 compatibility; still `php >=8.2`. Read [UPGRADE.md](UPGRADE.md) for what 2.0.0 changes.

- **Changed output — `setRows()`**: the header holds every key of every row, in the order first met, and each value goes under its key (empty where a row lacks it). It held the first row's keys only and laid the other rows out by position, so rows with other keys, or the same keys in another order, came out misaligned.
- **Changed output — `bool` cells**: `1` and `"1"` (a database flag) render `X` like `true`; they rendered empty.
- **Changed output — `output()`**: `Content-Disposition` carries an ASCII fallback name (`"`, `\` and non-ASCII characters replaced by `_`) and the exact name in `filename*` (UTF-8). A `"` in the name broke the header.
- **Fixed**: rows that are not a list (an `array_filter()` result, rows keyed by id) are exported; they gave an "Undefined array key 0" warning, then a `TypeError`.
- **Fixed**: a worksheet name PhpSpreadsheet refuses (more than 31 characters, one of `* : / \ ? [ ]`) is made valid (`-`, cut to 31) instead of throwing in the middle of `render()`.
- **Fixed**: the caller's cell objects are copied, never changed (they gained a `type` and lost their spaces).
- **Fixed**: a form feed around a string cell is trimmed on every PHP version (PHP 8.6's `trim()` strips it, 8.2–8.5 did not); an int or a float in a string cell is turned into its text explicitly (ready for strict types).
- **Security floor**: `phpoffice/phpspreadsheet ^5.10` (was `^4.1 || ^5.0`). Every release up to 5.9.0 is affected by published advisories (among them XXE and denial of service in the readers, SSRF in drawings); Composer already refuses to install them.
- `composer.json` suggests `tecnickcom/tcpdf` for the pdf writer; the CSV writer is built as `Writer\Csv` (it relied on the factory's return type).
- Docblocks on every public and protected method; README: requirements, rows, the cell types.
- Development: tests fail on any PHP deprecation; run on PHP 8.2 to 8.6.

## 1.2.2 — 2026-12-18

- **Security**: in a CSV, a text cell that starts with `=`, `+`, `-`, `@`, a tab or a CR (and is not a plain number) is written with a leading `'`, so Excel or LibreOffice show it instead of running it as a formula.
- An `id` / `number` / `euro` cell whose value is not numeric (`''`, `12,50`) is written as text instead of aborting the export.

## 1.2.1 — 2026-10-10

- **Fixed**: `withCsv(false)` / `withOds(false)` switched that writer on; `false` now switches it off (back to xlsx when it was the writer).
- Tests use PHPUnit attributes.

## 1.2.0 — 2026-08-06

- `phpoffice/phpspreadsheet` ^4.1 or ^5.0.

## 1.1.0 — 2026-08-06

- `getContentType()`; `output()` sends the content type of the chosen writer and one `Cache-Control` header.
- Rows may have more than 26 columns (AA, AB…).
- A `"` inside a `formula` / `text` / `phone` cell is escaped.

## 1.0.0 — 2026-07-08

- First release.
