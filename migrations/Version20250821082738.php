<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250821082738 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // normalize existing data: truncate long usernames and replace NULL with empty string
        $this->addSql("UPDATE users SET username = LEFT(COALESCE(username, ''), 150) WHERE username IS NULL OR CHAR_LENGTH(username) > 150");
        // now make the column NOT NULL with the desired length
        $this->addSql('ALTER TABLE users CHANGE username username VARCHAR(150) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE users CHANGE username username VARCHAR(255) DEFAULT NULL');
    }
}
