<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261129191714 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Premium: lists of drops and time spent in the app';
    }

    public function isTransactional(): bool
    {
        // MySQL commits CREATE TABLE implicitly
        return false;
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE app_usage_day (id INT AUTO_INCREMENT NOT NULL, day DATE NOT NULL, seconds INT NOT NULL, user_id INT NOT NULL, UNIQUE INDEX uniq_app_usage_day (user_id, day), INDEX IDX_36E0348AA76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE deaddrop_list (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(60) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, owner_id INT NOT NULL, INDEX idx_deaddrop_list_owner (owner_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE deaddrop_list_item (id INT AUTO_INCREMENT NOT NULL, added_at DATETIME NOT NULL, list_id INT NOT NULL, deaddrop_id INT NOT NULL, UNIQUE INDEX uniq_deaddrop_list_item (list_id, deaddrop_id), INDEX IDX_4CA60CE43DAE168B (list_id), INDEX IDX_4CA60CE473B338DA (deaddrop_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE app_usage_day ADD CONSTRAINT FK_36E0348AA76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE deaddrop_list ADD CONSTRAINT FK_7E7008367E3C61F9 FOREIGN KEY (owner_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE deaddrop_list_item ADD CONSTRAINT FK_4CA60CE43DAE168B FOREIGN KEY (list_id) REFERENCES deaddrop_list (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE deaddrop_list_item ADD CONSTRAINT FK_4CA60CE473B338DA FOREIGN KEY (deaddrop_id) REFERENCES deaddrop (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE app_usage_day DROP FOREIGN KEY FK_36E0348AA76ED395');
        $this->addSql('ALTER TABLE deaddrop_list DROP FOREIGN KEY FK_7E7008367E3C61F9');
        $this->addSql('ALTER TABLE deaddrop_list_item DROP FOREIGN KEY FK_4CA60CE43DAE168B');
        $this->addSql('ALTER TABLE deaddrop_list_item DROP FOREIGN KEY FK_4CA60CE473B338DA');
        $this->addSql('DROP TABLE app_usage_day');
        $this->addSql('DROP TABLE deaddrop_list');
        $this->addSql('DROP TABLE deaddrop_list_item');
    }
}
