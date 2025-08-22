<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250821095000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create oauth_clients table for storing per-user provider access tokens';
    }

    public function up(Schema $schema): void
    {
    $this->addSql("CREATE TABLE oauth_clients (id BINARY(16) NOT NULL COMMENT '(DC2Type:uuid)', organization_id BINARY(16) NOT NULL COMMENT '(DC2Type:uuid)', user_id BINARY(16) DEFAULT NULL COMMENT '(DC2Type:uuid)', provider VARCHAR(100) NOT NULL, access_token LONGTEXT NOT NULL, created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)', INDEX IDX_OAUTH_ORG (organization_id), INDEX IDX_OAUTH_USER (user_id), UNIQUE INDEX UNIQ_OAUTH_PROVIDER_ORG (provider, organization_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB");
    $this->addSql('ALTER TABLE oauth_clients ADD CONSTRAINT FK_OAUTH_ORG FOREIGN KEY (organization_id) REFERENCES organizations (id)');
    $this->addSql('ALTER TABLE oauth_clients ADD CONSTRAINT FK_OAUTH_USER FOREIGN KEY (user_id) REFERENCES users (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE oauth_clients DROP FOREIGN KEY FK_OAUTH_USER');
        $this->addSql('DROP TABLE oauth_clients');
    }
}
