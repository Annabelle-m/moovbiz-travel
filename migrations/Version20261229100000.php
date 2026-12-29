<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261229100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Booking: flight supplier, ticket, payment and refund';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE booking ADD flight_provider VARCHAR(20) DEFAULT NULL, ADD flight_order_id VARCHAR(50) DEFAULT NULL, ADD ticket_reference VARCHAR(20) DEFAULT NULL, ADD payment_gateway VARCHAR(20) DEFAULT NULL, ADD payment_reference VARCHAR(255) DEFAULT NULL, ADD paid_at DATETIME DEFAULT NULL, ADD refunded_at DATETIME DEFAULT NULL, ADD traveller JSON DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE booking DROP flight_provider, DROP flight_order_id, DROP ticket_reference, DROP payment_gateway, DROP payment_reference, DROP paid_at, DROP refunded_at, DROP traveller');
    }
}
