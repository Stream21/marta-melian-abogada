# Matriz de firmas

| Documento | Quién | Nivel actual en código | Evidencias guardadas | ¿TSP obligatorio por ley? | Notas |
|-----------|-------|------------------------|----------------------|---------------------------|-------|
| Hoja de encargo | Cliente | Firma **simple** (pad + PDF + SHA-256 ± OTP) | PNG, PDF, IP, UA, `firmado_at`, OTP hash si on | **No** (general) | Tipos: `TipoEscrito::hoja_encargo` |
| Designación representación | Cliente | Simple (idem) | Idem | **No** para PDF privado; poder ante Administración puede exigir otra forma | `designacion` — no confundir con apud acta |
| RGPD / encargo tratamiento | Cliente | Simple (idem) | Idem | **No** | `rgpd` |
| Escritos del letrado | Marta | Sello imagen (no PAdES) | PDF generado | N/A | Cert. Marta = mejora futura (PAdES) |
| Poder / LexNET / admin | Cliente / notario | Fuera o justificante externo | Subida manual si aplica | Según acto concreto | No firmar “poder” solo con cert. Marta |

## OTP (`requiere_otp_firma`)

| Estado flag | Flujo | Riesgo residual documentado |
|-------------|-------|-----------------------------|
| `true` (default alta trámite) | SMS → sesión 30 min → pad | Mitiga reenvío de enlace; sigue siendo firma simple |
| `false` | Solo enlace + pad | Enlace ≈ identidad; disputa “yo no firmé” más débil |

Política producto: OTP **opcional** (UX Marta). Recomendación operativa: on en hoja+designación.

## Código de referencia

- `RegistrarFirmaDocumentoUseCase`, `FirmaOtpService`, `ExpedienteFirmaDocumento`
- Integridad: `DocumentoIntegridadService` (SHA-256, no PKCS#7)
- Sin `.p12` / PAdES en el repo a fecha del informe
