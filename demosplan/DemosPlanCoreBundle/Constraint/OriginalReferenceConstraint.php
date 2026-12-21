<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\Constraint;

use Attribute;
use demosplan\DemosPlanCoreBundle\Validator\OriginalReferenceConstraintValidator;
use Symfony\Component\Validator\Constraint;

#[Attribute]
class OriginalReferenceConstraint extends Constraint
{
    public $message = 'Original statement of statement must not be itself: {statementId}';

    public function validatedBy(): string
    {
        return OriginalReferenceConstraintValidator::class;
    }

    public function getTargets(): array|string
    {
        return self::CLASS_CONSTRAINT;
    }
}
