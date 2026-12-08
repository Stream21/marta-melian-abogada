<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261208010000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'access_token_hash, document_access_log, PII hmac + ciphertext columns';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE expediente ADD COLUMN IF NOT EXISTS access_token_hash VARCHAR(64) DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX IF NOT EXISTS UNIQ_EXPEDIENTE_ACCESS_TOKEN_HASH ON expediente (access_token_hash)');

        $this->addSql(<<<'SQL'
CREATE TABLE IF NOT EXISTS document_access_log (
    id VARCHAR(36) NOT NULL,
    actor_type VARCHAR(20) NOT NULL,
    user_id VARCHAR(36) DEFAULT NULL,
    expediente_id VARCHAR(36) DEFAULT NULL,
    resource_type VARCHAR(64) NOT NULL,
    resource_ref VARCHAR(255) NOT NULL,
    ip VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
    PRIMARY KEY (id)
)
SQL);
        $this->addSql('CREATE INDEX IF NOT EXISTS IDX_DOC_ACCESS_EXP ON document_access_log (expediente_id)');
        $this->addSql('CREATE INDEX IF NOT EXISTS IDX_DOC_ACCESS_CREATED ON document_access_log (created_at)');

        $this->addSql('ALTER TABLE cliente ADD COLUMN IF NOT EXISTS num_documento_hmac VARCHAR(64) DEFAULT NULL');
        $this->addSql('ALTER TABLE cliente ADD COLUMN IF NOT EXISTS email_hmac VARCHAR(64) DEFAULT NULL');
        $this->addSql('ALTER TABLE cliente ADD COLUMN IF NOT EXISTS telefono_hmac VARCHAR(64) DEFAULT NULL');
        $this->addSql('ALTER TABLE cliente ADD COLUMN IF NOT EXISTS pii_encrypted BOOLEAN DEFAULT false NOT NULL');
        $this->addSql('CREATE INDEX IF NOT EXISTS IDX_CLIENTE_NUM_DOC_HMAC ON cliente (num_documento_hmac)');
        $this->addSql('CREATE INDEX IF NOT EXISTS IDX_CLIENTE_EMAIL_HMAC ON cliente (email_hmac)');
        $this->addSql('CREATE INDEX IF NOT EXISTS IDX_CLIENTE_TELEFONO_HMAC ON cliente (telefono_hmac)');

        $this->addSql('ALTER TABLE cliente ADD COLUMN IF NOT EXISTS retencion_legal BOOLEAN DEFAULT false NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX IF EXISTS UNIQ_EXPEDIENTE_ACCESS_TOKEN_HASH');
        $this->addSql('ALTER TABLE expediente DROP COLUMN IF EXISTS access_token_hash');
        $this->addSql('DROP TABLE IF EXISTS document_access_log');
        $this->addSql('DROP INDEX IF EXISTS IDX_CLIENTE_NUM_DOC_HMAC');
        $this->addSql('DROP INDEX IF EXISTS IDX_CLIENTE_EMAIL_HMAC');
        $this->addSql('DROP INDEX IF EXISTS IDX_CLIENTE_TELEFONO_HMAC');
        $this->addSql('ALTER TABLE cliente DROP COLUMN IF EXISTS num_documento_hmac');
        $this->addSql('ALTER TABLE cliente DROP COLUMN IF EXISTS email_hmac');
        $this->addSql('ALTER TABLE cliente DROP COLUMN IF EXISTS telefono_hmac');
        $this->addSql('ALTER TABLE cliente DROP COLUMN IF EXISTS pii_encrypted');
        $this->addSql('ALTER TABLE cliente DROP COLUMN IF EXISTS retencion_legal');
    }
}
