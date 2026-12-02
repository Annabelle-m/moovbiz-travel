<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202010000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Teams with yearly budget, user team and travel preferences';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE team (id INT AUTO_INCREMENT NOT NULL, company_id INT NOT NULL, name VARCHAR(100) NOT NULL, annual_budget DOUBLE PRECISION NOT NULL, INDEX IDX_C4E0A61F979B1AD6 (company_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE team ADD CONSTRAINT FK_C4E0A61F979B1AD6 FOREIGN KEY (company_id) REFERENCES company (id) ON DELETE CASCADE');
        $this->addSql("ALTER TABLE `user` ADD team_id INT DEFAULT NULL, ADD preferred_airport VARCHAR(3) DEFAULT NULL, ADD default_cabin VARCHAR(20) DEFAULT 'economy' NOT NULL, ADD email_notifications TINYINT(1) DEFAULT 1 NOT NULL, ADD departure_reminder TINYINT(1) DEFAULT 1 NOT NULL");
        $this->addSql('ALTER TABLE `user` ADD CONSTRAINT FK_8D93D649296CD8AE FOREIGN KEY (team_id) REFERENCES team (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_8D93D649296CD8AE ON `user` (team_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE `user` DROP FOREIGN KEY FK_8D93D649296CD8AE');
        $this->addSql('DROP INDEX IDX_8D93D649296CD8AE ON `user`');
        $this->addSql('ALTER TABLE `user` DROP team_id, DROP preferred_airport, DROP default_cabin, DROP email_notifications, DROP departure_reminder');
        $this->addSql('DROP TABLE team');
    }
}
