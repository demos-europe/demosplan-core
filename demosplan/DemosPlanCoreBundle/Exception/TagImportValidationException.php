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
 * Thrown if rows of an imported tag list contain invalid data.
 * The import is aborted before anything was persisted.
 */
class TagImportValidationException extends Exception
{
    /**
     * @var list<int>
     */
    private readonly array $rowNumbers;

    /**
     * @param array<int, int> $rowNumbers spreadsheet row numbers (header row = 1) of the invalid rows
     */
    public function __construct(array $rowNumbers)
    {
        $uniqueRowNumbers = array_values(array_unique($rowNumbers));
        sort($uniqueRowNumbers);
        $this->rowNumbers = $uniqueRowNumbers;

        parent::__construct('Tag import validation failed in row(s): '.implode(', ', $this->rowNumbers));
    }

    /**
     * @return list<int>
     */
    public function getRowNumbers(): array
    {
        return $this->rowNumbers;
    }
}
