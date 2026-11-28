<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261128104000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE deaddrop (id INT AUTO_INCREMENT NOT NULL, source VARCHAR(20) NOT NULL, external_id INT DEFAULT NULL, name VARCHAR(120) NOT NULL, type VARCHAR(20) NOT NULL, size_mb INT DEFAULT NULL, latitude DOUBLE PRECISION NOT NULL, longitude DOUBLE PRECISION NOT NULL, address VARCHAR(255) DEFAULT NULL, country_code VARCHAR(2) DEFAULT NULL, about LONGTEXT DEFAULT NULL, status VARCHAR(20) NOT NULL, status_updated_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, author_id INT DEFAULT NULL, INDEX idx_deaddrop_coordinates (latitude, longitude), UNIQUE INDEX uniq_deaddrop_source_external (source, external_id), INDEX IDX_1646C526F675F31B (author_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE deaddrop_image (id INT AUTO_INCREMENT NOT NULL, kind VARCHAR(20) NOT NULL, filename VARCHAR(64) NOT NULL, created_at DATETIME NOT NULL, deaddrop_id INT NOT NULL, UNIQUE INDEX UNIQ_19D1B1603C0BE965 (filename), INDEX IDX_19D1B16073B338DA (deaddrop_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE deaddrop_report (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(20) NOT NULL, comment LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, deaddrop_id INT NOT NULL, author_id INT DEFAULT NULL, INDEX idx_report_deaddrop_created (deaddrop_id, created_at), INDEX IDX_7295B60C73B338DA (deaddrop_id), INDEX IDX_7295B60CF675F31B (author_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE reset_password_request (id INT AUTO_INCREMENT NOT NULL, selector VARCHAR(20) NOT NULL, hashed_token VARCHAR(100) NOT NULL, requested_at DATETIME NOT NULL, expires_at DATETIME NOT NULL, user_id INT NOT NULL, INDEX IDX_7CE748AA76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE `user` (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, username VARCHAR(32) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, last_login_at DATETIME DEFAULT NULL, UNIQUE INDEX uniq_user_email (email), UNIQUE INDEX uniq_user_username (username), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE deaddrop ADD CONSTRAINT FK_1646C526F675F31B FOREIGN KEY (author_id) REFERENCES `user` (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE deaddrop_image ADD CONSTRAINT FK_19D1B16073B338DA FOREIGN KEY (deaddrop_id) REFERENCES deaddrop (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE deaddrop_report ADD CONSTRAINT FK_7295B60C73B338DA FOREIGN KEY (deaddrop_id) REFERENCES deaddrop (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE deaddrop_report ADD CONSTRAINT FK_7295B60CF675F31B FOREIGN KEY (author_id) REFERENCES `user` (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE reset_password_request ADD CONSTRAINT FK_7CE748AA76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE deaddrop DROP FOREIGN KEY FK_1646C526F675F31B');
        $this->addSql('ALTER TABLE deaddrop_image DROP FOREIGN KEY FK_19D1B16073B338DA');
        $this->addSql('ALTER TABLE deaddrop_report DROP FOREIGN KEY FK_7295B60C73B338DA');
        $this->addSql('ALTER TABLE deaddrop_report DROP FOREIGN KEY FK_7295B60CF675F31B');
        $this->addSql('ALTER TABLE reset_password_request DROP FOREIGN KEY FK_7CE748AA76ED395');
        $this->addSql('DROP TABLE deaddrop');
        $this->addSql('DROP TABLE deaddrop_image');
        $this->addSql('DROP TABLE deaddrop_report');
        $this->addSql('DROP TABLE reset_password_request');
        $this->addSql('DROP TABLE `user`');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
