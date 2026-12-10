<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\Logic\Statement;

use DemosEurope\DemosplanAddon\Contracts\PermissionsInterface;
use demosplan\DemosPlanCoreBundle\Entity\User\User;
use demosplan\DemosPlanCoreBundle\Exception\TagImportValidationException;
use demosplan\DemosPlanCoreBundle\Logger\PiiAwareLogger;
use demosplan\DemosPlanCoreBundle\Logic\Procedure\ProcedureService;
use demosplan\DemosPlanCoreBundle\Repository\UserRepository;

/**
 * Resolves the optional default assignee (email address) of imported tag rows.
 *
 * The rows are the plain arrays used by the tag import. This class reads the optional keys
 * 'assignee' (email address) and 'rowNumber' (spreadsheet row, header row = 1).
 */
class TagImportAssigneeResolver
{
    public const REASON_INVALID = 'invalid';
    public const REASON_NOT_AUTHORIZED = 'not_authorized';

    /**
     * The spreadsheet row of the first data row, as the header is row 1.
     */
    private const FIRST_DATA_ROW_NUMBER = 2;

    public function __construct(
        private readonly PermissionsInterface $permissions,
        private readonly PiiAwareLogger $piiLogger,
        private readonly ProcedureService $procedureService,
        private readonly UserRepository $userRepository,
    ) {
    }

    /**
     * Validates the assignees of all given rows before anything is persisted.
     * Empty values are valid and result in no assignee.
     *
     * The permission 'feature_tag_default_assignee' decides whether the feature exists at all. It is only
     * enabled in some projects. Without it the default assignee is hidden everywhere: the tag API does not
     * expose the relationship, and neither the edit form nor the segmentation suggestion show it.
     * Therefore the assignee column is ignored completely without the permission (no validation, no
     * assignment, no error). Setting it anyway would store an assignee that is invisible and not editable
     * in the UI, and nothing would read it.
     * In practice this only matters if someone fills the column in a project without the feature. The
     * example file has an empty assignee column, so unmodified uploads are not affected.
     *
     * @param array<int|string, array<string, mixed>> $tagRows
     *
     * @return array<int|string, User> authorized users, with the same keys as the given rows
     *
     * @throws TagImportValidationException if at least one row contains an invalid assignee
     */
    public function resolveAssignees(array $tagRows, string $procedureId): array
    {
        if (!$this->permissions->hasPermission('feature_tag_default_assignee')) {
            return [];
        }

        // The column is optional, so only load the authorized users if at least one row has an assignee
        if (!$this->hasAnyAssignee($tagRows)) {
            return [];
        }

        $authorizedUsersByEmail = $this->getAuthorizedUsersByEmail($procedureId);
        $assignees = [];
        $invalidRowNumbers = [];

        foreach ($tagRows as $key => $tagRow) {
            $email = $this->getAssigneeEmail($tagRow);
            if ('' === $email) {
                continue;
            }

            $authorizedUser = $authorizedUsersByEmail[mb_strtolower($email)] ?? null;
            if ($authorizedUser instanceof User) {
                $assignees[$key] = $authorizedUser;
                continue;
            }

            $rowNumber = $this->getRowNumber($tagRow, $key);
            $this->logInvalidAssignee($email, $rowNumber, $procedureId);
            $invalidRowNumbers[] = $rowNumber;
        }

        if ([] !== $invalidRowNumbers) {
            throw new TagImportValidationException($invalidRowNumbers);
        }

        return $assignees;
    }

    /**
     * @param array<int|string, array<string, mixed>> $tagRows
     */
    private function hasAnyAssignee(array $tagRows): bool
    {
        foreach ($tagRows as $tagRow) {
            if ('' !== $this->getAssigneeEmail($tagRow)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $tagRow
     */
    private function getAssigneeEmail(array $tagRow): string
    {
        return trim((string) ($tagRow['assignee'] ?? ''));
    }

    /**
     * @return array<string, User> with the lower case email address as key
     */
    private function getAuthorizedUsersByEmail(string $procedureId): array
    {
        $usersByEmail = [];
        foreach ($this->procedureService->getAuthorizedUsers($procedureId) as $user) {
            $usersByEmail[mb_strtolower(trim($user->getEmail()))] = $user;
        }

        return $usersByEmail;
    }

    private function logInvalidAssignee(string $email, int $rowNumber, string $procedureId): void
    {
        $reason = [] === $this->userRepository->findNonDeletedUsersByEmailCaseInsensitive($email)
            ? self::REASON_INVALID
            : self::REASON_NOT_AUTHORIZED;

        $this->piiLogger->error('Tag import: invalid assignee', [
            'pii'         => ['email' => $email],
            'procedureId' => $procedureId,
            'reason'      => $reason,
            'rowNumber'   => $rowNumber,
        ]);
    }

    /**
     * @param array<string, mixed> $tagRow
     */
    private function getRowNumber(array $tagRow, int|string $key): int
    {
        if (isset($tagRow['rowNumber'])) {
            return (int) $tagRow['rowNumber'];
        }

        // Fallback: position in the list, shifted by the header row
        return (int) $key + self::FIRST_DATA_ROW_NUMBER;
    }
}
