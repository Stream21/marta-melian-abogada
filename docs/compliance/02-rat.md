# Registro de actividades de tratamiento (RAT) — borrador

Anclado a tablas/flujos reales del repo. Completar bases legales con asesor (ver `03-bases-y-categorias.md`).

| # | Actividad | Datos | Interesados | Sistemas / tablas | Conservación (borrador) |
|---|-----------|-------|-------------|-------------------|-------------------------|
| 1 | Alta y gestión de clientes | Identidad, contacto, filiación, domicilio, nacionalidad | Clientes | `cliente`, OCR identidad | Duración expediente + plazos deontología/fiscal |
| 2 | Imágenes documento identidad | Anverso/reverso DNI/pasaporte | Clientes | `var/clientes/...`, paths en `cliente` | Idem; cifrado en reposo |
| 3 | Expedientes extranjería | Estado, fase, honorarios, token portal | Clientes | `expediente`, hitos, pasos | Idem |
| 4 | Firmas contractuales | PNG firma, PDF, IP, UA, SHA-256, OTP hash | Clientes | `expediente_firma_*`, `var/expedientes/.../firmas` | Idem |
| 5 | Documentación checklist/carta | PDFs/imágenes subidos (cualquier contenido) | Clientes | `expediente_documento_*`, `var/expedientes/` | Idem |
| 6 | Tramitación Mercurio | Oficios, reqs, justificantes | Clientes | reqs Mercurio + storage | Idem |
| 7 | Cobros y facturación | Importes, Stripe IDs, Holded IDs | Clientes | `payment`, `invoice`, Holded/Stripe | Fiscal (plazos legales) |
| 8 | Gastos despacho | Facturas PDF | Despacho / terceros | `gasto`, `var/gastos/` | Fiscal |
| 9 | Notificaciones | Teléfono, email, plantillas WA | Clientes | Twilio, mailer, canales expediente | Logs proveedores + mínimos app |
| 10 | Auth staff | Email, password hash, roles | Empleados despacho | `app_user`, JWT | Mientras exista cuenta |
| 11 | Auditoría acceso docs | Quién descargó qué | Staff / (indirecto) clientes | `document_access_log` | ≥ 1 año operativo |
| 12 | Portal por enlace | `access_token` / hash | Clientes | `expediente.access_token*` | Vida del expediente; regenerar si fuga |

Transferencias internacionales: configurar cuentas UE de Stripe/Twilio/Holded cuando aplique (SECURITY.md).
