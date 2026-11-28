<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261128171037 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adds draft, published and unpublished drops.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE deaddrop ADD state VARCHAR(20) DEFAULT \'published\' NOT NULL');
        $this->addSql('CREATE INDEX idx_deaddrop_author_state ON deaddrop (author_id, state)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX idx_deaddrop_author_state ON deaddrop');
        $this->addSql('ALTER TABLE deaddrop DROP state');
    }
}
