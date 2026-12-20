# JDZ Exporter

Spreadsheet export (xlsx / csv / ods / pdf) built on [PhpSpreadsheet](https://github.com/PHPOffice/PhpSpreadsheet).

Feed associative rows, get a rendered multi-worksheet file — the rows' keys become a bold header row, cell rendering is driven by an optional per-cell `type` (see [Cell types](#cell-types)).

## Requirements

- PHP 8.2 or higher (tested on PHP 8.2 to 8.6)
- `phpoffice/phpspreadsheet` ^5.10 (every release before 5.10.0 has security advisories)
- Optional: `tecnickcom/tcpdf`, only for the `pdf` writer

```php
use JDZ\Exporter\Exporter;

(new Exporter('My App'))
    ->setTitle('Users')
    ->setRows($rows, 'Users')
    ->render()
    ->save('/tmp/users.xlsx');
```

Writers: `xlsx` (default), `csv` (single sheet, `;` delimited), `ods`, `pdf` (needs `tecnickcom/tcpdf`, which this package does not install). `output($filename)` sends the download headers then the file; the name is sent both as an ASCII fallback and exactly (UTF-8, `filename*`).

## Rows

`setRows($rows, $worksheet)` takes an array of associative rows, keyed any way (a list or not). The header holds every key met in any row, in the order first met; each value goes under its key, and a row that lacks a key leaves that cell empty. A worksheet name is made valid for the spreadsheet: `* : / \ ? [ ]` become `-` and it is cut to 31 characters.

## Cell types

A value is either a plain value (a `string` cell) or an object `{value, type}`. Your objects are copied, never changed.

| `type` | Written as |
|---|---|
| `string` (default) | text, trimmed (spaces, tabs, line breaks, form feed); an int or a float becomes its text |
| `bool` | `X` for `true`, `1` or `"1"`, else empty; centred |
| `formula`, `text`, `phone` | a `="…"` formula, so the text shows exactly (leading zeros, `+33…`) |
| `id`, `number` | a number, right-aligned; text when the value is not numeric |
| `euro` | a number in whole euros; text when the value is not numeric |
| `date` | text, centred (format the date yourself) |

In a CSV, a text cell that starts with `=`, `+`, `-`, `@`, a tab or a CR (and is not a plain number) is written with a leading `'`, so that Excel or LibreOffice show it instead of running it as a formula (since 1.2.2). An `id` / `number` / `euro` cell whose value is not numeric (`''`, `12,50`) is written as text instead of aborting the export.

## Install

```
composer require jdz/exporter
```

## Tests

```
composer test
```

Tests fail on any PHP deprecation.

## Changelog

See [CHANGELOG.md](CHANGELOG.md); [UPGRADE.md](UPGRADE.md) lists what 2.0.0 changes.
