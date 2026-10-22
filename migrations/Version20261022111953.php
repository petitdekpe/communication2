<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261022111953 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE accreditation_request (id INT AUTO_INCREMENT NOT NULL, full_name VARCHAR(120) NOT NULL, media_outlet VARCHAR(160) NOT NULL, job_title VARCHAR(120) DEFAULT NULL, email VARCHAR(180) NOT NULL, phone VARCHAR(60) NOT NULL, press_card_number VARCHAR(60) DEFAULT NULL, event_name VARCHAR(255) NOT NULL, message LONGTEXT DEFAULT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE article (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(255) NOT NULL, slug VARCHAR(255) NOT NULL, category VARCHAR(40) NOT NULL, excerpt LONGTEXT DEFAULT NULL, content LONGTEXT DEFAULT NULL, image VARCHAR(255) DEFAULT NULL, image_caption VARCHAR(255) DEFAULT NULL, published_at DATETIME NOT NULL, is_published TINYINT NOT NULL, is_featured TINYINT NOT NULL, UNIQUE INDEX UNIQ_23A0E66989D9B62 (slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE article_document (article_id INT NOT NULL, document_id INT NOT NULL, INDEX IDX_8D817E1D7294869C (article_id), INDEX IDX_8D817E1DC33F7837 (document_id), PRIMARY KEY (article_id, document_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE contact_message (id INT AUTO_INCREMENT NOT NULL, subject VARCHAR(80) NOT NULL, full_name VARCHAR(120) NOT NULL, email VARCHAR(180) NOT NULL, message LONGTEXT NOT NULL, is_handled TINYINT NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE document (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(255) NOT NULL, type VARCHAR(40) NOT NULL, description LONGTEXT DEFAULT NULL, file VARCHAR(255) DEFAULT NULL, file_size INT DEFAULT NULL, published_at DATE NOT NULL, is_published TINYINT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE event (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(255) NOT NULL, start_at DATETIME NOT NULL, end_at DATETIME DEFAULT NULL, location VARCHAR(255) DEFAULT NULL, description LONGTEXT DEFAULT NULL, is_published TINYINT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE key_figure (id INT AUTO_INCREMENT NOT NULL, value VARCHAR(20) NOT NULL, label VARCHAR(120) NOT NULL, source VARCHAR(80) DEFAULT NULL, updated_label VARCHAR(80) DEFAULT NULL, position INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE media_item (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(10) NOT NULL, title VARCHAR(255) NOT NULL, published_at DATE NOT NULL, meta VARCHAR(40) DEFAULT NULL, thumbnail VARCHAR(255) DEFAULT NULL, url VARCHAR(255) DEFAULT NULL, is_published TINYINT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE media_sector (id INT AUTO_INCREMENT NOT NULL, icon VARCHAR(40) NOT NULL, title VARCHAR(160) NOT NULL, description LONGTEXT NOT NULL, image VARCHAR(255) DEFAULT NULL, position INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE mission (id INT AUTO_INCREMENT NOT NULL, icon VARCHAR(40) NOT NULL, title VARCHAR(120) NOT NULL, description LONGTEXT NOT NULL, position INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE newsletter_subscriber (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_401562C3E7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE page (id INT AUTO_INCREMENT NOT NULL, slug VARCHAR(120) NOT NULL, title VARCHAR(255) NOT NULL, kicker VARCHAR(160) DEFAULT NULL, intro LONGTEXT DEFAULT NULL, content LONGTEXT DEFAULT NULL, quote LONGTEXT DEFAULT NULL, meta_description VARCHAR(255) DEFAULT NULL, UNIQUE INDEX UNIQ_140AB620989D9B62 (slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE project (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(255) NOT NULL, slug VARCHAR(255) NOT NULL, status VARCHAR(60) NOT NULL, progress INT NOT NULL, description LONGTEXT NOT NULL, impact VARCHAR(255) DEFAULT NULL, content LONGTEXT DEFAULT NULL, image VARCHAR(255) DEFAULT NULL, position INT NOT NULL, is_published TINYINT NOT NULL, UNIQUE INDEX UNIQ_2FB3D0EE989D9B62 (slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE site_settings (id INT AUTO_INCREMENT NOT NULL, site_name VARCHAR(160) NOT NULL, site_subtitle VARCHAR(255) DEFAULT NULL, footer_tagline VARCHAR(255) DEFAULT NULL, primary_color VARCHAR(7) NOT NULL, accent_color VARCHAR(7) NOT NULL, highlight_color VARCHAR(7) NOT NULL, ink_color VARCHAR(7) NOT NULL, muted_color VARCHAR(7) NOT NULL, surface_color VARCHAR(7) NOT NULL, border_color VARCHAR(7) NOT NULL, hero_kicker VARCHAR(120) DEFAULT NULL, hero_title VARCHAR(160) NOT NULL, hero_title_emphasis VARCHAR(160) DEFAULT NULL, hero_text LONGTEXT DEFAULT NULL, hero_image VARCHAR(255) DEFAULT NULL, consultation_title VARCHAR(255) DEFAULT NULL, consultation_text LONGTEXT DEFAULT NULL, address VARCHAR(255) DEFAULT NULL, phone VARCHAR(60) DEFAULT NULL, email VARCHAR(180) DEFAULT NULL, opening_hours VARCHAR(120) DEFAULT NULL, facebook_url VARCHAR(255) DEFAULT NULL, x_url VARCHAR(255) DEFAULT NULL, youtube_url VARCHAR(255) DEFAULT NULL, minister_name VARCHAR(120) DEFAULT NULL, minister_function VARCHAR(160) DEFAULT NULL, minister_appointment VARCHAR(60) DEFAULT NULL, minister_photo VARCHAR(255) DEFAULT NULL, updated_at DATETIME DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE structure (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, acronym VARCHAR(20) NOT NULL, description LONGTEXT DEFAULT NULL, address VARCHAR(255) DEFAULT NULL, phone VARCHAR(60) DEFAULT NULL, email VARCHAR(180) DEFAULT NULL, website VARCHAR(255) DEFAULT NULL, position INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE `user` (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, full_name VARCHAR(120) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_8D93D649E7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE article_document ADD CONSTRAINT FK_8D817E1D7294869C FOREIGN KEY (article_id) REFERENCES article (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE article_document ADD CONSTRAINT FK_8D817E1DC33F7837 FOREIGN KEY (document_id) REFERENCES document (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE article_document DROP FOREIGN KEY FK_8D817E1D7294869C');
        $this->addSql('ALTER TABLE article_document DROP FOREIGN KEY FK_8D817E1DC33F7837');
        $this->addSql('DROP TABLE accreditation_request');
        $this->addSql('DROP TABLE article');
        $this->addSql('DROP TABLE article_document');
        $this->addSql('DROP TABLE contact_message');
        $this->addSql('DROP TABLE document');
        $this->addSql('DROP TABLE event');
        $this->addSql('DROP TABLE key_figure');
        $this->addSql('DROP TABLE media_item');
        $this->addSql('DROP TABLE media_sector');
        $this->addSql('DROP TABLE mission');
        $this->addSql('DROP TABLE newsletter_subscriber');
        $this->addSql('DROP TABLE page');
        $this->addSql('DROP TABLE project');
        $this->addSql('DROP TABLE site_settings');
        $this->addSql('DROP TABLE structure');
        $this->addSql('DROP TABLE `user`');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
