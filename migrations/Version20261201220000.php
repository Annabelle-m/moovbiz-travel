<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261201220000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'User booking rules: trip cap, validation on every booking, automatic validation threshold';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE `user` ADD trip_cap INT DEFAULT NULL, ADD requires_validation TINYINT(1) DEFAULT 1 NOT NULL, ADD auto_validation_threshold INT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE `user` DROP trip_cap, DROP requires_validation, DROP auto_validation_threshold');
    }
}
