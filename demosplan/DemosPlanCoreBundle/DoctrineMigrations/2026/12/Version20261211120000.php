<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Application\Migrations;

use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Platforms\MySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Ramsey\Uuid\Uuid;

class Version20261211120000 extends AbstractMigration
{
    private const ROLE_CODE = 'RMOPEB';

    public function getDescription(): string
    {
        return 'refs DPLAN-18693: add role Fachplanung-Eingangsbearbeitung';
    }

    /**
     * @throws Exception
     */
    public function up(Schema $schema): void
    {
        $this->abortIfNotMysql();

        $exists = $this->connection->fetchOne('SELECT 1 FROM _role WHERE _r_code = :code', ['code' => self::ROLE_CODE]);
        if (false !== $exists) {
            return;
        }

        $this->addSql(
            'INSERT INTO _role (_r_id, _r_code, _r_group_code, _r_group_name) VALUES (:id, :code, :groupCode, :groupName)',
            [
                'id'        => Uuid::uuid4()->toString(),
                'code'      => self::ROLE_CODE,
                'groupCode' => 'GLAUTH',
                'groupName' => 'Kommune',
            ]
        );
    }

    /**
     * @throws Exception
     */
    public function down(Schema $schema): void
    {
        $this->abortIfNotMysql();

        $this->addSql(
            'DELETE FROM relation_role_user_customer WHERE role IN (SELECT _r_id FROM _role WHERE _r_code = :code)',
            ['code' => self::ROLE_CODE]
        );
        $this->addSql('DELETE FROM _role WHERE _r_code = :code', ['code' => self::ROLE_CODE]);
    }

    /**
     * @throws Exception
     */
    private function abortIfNotMysql(): void
    {
        $this->abortIf(
            !$this->connection->getDatabasePlatform() instanceof MySQLPlatform,
            "Migration can only be executed safely on 'mysql'."
        );
    }
}
