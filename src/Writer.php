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
 * The format of the exported file.
 */
enum Writer: string
{
    case Xlsx = 'xlsx';
    case Csv = 'csv';
    case Ods = 'ods';

    /** Needs tecnickcom/tcpdf. */
    case Pdf = 'pdf';

    /** The MIME type of the format. */
    public function contentType(): string
    {
        return match ($this) {
            self::Csv => 'text/csv',
            self::Ods => 'application/vnd.oasis.opendocument.spreadsheet',
            self::Pdf => 'application/pdf',
            self::Xlsx => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        };
    }
}
