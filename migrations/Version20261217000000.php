<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217000000 extends AbstractMigration
{
    public function getDescription(): string { return 'Create the RoomBooking account, room, and reservation tables.'; }

    public function up(Schema $schema): void
    {
        if ($this->connection->getDatabasePlatform() instanceof SQLitePlatform) {
            $this->addSql('CREATE TABLE app_user (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, first_name VARCHAR(80) NOT NULL, last_name VARCHAR(80) NOT NULL, email VARCHAR(180) NOT NULL, password VARCHAR(255) NOT NULL, roles CLOB NOT NULL, CONSTRAINT UNIQ_USER_EMAIL UNIQUE (email))');
            $this->addSql('CREATE TABLE room (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(120) NOT NULL, type VARCHAR(80) NOT NULL, capacity INTEGER NOT NULL, description CLOB DEFAULT NULL)');
            $this->addSql('CREATE TABLE reservation (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, user_id INTEGER NOT NULL, room_id INTEGER NOT NULL, processed_by_id INTEGER DEFAULT NULL, reservation_date DATE NOT NULL, start_time TIME NOT NULL, end_time TIME NOT NULL, reason VARCHAR(500) NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, CONSTRAINT FK_42C849558D93D649 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE, CONSTRAINT FK_42C8495585417708 FOREIGN KEY (room_id) REFERENCES room (id) ON DELETE CASCADE, CONSTRAINT FK_42C84955CA0E522D FOREIGN KEY (processed_by_id) REFERENCES app_user (id) ON DELETE SET NULL)');
            $this->addSql('CREATE INDEX IDX_RESERVATION_SLOT ON reservation (reservation_date, start_time, end_time, status)');
            $this->addSql('CREATE INDEX IDX_42C849558D93D649 ON reservation (user_id)');
            $this->addSql('CREATE INDEX IDX_42C8495585417708 ON reservation (room_id)');
            $this->addSql('CREATE INDEX IDX_42C84955CA0E522D ON reservation (processed_by_id)');

            return;
        }

        $this->addSql('CREATE TABLE app_user (id INT AUTO_INCREMENT NOT NULL, first_name VARCHAR(80) NOT NULL, last_name VARCHAR(80) NOT NULL, email VARCHAR(180) NOT NULL, password VARCHAR(255) NOT NULL, roles JSON NOT NULL, UNIQUE INDEX UNIQ_USER_EMAIL (email), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE room (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(120) NOT NULL, type VARCHAR(80) NOT NULL, capacity INT NOT NULL, description LONGTEXT DEFAULT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql("CREATE TABLE reservation (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, room_id INT NOT NULL, processed_by_id INT DEFAULT NULL, reservation_date DATE NOT NULL, start_time TIME NOT NULL, end_time TIME NOT NULL, reason VARCHAR(500) NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)', INDEX IDX_RESERVATION_SLOT (reservation_date, start_time, end_time, status), INDEX IDX_42C849558D93D649 (user_id), INDEX IDX_42C8495585417708 (room_id), INDEX IDX_42C84955CA0E522D (processed_by_id), PRIMARY KEY(id), CONSTRAINT FK_42C849558D93D649 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE, CONSTRAINT FK_42C8495585417708 FOREIGN KEY (room_id) REFERENCES room (id) ON DELETE CASCADE, CONSTRAINT FK_42C84955CA0E522D FOREIGN KEY (processed_by_id) REFERENCES app_user (id) ON DELETE SET NULL) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB");
    }

    public function down(Schema $schema): void
    {
        if ($this->connection->getDatabasePlatform() instanceof SQLitePlatform) {
            $this->addSql('DROP TABLE reservation');
            $this->addSql('DROP TABLE room');
            $this->addSql('DROP TABLE app_user');

            return;
        }

        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C849558D93D649');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C8495585417708');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C84955CA0E522D');
        $this->addSql('DROP TABLE reservation');
        $this->addSql('DROP TABLE room');
        $this->addSql('DROP TABLE app_user');
    }
}
