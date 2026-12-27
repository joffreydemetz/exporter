# Upgrade Guide

## From 1.x to 2.0.0

2.0.0 requires **PHP 8.5** and runs on 8.6. The files it writes are the same as with 1.3. On PHP 8.2 to 8.4,
stay on the 1.3 line (`^1.3`): it still gets fixes.

Rows of plain values and of `{value, type}` objects, `withCsv()`, `withOds()` and `setWriter('csv')` work as
before.

### Unknown names are refused

- **Cell types.** `string`, `email`, `date`, `bool`, `text`, `phone`, `formula`, `number`, `id` and `euro`
  exist; anything else is a `\ValueError` when the rows are set. 1.x wrote it as text. Check the types you
  pass: `email` was not one in 1.x, it is now (as `string`, so its spaces are trimmed).
- **Writers.** `xlsx`, `csv`, `ods` and `pdf` exist; `setWriter('xls')` or `setWriter('CSV')` is a
  `\ValueError`. 1.x gave an xlsx.

### Changed

- `getWriter()` returns a `Writer`: compare with `Writer::Csv`, or read `->value` for the name.

### If you extend the classes

| 1.x | 2.0.0 |
|---|---|
| `Row::$cells`: `stdClass` objects, their `type` a string | `Cell` objects, read only, their `type` a `CellType` |
| `Row::checkCellValue()` | gone: `Cell::from()` reads a value |
| `Exporter::$writer`: a string | a `Writer` |
| `Exporter::$csv`, `Exporter::$ods` | gone: compare `$this->writer` |

`new Exporter($creator)` did not change.

### Also in 2.0.0

- `declare(strict_types=1)` in every file. It applies to the package's own code: how your code calls it
  does not change.
- PHPUnit 13 for the package's own tests.
