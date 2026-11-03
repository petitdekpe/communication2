<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261102100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Text, dark background and secondary text colors are merged into the main color';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE page_block SET color = 'primary' WHERE color = 'ink'");
        $this->addSql('ALTER TABLE site_settings DROP ink_color, DROP muted_color');
    }

    public function down(Schema $schema): void
    {
        $this->addSql("ALTER TABLE site_settings ADD ink_color VARCHAR(7) NOT NULL DEFAULT '#102a2a', ADD muted_color VARCHAR(7) NOT NULL DEFAULT '#51605f'");
        $this->addSql('UPDATE site_settings SET ink_color = primary_color, muted_color = primary_color');
        $this->addSql('ALTER TABLE site_settings ALTER ink_color DROP DEFAULT, ALTER muted_color DROP DEFAULT');
    }
}
