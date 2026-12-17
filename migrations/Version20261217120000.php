<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217120000 extends AbstractMigration
{
    public function getDescription(): string { return 'Add optional equipment details to rooms.'; }
    public function up(Schema $schema): void
    {
        $type = $this->connection->getDatabasePlatform() instanceof SQLitePlatform ? 'CLOB' : 'LONGTEXT';
        $this->addSql(sprintf('ALTER TABLE room ADD equipment %s DEFAULT NULL', $type));
    }
    public function down(Schema $schema): void { $this->addSql('ALTER TABLE room DROP equipment'); }
}
