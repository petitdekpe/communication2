<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use App\Content\DefaultPages;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261022125727 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Minister social networks; "Missions et attributions" and "Organisation" pages; minister message';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE site_settings ADD minister_facebook_url VARCHAR(255) DEFAULT NULL, ADD minister_xurl VARCHAR(255) DEFAULT NULL, ADD minister_instagram_url VARCHAR(255) DEFAULT NULL, ADD minister_linkedin_url VARCHAR(255) DEFAULT NULL, ADD minister_youtube_url VARCHAR(255) DEFAULT NULL');

        // New pages of the "Le ministère" group, only when they do not exist yet.
        foreach (DefaultPages::PAGES as $slug => $page) {
            $this->addSql(
                'INSERT INTO page (slug, title, intro, content) SELECT :slug, :title, :intro, :content FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM page WHERE slug = :slug)',
                ['slug' => $slug, 'title' => $page['title'], 'intro' => $page['intro'], 'content' => $page['content']],
            );
        }

        // The minister page becomes a message, unless it was edited after the initial demo content.
        $this->addSql(
            "UPDATE page SET title = :title, kicker = NULL, content = :content WHERE slug = 'ministre' AND title = 'Biographie officielle' AND content LIKE '<p>Nommée Ministre%'",
            ['title' => DefaultPages::MINISTER_MESSAGE['title'], 'content' => DefaultPages::MINISTER_MESSAGE['content']],
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE site_settings DROP minister_facebook_url, DROP minister_xurl, DROP minister_instagram_url, DROP minister_linkedin_url, DROP minister_youtube_url');
    }
}
