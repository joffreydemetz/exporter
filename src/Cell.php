<?php

declare(strict_types=1);

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\Exporter;

/**
 * A value and how to write it.
 */
final readonly class Cell
{
    /**
     * Trimmed around a text: trim()'s default list plus the form feed, which PHP 8.6
     * strips by default and 8.5 does not — the same text on every version.
     */
    private const string WHITESPACE = " \n\r\t\v\0\f";

    public mixed $value;

    /**
     * @param mixed $value a String or Email cell takes a number as its text, and trims it
     */
    public function __construct(mixed $value, public CellType $type = CellType::String)
    {
        $isText = CellType::String === $type || CellType::Email === $type;

        $this->value = $isText && (is_string($value) || is_int($value) || is_float($value))
            ? trim((string) $value, self::WHITESPACE)
            : $value;
    }

    /**
     * A cell from what a row holds: a Cell as it is, an object `{value, type}` (its type a
     * CellType or its name, `string` when missing), or a plain value.
     *
     * @throws \ValueError when the type is not one of CellType's
     */
    public static function from(mixed $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        if (!$value instanceof \stdClass) {
            return new self($value);
        }

        $type = $value->type ?? CellType::String;

        if (!$type instanceof CellType) {
            $type = CellType::tryFrom(is_string($type) ? $type : '')
                ?? throw new \ValueError('Unknown cell type ' . json_encode($type) . ', expected one of ' . implode(', ', array_column(CellType::cases(), 'value')));
        }

        return new self($value->value ?? null, $type);
    }
}
