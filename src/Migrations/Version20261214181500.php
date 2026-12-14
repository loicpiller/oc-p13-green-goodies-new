<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261214181500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the date when the user accepted the terms of use';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE app_user ADD terms_accepted_at TIMESTAMP(0) WITH TIME ZONE DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE app_user DROP terms_accepted_at');
    }
}
