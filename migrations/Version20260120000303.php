<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260120000303 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE booking_request (id INT AUTO_INCREMENT NOT NULL, processed TINYINT NOT NULL, created_at DATETIME NOT NULL, booking_id INT NOT NULL, admin_id INT NOT NULL, INDEX IDX_6129CABF3301C60 (booking_id), INDEX IDX_6129CABF642B8210 (admin_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE booking_request ADD CONSTRAINT FK_6129CABF3301C60 FOREIGN KEY (booking_id) REFERENCES booking (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE booking_request ADD CONSTRAINT FK_6129CABF642B8210 FOREIGN KEY (admin_id) REFERENCES user (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE booking_request DROP FOREIGN KEY FK_6129CABF3301C60');
        $this->addSql('ALTER TABLE booking_request DROP FOREIGN KEY FK_6129CABF642B8210');
        $this->addSql('DROP TABLE booking_request');
    }
}
