<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261128191335 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE deaddrop_unlock (id INT AUTO_INCREMENT NOT NULL, price INT NOT NULL, created_at DATETIME NOT NULL, user_id INT NOT NULL, deaddrop_id INT NOT NULL, UNIQUE INDEX uniq_deaddrop_unlock (user_id, deaddrop_id), INDEX IDX_DC5E7167A76ED395 (user_id), INDEX IDX_DC5E716773B338DA (deaddrop_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE subscription (id INT AUTO_INCREMENT NOT NULL, provider VARCHAR(10) NOT NULL, external_id VARCHAR(191) NOT NULL, product_id VARCHAR(100) NOT NULL, status VARCHAR(10) NOT NULL, expires_at DATETIME NOT NULL, auto_renew TINYINT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, user_id INT NOT NULL, UNIQUE INDEX uniq_subscription_external (provider, external_id), INDEX IDX_A3C664D3A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE token_transaction (id INT AUTO_INCREMENT NOT NULL, amount INT NOT NULL, type VARCHAR(20) NOT NULL, reference VARCHAR(191) DEFAULT NULL, created_at DATETIME NOT NULL, user_id INT NOT NULL, deaddrop_id INT DEFAULT NULL, INDEX idx_token_transaction_user_date (user_id, created_at), UNIQUE INDEX uniq_token_transaction_reference (reference), INDEX IDX_5E06574BA76ED395 (user_id), INDEX IDX_5E06574B73B338DA (deaddrop_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE deaddrop_unlock ADD CONSTRAINT FK_DC5E7167A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE deaddrop_unlock ADD CONSTRAINT FK_DC5E716773B338DA FOREIGN KEY (deaddrop_id) REFERENCES deaddrop (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE subscription ADD CONSTRAINT FK_A3C664D3A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE token_transaction ADD CONSTRAINT FK_5E06574BA76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE token_transaction ADD CONSTRAINT FK_5E06574B73B338DA FOREIGN KEY (deaddrop_id) REFERENCES deaddrop (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE deaddrop ADD token_price INT DEFAULT NULL');
        $this->addSql('ALTER TABLE user ADD token_balance INT DEFAULT 0 NOT NULL, ADD stripe_customer_id VARCHAR(50) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE deaddrop_unlock DROP FOREIGN KEY FK_DC5E7167A76ED395');
        $this->addSql('ALTER TABLE deaddrop_unlock DROP FOREIGN KEY FK_DC5E716773B338DA');
        $this->addSql('ALTER TABLE subscription DROP FOREIGN KEY FK_A3C664D3A76ED395');
        $this->addSql('ALTER TABLE token_transaction DROP FOREIGN KEY FK_5E06574BA76ED395');
        $this->addSql('ALTER TABLE token_transaction DROP FOREIGN KEY FK_5E06574B73B338DA');
        $this->addSql('DROP TABLE deaddrop_unlock');
        $this->addSql('DROP TABLE subscription');
        $this->addSql('DROP TABLE token_transaction');
        $this->addSql('ALTER TABLE deaddrop DROP token_price');
        $this->addSql('ALTER TABLE `user` DROP token_balance, DROP stripe_customer_id');
    }
}
