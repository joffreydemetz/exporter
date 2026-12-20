# Upgrade Guide

## From 1.x to 2.0.0

2.0.0 requires **PHP 8.5**. Until you move, stay on `^1.3`: 1.3.0 runs on PHP 8.2 to 8.6 without a
deprecation and keeps receiving fixes on the `1.3` branch.

### Requirements

- `"php": ">=8.5"`; the test suite moves to PHPUnit 13.

### Strict types

Every file declares `strict_types=1`. Your own calls are not affected (strict mode follows the file
that makes the call), and an int or a float in a string cell keeps being written as its text.

### Planned, settled with the release

- **Cells**: a `Cell` value object and a cell-type enum instead of `stdClass` `{value, type}` and
  type strings (plain values keep working). `Row`, `Line` and `Header` subclasses that read
  `$cells` change with it.
- **Writer**: an enum instead of the `$writer` string and the `$csv` / `$ods` flags; an unknown
  writer (`'xls'`) is refused instead of silently giving xlsx.
- **Constructor**: the `$creator` argument may move to `setCreator()` only (subclasses already
  override the constructor without it).
