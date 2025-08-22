<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250821100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add oauth_tokens json column to users to satisfy mapping';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE users ADD oauth_tokens JSON DEFAULT NULL");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE users DROP oauth_tokens');
    }
}
