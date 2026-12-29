<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Tables as they stood before the first migration of the project, so that an empty database can be built. */
final class Version20260125000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Initial user, booking and messenger tables (no-op when they already exist)';
    }

    public function up(Schema $schema): void
    {
        // Databases created before this migration existed: nothing to do, only record the version.
        if ($schema->hasTable('booking')) {
            $this->write('The initial tables already exist.');

            return;
        }

        $this->addSql('CREATE TABLE `user` (id INT AUTO_INCREMENT NOT NULL, first_name VARCHAR(50) NOT NULL, last_name VARCHAR(50) NOT NULL, birth_date DATE NOT NULL, email VARCHAR(180) NOT NULL, password VARCHAR(255) NOT NULL, phone INT DEFAULT NULL, address VARCHAR(150) DEFAULT NULL, zip_code VARCHAR(5) DEFAULT NULL, city VARCHAR(50) DEFAULT NULL, roles JSON NOT NULL, budget DOUBLE PRECISION NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, is_active TINYINT NOT NULL, reset_token VARCHAR(64) DEFAULT NULL, reset_token_expires_at DATETIME DEFAULT NULL, referent_admin_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_8D93D649E7927C74 (email), INDEX IDX_8D93D649697E1618 (referent_admin_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE `user` ADD CONSTRAINT FK_8D93D649697E1618 FOREIGN KEY (referent_admin_id) REFERENCES `user` (id)');
        $this->addSql('CREATE TABLE booking (id INT AUTO_INCREMENT NOT NULL, departure_city VARCHAR(100) NOT NULL, departure_date DATETIME NOT NULL, departure_time TIME DEFAULT NULL, arrival_city VARCHAR(100) NOT NULL, arrival_date DATETIME NOT NULL, arrival_time TIME DEFAULT NULL, outbound_airline VARCHAR(50) NOT NULL, outbound_flight_number VARCHAR(50) NOT NULL, return_city VARCHAR(100) NOT NULL, return_date DATETIME NOT NULL, return_time TIME DEFAULT NULL, arrival_return_city VARCHAR(100) NOT NULL, arrival_return_date DATETIME NOT NULL, arrival_return_time TIME DEFAULT NULL, inbound_airline VARCHAR(50) NOT NULL, inbound_flight_number VARCHAR(50) NOT NULL, travel_class VARCHAR(50) NOT NULL, amount NUMERIC(10, 2) NOT NULL, status VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, user_id INT NOT NULL, INDEX IDX_E00CEDDEA76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE booking ADD CONSTRAINT FK_E00CEDDEA76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Reverting this migration would delete every account and booking.');
    }
}
