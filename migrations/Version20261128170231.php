<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261128170231 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Stores when users accept the terms and whether they want marketing emails.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE user ADD terms_accepted_at DATETIME DEFAULT NULL, ADD marketing_opt_in TINYINT DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE `user` DROP terms_accepted_at, DROP marketing_opt_in');
    }
}
