<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261229110000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Booking type: flight (existing bookings), train, hotel or car';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE booking ADD type VARCHAR(10) DEFAULT 'flight' NOT NULL");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE booking DROP type');
    }
}
