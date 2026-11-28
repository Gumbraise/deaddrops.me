<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Symfony\Component\Uid\Uuid;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261128231437 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'A random RevenueCat ID for each user, instead of the Stripe customer.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE user ADD billing_id VARCHAR(36) DEFAULT NULL, DROP stripe_customer_id');
    }

    public function postUp(Schema $schema): void
    {
        // A random RevenueCat ID for each existing account, then the column becomes required
        foreach ($this->connection->fetchFirstColumn('SELECT id FROM user WHERE billing_id IS NULL') as $id) {
            $this->connection->update('user', ['billing_id' => Uuid::v4()->toRfc4122()], ['id' => $id]);
        }
        $this->connection->executeStatement('ALTER TABLE user CHANGE billing_id billing_id VARCHAR(36) NOT NULL');
        $this->connection->executeStatement('CREATE UNIQUE INDEX UNIQ_8D93D6493B025C87 ON user (billing_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX UNIQ_8D93D6493B025C87 ON `user`');
        $this->addSql('ALTER TABLE `user` ADD stripe_customer_id VARCHAR(50) DEFAULT NULL, DROP billing_id');
    }
}
