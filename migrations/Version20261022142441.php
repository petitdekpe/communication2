<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use App\Content\DefaultPages;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Symfony\Component\String\Slugger\AsciiSlugger;

final class Version20261022142441 extends AbstractMigration
{
    private const DEMO_PROJECTS = [
        'Déploiement de la Télévision Numérique Terrestre (TNT)',
        "Fonds d'Appui à la Transformation Numérique des Médias",
        "Programme national d'éducation aux médias",
    ];

    public function getDescription(): string
    {
        return 'Projects become a plain list: optional details, list of the ministry programmes, "projets" page';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE project CHANGE status status VARCHAR(60) DEFAULT NULL, CHANGE progress progress INT DEFAULT NULL, CHANGE description description LONGTEXT DEFAULT NULL');

        // Replace the initial demo projects (only them) by the ministry programmes.
        foreach (self::DEMO_PROJECTS as $title) {
            $this->addSql('DELETE FROM project WHERE title = :title', ['title' => $title]);
        }

        $slugger = new AsciiSlugger('fr');
        foreach (DefaultPages::PROJECTS as $i => $title) {
            $this->addSql(
                'INSERT INTO project (title, slug, position, is_published) SELECT :title, :slug, :position, 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM project WHERE title = :title OR slug = :slug)',
                ['title' => $title, 'slug' => $slugger->slug($title)->lower()->truncate(200, '', false)->toString(), 'position' => $i + 1],
            );
        }

        $this->addSql(
            "INSERT INTO page (slug, title, intro) SELECT 'projets', :title, :intro FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM page WHERE slug = 'projets')",
            DefaultPages::PROJECTS_PAGE,
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE project SET status = COALESCE(status, ''), progress = COALESCE(progress, 0), description = COALESCE(description, '')");
        $this->addSql('ALTER TABLE project CHANGE status status VARCHAR(60) NOT NULL, CHANGE progress progress INT NOT NULL, CHANGE description description LONGTEXT NOT NULL');
    }
}
