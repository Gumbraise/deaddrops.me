<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261128162429 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adds the visit date and the photo to logbook entries.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE deaddrop_report ADD visited_on DATE DEFAULT NULL, ADD photo VARCHAR(40) DEFAULT NULL');
        $this->addSql('UPDATE deaddrop_report SET visited_on = DATE(created_at)');
        $this->addSql('ALTER TABLE deaddrop_report MODIFY visited_on DATE NOT NULL');
        $this->addSql('CREATE INDEX idx_report_deaddrop_visited ON deaddrop_report (deaddrop_id, visited_on)');
        $this->addSql('DROP INDEX idx_report_deaddrop_created ON deaddrop_report');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE INDEX idx_report_deaddrop_created ON deaddrop_report (deaddrop_id, created_at)');
        $this->addSql('DROP INDEX idx_report_deaddrop_visited ON deaddrop_report');
        $this->addSql('ALTER TABLE deaddrop_report DROP visited_on, DROP photo');
    }
}
