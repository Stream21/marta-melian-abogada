# Plazos de conservación (borrador)

Validar con asesor / deontología. Cifras orientativas — no inventar plazos fiscales exactos en código hasta OK.

| Activo | Propuesta operativa | Mecanismo |
|--------|---------------------|-----------|
| Expediente activo | Mientras `estado = abierto` | N/A |
| Expediente archivado / cancelado | Conservar docs + metadatos según plazo deontología (p. ej. ≥5 años desde archivo) | Job purga tras fecha + flag bloqueo legal |
| Facturas / payments | Plazo fiscal aplicable (Canarias) | No purgar antes del mínimo legal |
| OTP rows | Tras uso / caducidad | Ya efímeros (TTL código 10 min) |
| `document_access_log` | ≥ 12 meses | Purga programada |
| Backups cifrados | Retención snapshots VPS documentada en guía backup | Prueba restore periódica |

Bloqueo legal (litigio): marcar expediente / cliente como `retencion_legal` (campo o nota) y excluir de purga.

Use cases: `ExportarDatosClienteDsarUseCase`, `AnonimizarClienteUseCase` (paso 4) respetan secreto profesional (no vaciar pruebas de terceros sin criterio).
