<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251215193854 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE travel_request (id INT AUTO_INCREMENT NOT NULL, reason VARCHAR(100) NOT NULL, status VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, user_id INT NOT NULL, travel_id INT NOT NULL, INDEX IDX_FAD4388EA76ED395 (user_id), INDEX IDX_FAD4388EECAB15B3 (travel_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE travel_request ADD CONSTRAINT FK_FAD4388EA76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE travel_request ADD CONSTRAINT FK_FAD4388EECAB15B3 FOREIGN KEY (travel_id) REFERENCES travel (id)');
        $this->addSql('ALTER TABLE request DROP FOREIGN KEY `FK_3B978F9FA76ED395`');
        $this->addSql('ALTER TABLE request DROP FOREIGN KEY `FK_3B978F9FECAB15B3`');
        $this->addSql('DROP TABLE request');
        $this->addSql('ALTER TABLE user ADD is_active TINYINT NOT NULL, CHANGE role roles JSON NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE request (id INT AUTO_INCREMENT NOT NULL, reason VARCHAR(100) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_0900_ai_ci`, status VARCHAR(255) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_0900_ai_ci`, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, user_id INT NOT NULL, travel_id INT NOT NULL, INDEX IDX_3B978F9FA76ED395 (user_id), INDEX IDX_3B978F9FECAB15B3 (travel_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_0900_ai_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('ALTER TABLE request ADD CONSTRAINT `FK_3B978F9FA76ED395` FOREIGN KEY (user_id) REFERENCES user (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE request ADD CONSTRAINT `FK_3B978F9FECAB15B3` FOREIGN KEY (travel_id) REFERENCES travel (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE travel_request DROP FOREIGN KEY FK_FAD4388EA76ED395');
        $this->addSql('ALTER TABLE travel_request DROP FOREIGN KEY FK_FAD4388EECAB15B3');
        $this->addSql('DROP TABLE travel_request');
        $this->addSql('ALTER TABLE user DROP is_active, CHANGE roles role JSON NOT NULL');
    }
}
