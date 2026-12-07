<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Page views of the public site (statistics)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE page_view (id INT AUTO_INCREMENT NOT NULL, viewed_on DATE NOT NULL, visitor VARCHAR(32) NOT NULL, path VARCHAR(190) NOT NULL, hits INT NOT NULL, UNIQUE INDEX page_view_unique (viewed_on, visitor, path), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE page_view');
    }
}
