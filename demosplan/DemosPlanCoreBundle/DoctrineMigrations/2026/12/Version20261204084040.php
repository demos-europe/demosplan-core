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

class Version20261204084040 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'drop master toeb tables, procedure plis id and user twin user id';
    }

    /**
     * @throws Exception
     */
    public function up(Schema $schema): void
    {
        $this->abortIfNotMysql();

        $this->addSql('DROP TABLE _master_toeb_versions');
        $this->addSql('DROP TABLE _master_toeb');
        $this->addSql('ALTER TABLE _procedure DROP _p_plis_id');
        $this->addSql('ALTER TABLE _user DROP FOREIGN KEY FK_D0B6A65284D7A399');
        $this->addSql('DROP INDEX UNIQ_D0B6A65284D7A399 ON _user');
        $this->addSql('ALTER TABLE _user DROP twin_user_id');
    }

    /**
     * @throws Exception
     */
    public function down(Schema $schema): void
    {
        $this->abortIfNotMysql();

        $this->addSql('CREATE TABLE _master_toeb (_mt_id CHAR(36) CHARACTER SET utf8mb3 NOT NULL COLLATE `utf8mb3_unicode_ci`, _o_id CHAR(36) CHARACTER SET utf8mb3 DEFAULT NULL COLLATE `utf8mb3_unicode_ci`, _d_id CHAR(36) CHARACTER SET utf8mb3 DEFAULT NULL COLLATE `utf8mb3_unicode_ci`, _mt_gateway_group VARCHAR(255) CHARACTER SET utf8mb3 DEFAULT NULL COLLATE `utf8mb3_unicode_ci`, _mt_orga_name VARCHAR(255) CHARACTER SET utf8mb3 DEFAULT NULL COLLATE `utf8mb3_unicode_ci`, _mt_department_name VARCHAR(255) CHARACTER SET utf8mb3 DEFAULT NULL COLLATE `utf8mb3_unicode_ci`, _mt_sign VARCHAR(50) CHARACTER SET utf8mb3 DEFAULT NULL COLLATE `utf8mb3_unicode_ci`, _mt_email VARCHAR(255) CHARACTER SET utf8mb3 DEFAULT NULL COLLATE `utf8mb3_unicode_ci`, _mt_cc_email VARCHAR(4096) CHARACTER SET utf8mb3 DEFAULT NULL COLLATE `utf8mb3_unicode_ci`, _mt_contact_person VARCHAR(255) CHARACTER SET utf8mb3 DEFAULT NULL COLLATE `utf8mb3_unicode_ci`, _mt_memo TEXT CHARACTER SET utf8mb3 DEFAULT NULL COLLATE `utf8mb3_unicode_ci`, _mt_comment TEXT CHARACTER SET utf8mb3 DEFAULT NULL COLLATE `utf8mb3_unicode_ci`, _mt_registered TINYINT(1) DEFAULT 0, _mt_district_hh_mitte SMALLINT DEFAULT 0 NOT NULL, _mt_district_eimsbuettel SMALLINT DEFAULT 0 NOT NULL, _mt_district_altona SMALLINT DEFAULT 0 NOT NULL, _mt_district_hh_nord SMALLINT DEFAULT 0 NOT NULL, _mt_district_wandsbek SMALLINT DEFAULT 0 NOT NULL, _mt_district_bergedorf SMALLINT DEFAULT 0 NOT NULL, _mt_district_harburg SMALLINT DEFAULT 0 NOT NULL, _mt_district_bsu SMALLINT DEFAULT 0 NOT NULL, _mt_document_rough_agreement TINYINT(1) DEFAULT 0 NOT NULL, _mt_document_agreement TINYINT(1) DEFAULT 0 NOT NULL, _mt_document_notice TINYINT(1) DEFAULT 0 NOT NULL, _mt_document_assessment TINYINT(1) DEFAULT 0 NOT NULL, _mt_created_date DATETIME NOT NULL, _mt_modified_date DATETIME NOT NULL, UNIQUE INDEX UNIQ_48AC64CB86245470 (_o_id), INDEX IDX_48AC64CB5125D371 (_d_id), PRIMARY KEY(_mt_id)) DEFAULT CHARACTER SET utf8mb3 COLLATE `utf8mb3_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('CREATE TABLE _master_toeb_versions (_mtv_id CHAR(36) CHARACTER SET utf8mb3 NOT NULL COLLATE `utf8mb3_unicode_ci`, _mt_id CHAR(36) CHARACTER SET utf8mb3 NOT NULL COLLATE `utf8mb3_unicode_ci`, _o_id CHAR(36) CHARACTER SET utf8mb3 DEFAULT NULL COLLATE `utf8mb3_unicode_ci`, _d_id CHAR(36) CHARACTER SET utf8mb3 DEFAULT NULL COLLATE `utf8mb3_unicode_ci`, _mt_gateway_group VARCHAR(255) CHARACTER SET utf8mb3 DEFAULT NULL COLLATE `utf8mb3_unicode_ci`, _mt_orga_name VARCHAR(255) CHARACTER SET utf8mb3 DEFAULT NULL COLLATE `utf8mb3_unicode_ci`, _mt_department_name VARCHAR(255) CHARACTER SET utf8mb3 DEFAULT NULL COLLATE `utf8mb3_unicode_ci`, _mt_sign VARCHAR(50) CHARACTER SET utf8mb3 DEFAULT NULL COLLATE `utf8mb3_unicode_ci`, _mt_email VARCHAR(255) CHARACTER SET utf8mb3 DEFAULT NULL COLLATE `utf8mb3_unicode_ci`, _mt_cc_email VARCHAR(4096) CHARACTER SET utf8mb3 DEFAULT NULL COLLATE `utf8mb3_unicode_ci`, _mt_contact_person VARCHAR(255) CHARACTER SET utf8mb3 DEFAULT NULL COLLATE `utf8mb3_unicode_ci`, _mt_memo TEXT CHARACTER SET utf8mb3 DEFAULT NULL COLLATE `utf8mb3_unicode_ci`, _mt_comment TEXT CHARACTER SET utf8mb3 DEFAULT NULL COLLATE `utf8mb3_unicode_ci`, _mt_registered TINYINT(1) DEFAULT 0 NOT NULL, _mt_district_hh_mitte TINYINT(1) DEFAULT 0 NOT NULL, _mt_district_eimsbuettel TINYINT(1) DEFAULT 0 NOT NULL, _mt_district_altona TINYINT(1) DEFAULT 0 NOT NULL, _mt_district_hh_nord TINYINT(1) DEFAULT 0 NOT NULL, _mt_district_wandsbek TINYINT(1) DEFAULT 0 NOT NULL, _mt_district_bergedorf TINYINT(1) DEFAULT 0 NOT NULL, _mt_district_harburg TINYINT(1) DEFAULT 0 NOT NULL, _mt_district_bsu TINYINT(1) DEFAULT 0 NOT NULL, _mt_document_rough_agreement TINYINT(1) DEFAULT 0 NOT NULL, _mt_document_agreement TINYINT(1) DEFAULT 0 NOT NULL, _mt_document_notice TINYINT(1) DEFAULT 0 NOT NULL, _mt_document_assessment TINYINT(1) DEFAULT 0 NOT NULL, _mt_created_date DATETIME NOT NULL, _mt_modified_date DATETIME NOT NULL, _mtv_version_date DATETIME NOT NULL, INDEX IDX_3A2F077D50E58394 (_mt_id), INDEX IDX_3A2F077D86245470 (_o_id), INDEX IDX_3A2F077D5125D371 (_d_id), PRIMARY KEY(_mtv_id)) DEFAULT CHARACTER SET utf8mb3 COLLATE `utf8mb3_unicode_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('ALTER TABLE _master_toeb ADD CONSTRAINT FK_48AC64CB5125D371 FOREIGN KEY (_d_id) REFERENCES _department (_d_id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE _master_toeb ADD CONSTRAINT FK_48AC64CB86245470 FOREIGN KEY (_o_id) REFERENCES _orga (_o_id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE _master_toeb_versions ADD CONSTRAINT FK_3A2F077D5125D371 FOREIGN KEY (_d_id) REFERENCES _department (_d_id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE _master_toeb_versions ADD CONSTRAINT FK_3A2F077D86245470 FOREIGN KEY (_o_id) REFERENCES _orga (_o_id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE _master_toeb_versions ADD CONSTRAINT FK_3A2F077D50E58394 FOREIGN KEY (_mt_id) REFERENCES _master_toeb (_mt_id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE _procedure ADD _p_plis_id CHAR(36) DEFAULT \'\' NOT NULL');
        $this->addSql('ALTER TABLE _user ADD twin_user_id CHAR(36) DEFAULT NULL');
        $this->addSql('ALTER TABLE _user ADD CONSTRAINT FK_D0B6A65284D7A399 FOREIGN KEY (twin_user_id) REFERENCES _user (_u_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_D0B6A65284D7A399 ON _user (twin_user_id)');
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
