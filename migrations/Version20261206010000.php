<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Renombra obligatorio→activo_por_defecto en plantillas y limpia checklist
 * de documentos opcionales sin trabajo (vuelven a la carta).
 */
final class Version20261206010000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Documentos: activo_por_defecto en plantilla + limpieza de opcionales en expediente';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE servicio_documento_requerido RENAME COLUMN obligatorio TO activo_por_defecto');
        $this->addSql('ALTER TABLE tramite_documento_requerido RENAME COLUMN obligatorio TO activo_por_defecto');

        // Opcionales sin entrega / solo pendiente: salir del checklist (vuelven a carta).
        $this->addSql(<<<'SQL'
DELETE FROM expediente_documento_entregado e
USING expediente_documento_requerido r
WHERE e.expediente_documento_requerido_id = r.id
  AND r.obligatorio = false
  AND (e.archivo_path IS NULL OR e.archivo_path = '')
  AND e.estado = 'pendiente'
SQL);

        $this->addSql(<<<'SQL'
DELETE FROM expediente_documento_requerido r
WHERE r.obligatorio = false
  AND NOT EXISTS (
    SELECT 1 FROM expediente_documento_entregado e
    WHERE e.expediente_documento_requerido_id = r.id
  )
SQL);

        // Los que tienen trabajo real: pasan a bloqueantes del checklist.
        $this->addSql('UPDATE expediente_documento_requerido SET obligatorio = true WHERE obligatorio = false');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE servicio_documento_requerido RENAME COLUMN activo_por_defecto TO obligatorio');
        $this->addSql('ALTER TABLE tramite_documento_requerido RENAME COLUMN activo_por_defecto TO obligatorio');
    }
}
