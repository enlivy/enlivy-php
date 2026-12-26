<?php

declare(strict_types=1);

namespace Enlivy\Enums\Tax;

use Enlivy\Enums\Concern\EnumValues;

enum ReturnNotReconciledReasons: string
{
    use EnumValues;

    case NO_FILE = 'no_file';
    case FILE_NOT_READ = 'file_not_read';
    case ANOTHER_LENGTH = 'another_length';
    case COUNTERPART_MISSING = 'counterpart_missing';
    case NOT_COMPUTED = 'not_computed';
    case TOO_MANY_DOCUMENTS = 'too_many_documents';
    case BOOKS_NOT_READABLE = 'books_not_readable';
}
