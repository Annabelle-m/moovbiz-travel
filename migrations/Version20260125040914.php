<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260125040914 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE expense (id INT AUTO_INCREMENT NOT NULL, amount NUMERIC(10, 2) NOT NULL, type_expense VARCHAR(100) NOT NULL, status VARCHAR(255) NOT NULL, files VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, user_id INT NOT NULL, INDEX IDX_2D3A8DA6A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE policy (id INT AUTO_INCREMENT NOT NULL, budget_max NUMERIC(10, 2) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, user_id INT NOT NULL, INDEX IDX_F07D0516A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE statistic (id INT AUTO_INCREMENT NOT NULL, travel_number INT NOT NULL, travel_total INT NOT NULL, expense_number INT NOT NULL, total_expense NUMERIC(10, 2) NOT NULL, periode DATETIME DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE expense ADD CONSTRAINT FK_2D3A8DA6A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE policy ADD CONSTRAINT FK_F07D0516A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE booking ADD destination VARCHAR(100) NOT NULL, ADD origin VARCHAR(100) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE expense DROP FOREIGN KEY FK_2D3A8DA6A76ED395');
        $this->addSql('ALTER TABLE policy DROP FOREIGN KEY FK_F07D0516A76ED395');
        $this->addSql('DROP TABLE expense');
        $this->addSql('DROP TABLE policy');
        $this->addSql('DROP TABLE statistic');
        $this->addSql('ALTER TABLE booking DROP destination, DROP origin');
    }
}
