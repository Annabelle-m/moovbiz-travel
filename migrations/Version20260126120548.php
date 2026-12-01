<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260126120548 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE booking CHANGE departure_time departure_time VARCHAR(50) DEFAULT NULL, CHANGE arrival_time arrival_time VARCHAR(50) DEFAULT NULL, CHANGE return_time return_time VARCHAR(50) DEFAULT NULL, CHANGE arrival_return_time arrival_return_time VARCHAR(50) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE booking CHANGE departure_time departure_time VARCHAR(5) DEFAULT NULL, CHANGE arrival_time arrival_time VARCHAR(5) DEFAULT NULL, CHANGE return_time return_time VARCHAR(5) DEFAULT NULL, CHANGE arrival_return_time arrival_return_time VARCHAR(5) DEFAULT NULL');
    }
}
