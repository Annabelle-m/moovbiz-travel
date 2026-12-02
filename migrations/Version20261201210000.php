<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261201210000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Table refresh_token (JWT refresh tokens hachés, rotation par famille)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE refresh_token (
            id INT AUTO_INCREMENT NOT NULL,
            user_id INT NOT NULL,
            token_hash VARCHAR(64) NOT NULL,
            family_id VARCHAR(32) NOT NULL,
            family_started_at DATETIME NOT NULL,
            created_at DATETIME NOT NULL,
            expires_at DATETIME NOT NULL,
            used_at DATETIME DEFAULT NULL,
            revoked_at DATETIME DEFAULT NULL,
            user_agent VARCHAR(255) DEFAULT NULL,
            ip VARCHAR(45) DEFAULT NULL,
            UNIQUE INDEX UNIQ_refresh_token_hash (token_hash),
            INDEX idx_refresh_family (family_id),
            INDEX idx_refresh_expires (expires_at),
            INDEX IDX_refresh_user (user_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE refresh_token ADD CONSTRAINT FK_refresh_user FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE refresh_token');
    }
}
