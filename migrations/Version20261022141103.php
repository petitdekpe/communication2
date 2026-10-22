<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use App\Content\DefaultPages;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261022141103 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Priorities become numbered lists (priorities, actions, intervention areas); "Notre action" pages';
    }

    public function up(Schema $schema): void
    {
        // Keep the existing priorities: rename the table and tag its rows.
        $this->addSql('RENAME TABLE priority TO numbered_item');
        $this->addSql("ALTER TABLE numbered_item ADD list_key VARCHAR(20) DEFAULT 'priorites' NOT NULL AFTER id");
        $this->addSql('ALTER TABLE numbered_item ALTER list_key DROP DEFAULT');
        $this->addSql('CREATE INDEX IDX_3FACB7EA9B133784462CE4F5 ON numbered_item (list_key, position)');

        foreach (['actions' => DefaultPages::ACTIONS, 'domaines' => DefaultPages::DOMAINS] as $listKey => $items) {
            foreach ($items as $i => [$title, $description]) {
                $this->addSql(
                    'INSERT INTO numbered_item (list_key, title, description, position) VALUES (:list, :title, :description, :position)',
                    ['list' => $listKey, 'title' => $title, 'description' => $description, 'position' => $i + 1],
                );
            }
        }

        foreach (DefaultPages::ACTION_PAGES as $slug => $page) {
            $this->addSql(
                'INSERT INTO page (slug, title, kicker, intro) SELECT :slug, :title, :kicker, :intro FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM page WHERE slug = :slug)',
                ['slug' => $slug, 'title' => $page['title'], 'kicker' => $page['kicker'], 'intro' => $page['intro']],
            );
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql("DELETE FROM numbered_item WHERE list_key <> 'priorites'");
        $this->addSql('DROP INDEX IDX_3FACB7EA9B133784462CE4F5 ON numbered_item');
        $this->addSql('ALTER TABLE numbered_item DROP list_key');
        $this->addSql('RENAME TABLE numbered_item TO priority');
    }
}
