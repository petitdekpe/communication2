<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use App\Content\DefaultPages;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261022131149 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Page boxes and ministry priorities; new "Présentation" content';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE page_block (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(255) NOT NULL, content LONGTEXT DEFAULT NULL, color VARCHAR(20) NOT NULL, position INT NOT NULL, page_id INT NOT NULL, INDEX IDX_E59A68F4C4663E4 (page_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE priority (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(160) NOT NULL, description LONGTEXT NOT NULL, position INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE page_block ADD CONSTRAINT FK_E59A68F4C4663E4 FOREIGN KEY (page_id) REFERENCES page (id) ON DELETE CASCADE');

        // New presentation text, only if the page still holds the initial demo content.
        $this->addSql(
            "UPDATE page SET intro = NULL, content = :content WHERE slug = 'ministere' AND content LIKE '<h2>Nos missions</h2>%'",
            ['content' => DefaultPages::PRESENTATION['content']],
        );

        foreach (DefaultPages::PRESENTATION['blocks'] as $i => $block) {
            $this->addSql(
                "INSERT INTO page_block (page_id, title, content, color, position) SELECT id, :title, :content, :color, :position FROM page WHERE slug = 'ministere'",
                ['title' => $block['title'], 'content' => $block['content'], 'color' => $block['color'], 'position' => $i + 1],
            );
        }

        foreach (DefaultPages::PRIORITIES as $i => [$title, $description]) {
            $this->addSql(
                'INSERT INTO priority (title, description, position) VALUES (:title, :description, :position)',
                ['title' => $title, 'description' => $description, 'position' => $i + 1],
            );
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE page_block DROP FOREIGN KEY FK_E59A68F4C4663E4');
        $this->addSql('DROP TABLE page_block');
        $this->addSql('DROP TABLE priority');
    }
}
