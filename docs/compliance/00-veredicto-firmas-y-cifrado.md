# Veredicto: firmas in-app y cifrado de ficheros

> Gate: este documento **no** sustituye dictamen del asesor RGPD/deontología de Marta.  
> Estado: borrador técnico listo para revisión externa · 2026-12-08  
> Repo: `bufete-app-marta` (no el esqueleto `G:\Workspace\Proyects\Marta`).

## Firmas electrónicas

### ¿Obliga la ley a usar Signaturit u otro TSP?

**No, de forma general**, para hoja de encargo, designación de representación privada y documento RGPD entre despacho y cliente.

| Nivel eIDAS | Implementación actual / objetivo | Efecto jurídico | Peso ante auditoría / litigio |
|-------------|----------------------------------|-----------------|-------------------------------|
| Simple | Pad + PDF Dompdf + SHA-256 ± OTP SMS | Válida: no se niega efecto solo por ser electrónica (eIDAS art. 25) | Más débil si el cliente niega la firma |
| Avanzada | TSP (Signaturit, etc.) o cert. del firmante | Válida | Más fuerte; pack de evidencias de tercero |
| Cualificada (QES) | Fuera de v1 (PRD / ADR-004) | Equivale a manuscrita | Máximo |

**Por qué muchos despachos usan TSP:** costumbre, fuerza probatoria y pack certificado — no porque eIDAS imponga “hoja de encargo = Signaturit”.

**Excepciones (forma distinta):** actos ante Administración / LexNET / poderes con requisitos concretos (apud acta, notarial, plataforma oficial). La designación PDF del portal puede no bastar como poder para ese trámite → justificante externo cuando proceda.

**Certificado de Marta:** demuestra actos de la **letrada** (escritos / contrafirma). **No** sustituye la firma del cliente.

### OTP

- No es requisito legal con ese nombre.
- Es refuerzo de evidencia (control del teléfono).
- Producto: flag `tramite.requiere_otp_firma` (opcional). Riesgo residual sin OTP: el enlace del portal ≈ identidad del firmante.
- Recomendación operativa (no mandato): OTP on al menos en hoja + designación; una verificación por sesión (~30 min).

**Decisión v1:** firmas **in-app** aceptadas. TSP = mejora futura. PAdES con cert. Marta = escritos/contrafirma posteriores.

## Cifrado de documentación

**RGPD art. 32:** medidas adecuadas al riesgo. Con DNI/pasaporte y secreto profesional, cifrado en reposo de ficheros es la medida correcta antes de datos reales a escala.

**Decisión:** cifrar **todo** el storage de ficheros de cliente/expediente/gasto (no por tipo documental). El checklist/carta admite cualquier binario; la clasificación parcial falla.

| Storage | Ruta | Cifrado |
|---------|------|---------|
| ExpedienteFileStorage | `var/expedientes/` | Sí (envelope) |
| ClienteFileStorage | `var/clientes/` | Sí |
| GastoFileStorage | `var/gastos/` | Sí |
| DespachoFileStorage | `public/storage/despacho/` | No (logo/sello) |

Patrón: `CryptoPort` + libsodium (XChaCha20-Poly1305), KEK en `DOCUMENT_ENCRYPTION_KEY`, DEK por fichero, `keyVersion`, migración `app:crypto:migrate-files`.

El cifrado **no** sustituye Voters, rate limit ni control del `access_token`.

## Gate asesor

- [ ] Asesor RGPD/deontología ha leído este veredicto + `02-rat.md` + `04-matriz-firmas.md`
- [ ] OK escrito archivado por el despacho antes de declarar “cumplimos para producción con datos reales”
