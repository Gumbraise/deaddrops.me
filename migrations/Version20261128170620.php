<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261128170620 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adds the tokens of the mobile app and the accounts of the sign-in providers.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE api_token (id INT AUTO_INCREMENT NOT NULL, token_hash VARCHAR(64) NOT NULL, name VARCHAR(100) NOT NULL, created_at DATETIME NOT NULL, last_used_at DATETIME NOT NULL, expires_at DATETIME NOT NULL, user_id INT NOT NULL, UNIQUE INDEX uniq_api_token_hash (token_hash), INDEX IDX_7BA2F5EBA76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE api_token ADD CONSTRAINT FK_7BA2F5EBA76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user ADD apple_id VARCHAR(255) DEFAULT NULL, ADD google_id VARCHAR(255) DEFAULT NULL, ADD facebook_id VARCHAR(255) DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX uniq_user_apple ON user (apple_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_user_google ON user (google_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_user_facebook ON user (facebook_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE api_token DROP FOREIGN KEY FK_7BA2F5EBA76ED395');
        $this->addSql('DROP TABLE api_token');
        $this->addSql('DROP INDEX uniq_user_apple ON `user`');
        $this->addSql('DROP INDEX uniq_user_google ON `user`');
        $this->addSql('DROP INDEX uniq_user_facebook ON `user`');
        $this->addSql('ALTER TABLE `user` DROP apple_id, DROP google_id, DROP facebook_id');
    }
}
