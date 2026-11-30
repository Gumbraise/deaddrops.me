<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261130150947 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE logbook_flag (id INT AUTO_INCREMENT NOT NULL, created_at DATETIME NOT NULL, reason VARCHAR(20) NOT NULL, comment LONGTEXT DEFAULT NULL, entry_id INT NOT NULL, reporter_id INT NOT NULL, UNIQUE INDEX uniq_logbook_flag (entry_id, reporter_id), INDEX IDX_88FA2E2DBA364942 (entry_id), INDEX IDX_88FA2E2DE1CFE6F5 (reporter_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE user_block (id INT AUTO_INCREMENT NOT NULL, created_at DATETIME NOT NULL, blocker_id INT NOT NULL, blocked_id INT NOT NULL, UNIQUE INDEX uniq_user_block (blocker_id, blocked_id), INDEX IDX_61D96C7A548D5975 (blocker_id), INDEX IDX_61D96C7A21FF5136 (blocked_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE logbook_flag ADD CONSTRAINT FK_88FA2E2DBA364942 FOREIGN KEY (entry_id) REFERENCES deaddrop_report (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE logbook_flag ADD CONSTRAINT FK_88FA2E2DE1CFE6F5 FOREIGN KEY (reporter_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user_block ADD CONSTRAINT FK_61D96C7A548D5975 FOREIGN KEY (blocker_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user_block ADD CONSTRAINT FK_61D96C7A21FF5136 FOREIGN KEY (blocked_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE deaddrop_report ADD hidden_at DATETIME DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE logbook_flag DROP FOREIGN KEY FK_88FA2E2DBA364942');
        $this->addSql('ALTER TABLE logbook_flag DROP FOREIGN KEY FK_88FA2E2DE1CFE6F5');
        $this->addSql('ALTER TABLE user_block DROP FOREIGN KEY FK_61D96C7A548D5975');
        $this->addSql('ALTER TABLE user_block DROP FOREIGN KEY FK_61D96C7A21FF5136');
        $this->addSql('DROP TABLE logbook_flag');
        $this->addSql('DROP TABLE user_block');
        $this->addSql('ALTER TABLE deaddrop_report DROP hidden_at');
    }
}
