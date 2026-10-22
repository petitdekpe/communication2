<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 */
final class Version20261022124351 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Site settings: no hero kicker, rich text hero title';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE site_settings DROP hero_kicker, CHANGE hero_title hero_title LONGTEXT NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE site_settings ADD hero_kicker VARCHAR(120) DEFAULT NULL, CHANGE hero_title hero_title VARCHAR(255) NOT NULL');
    }
}
