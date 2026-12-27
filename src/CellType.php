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
 * How Line writes a cell.
 */
enum CellType: string
{
    /** Text. */
    case String = 'string';

    /** Text: no link is made of it. */
    case Email = 'email';

    /** Centred text: format the date yourself. */
    case Date = 'date';

    /** X for true, 1 or "1", else empty. */
    case Bool = 'bool';

    /** A `="…"` formula, which shows the text exactly (leading zeros, +33…). */
    case Text = 'text';

    /** As Text. */
    case Phone = 'phone';

    /** As Text: the value is quoted, never run. */
    case Formula = 'formula';

    /** A number, right-aligned; text when the value is not numeric. */
    case Number = 'number';

    /** As Number. */
    case Id = 'id';

    /** A number in whole euros; text when the value is not numeric. */
    case Euro = 'euro';
}
