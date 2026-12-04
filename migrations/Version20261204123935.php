<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261204123935 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Free tokens (rewarded ads), which never pay the creator of a drop';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE token_transaction ADD free_amount INT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE `user` ADD free_token_balance INT DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE token_transaction DROP free_amount');
        $this->addSql('ALTER TABLE `user` DROP free_token_balance');
    }
}
