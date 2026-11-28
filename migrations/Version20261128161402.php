<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261128161402 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Turns status reports into logbook entries.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE deaddrop_report CHANGE status type VARCHAR(20) NOT NULL');
        $this->addSql("UPDATE deaddrop_report SET type = 'added', comment = NULL WHERE type = 'working' AND comment = 'Drop added.'");
        $this->addSql("UPDATE deaddrop_report SET type = 'found' WHERE type = 'working'");
        $this->addSql("UPDATE deaddrop_report SET type = 'not_found' WHERE type = 'unconfirmed'");
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql("DELETE FROM deaddrop_report WHERE type = 'note'");
        $this->addSql("UPDATE deaddrop_report SET type = 'working' WHERE type IN ('found', 'added')");
        $this->addSql("UPDATE deaddrop_report SET type = 'unconfirmed' WHERE type = 'not_found'");
        $this->addSql('ALTER TABLE deaddrop_report CHANGE type status VARCHAR(20) NOT NULL');
    }
}
