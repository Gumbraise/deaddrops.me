<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261128171130 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adds friendships, profile photos and friend codes.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE friendship (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, accepted_at DATETIME DEFAULT NULL, requester_id INT NOT NULL, addressee_id INT NOT NULL, INDEX idx_friendship_addressee_status (addressee_id, status), UNIQUE INDEX uniq_friendship_pair (requester_id, addressee_id), INDEX IDX_7234A45FED442CF4 (requester_id), INDEX IDX_7234A45F2261B4C3 (addressee_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE friendship ADD CONSTRAINT FK_7234A45FED442CF4 FOREIGN KEY (requester_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE friendship ADD CONSTRAINT FK_7234A45F2261B4C3 FOREIGN KEY (addressee_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user ADD avatar VARCHAR(40) DEFAULT NULL, ADD friend_code VARCHAR(8) DEFAULT NULL');
        // A friend code for each existing account
        $used = [];
        foreach ($this->connection->fetchFirstColumn('SELECT id FROM `user`') as $id) {
            do {
                $code = \App\Entity\User::generateFriendCode();
            } while (isset($used[$code]));
            $used[$code] = true;
            $this->addSql('UPDATE `user` SET friend_code = ? WHERE id = ?', [$code, $id]);
        }
        $this->addSql('ALTER TABLE user MODIFY friend_code VARCHAR(8) NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX uniq_user_friend_code ON user (friend_code)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE friendship DROP FOREIGN KEY FK_7234A45FED442CF4');
        $this->addSql('ALTER TABLE friendship DROP FOREIGN KEY FK_7234A45F2261B4C3');
        $this->addSql('DROP TABLE friendship');
        $this->addSql('DROP INDEX uniq_user_friend_code ON `user`');
        $this->addSql('ALTER TABLE `user` DROP avatar, DROP friend_code');
    }
}
