<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250821101000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Drop oauth_tokens column from users (moved to oauth_clients)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE users DROP oauth_tokens');
    }

    public function down(Schema $schema): void
    {
        $this->addSql("ALTER TABLE users ADD oauth_tokens JSON DEFAULT NULL");
    }
}
