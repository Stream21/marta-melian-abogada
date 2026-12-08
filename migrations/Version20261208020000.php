<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261208020000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Widen cliente PII columns for envelope ciphertext';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE cliente ALTER COLUMN num_documento TYPE VARCHAR(512)');
        $this->addSql('ALTER TABLE cliente ALTER COLUMN telefono TYPE VARCHAR(512)');
        $this->addSql('ALTER TABLE cliente ALTER COLUMN email TYPE VARCHAR(1024)');
        $this->addSql('ALTER TABLE cliente ALTER COLUMN domicilio TYPE TEXT');
        $this->addSql('ALTER TABLE cliente ALTER COLUMN nombre_padre TYPE VARCHAR(1024)');
        $this->addSql('ALTER TABLE cliente ALTER COLUMN nombre_madre TYPE VARCHAR(1024)');
        $this->addSql('ALTER TABLE cliente ALTER COLUMN lugar_nacimiento TYPE VARCHAR(1024)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE cliente ALTER COLUMN num_documento TYPE VARCHAR(50)');
        $this->addSql('ALTER TABLE cliente ALTER COLUMN telefono TYPE VARCHAR(50)');
        $this->addSql('ALTER TABLE cliente ALTER COLUMN email TYPE VARCHAR(255)');
        $this->addSql('ALTER TABLE cliente ALTER COLUMN domicilio TYPE VARCHAR(500)');
        $this->addSql('ALTER TABLE cliente ALTER COLUMN nombre_padre TYPE VARCHAR(255)');
        $this->addSql('ALTER TABLE cliente ALTER COLUMN nombre_madre TYPE VARCHAR(255)');
        $this->addSql('ALTER TABLE cliente ALTER COLUMN lugar_nacimiento TYPE VARCHAR(255)');
    }
}
