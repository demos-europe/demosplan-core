<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\Exception;

use Exception;

/**
 * Thrown if one or more descriptions of an imported tag list exceed the maximum length.
 * The import is aborted before anything was persisted.
 */
class TagImportDescriptionTooLongException extends Exception
{
    /**
     * @var list<array{row: int, tag: string, length: int}>
     */
    private readonly array $errors;

    /**
     * @param list<array{row: int, tag: string, length: int}> $errors
     */
    public function __construct(array $errors)
    {
        $this->errors = $errors;

        parent::__construct('Tag import aborted, description too long in '.count($errors).' row(s)');
    }

    /**
     * @return list<array{row: int, tag: string, length: int}>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    public function getErrorCount(): int
    {
        return count($this->errors);
    }
}
