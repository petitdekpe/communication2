<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261022123330 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Site settings: single hero title, "card" color and font sizes';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE site_settings CHANGE hero_title hero_title VARCHAR(255) NOT NULL');
        // Merge the former two-part title into the single title field before dropping the second part.
        $this->addSql("UPDATE site_settings SET hero_title = TRIM(CONCAT(hero_title, ' ', hero_title_emphasis)) WHERE hero_title_emphasis IS NOT NULL AND hero_title_emphasis <> ''");
        $this->addSql('ALTER TABLE site_settings ADD card_color VARCHAR(7) DEFAULT \'#ffffff\' NOT NULL, ADD font_scale INT DEFAULT 100 NOT NULL, ADD hero_title_size INT DEFAULT 64 NOT NULL, ADD page_title_size INT DEFAULT 48 NOT NULL, ADD section_title_size INT DEFAULT 36 NOT NULL, DROP hero_title_emphasis');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE site_settings ADD hero_title_emphasis VARCHAR(160) DEFAULT NULL, DROP card_color, DROP font_scale, DROP hero_title_size, DROP page_title_size, DROP section_title_size, CHANGE hero_title hero_title VARCHAR(160) NOT NULL');
    }
}
