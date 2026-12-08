# Categorías de datos y bases jurídicas (borrador)

| Categoría | Ejemplos en app | Sensibilidad | Base jurídica operativa (a validar con asesor) |
|-----------|-----------------|--------------|--------------------------------------------------|
| Identificativos | Nombre, DNI/NIE/pasaporte, DOB, filiación | Alta | Contrato / medidas precontractuales (hoja encargo) |
| Contacto | Teléfono, email, domicilio | Media-alta | Contrato; interés legítimo avisos operativos |
| Documentos ID (imagen) | Anverso/reverso | Alta (suplantación) | Contrato + minimización; no canal feliz WhatsApp |
| Datos de trámite extranjería | Nacionalidad, docs expediente | Alta; posible art. 9 según fondo | Contrato; EIPD gate si litigio/salud/origen racial implícito |
| Económicos | Honorarios, pagos Stripe, IBAN despacho | Media | Contrato / obligación legal fiscal |
| Evidencias firma | IP, UA, OTP hash, PNG, PDF | Media | Contrato / interés legítimo prueba de aceptación |
| Logs acceso | Staff user id, path, timestamp | Baja-media | Interés legítimo seguridad / secreto profesional |

## Minimización

- SMS Twilio **solo** OTP (ADR-006).
- WhatsApp/email según canales del expediente.
- No analytics de producto cableado (ADR-010 pendiente).

## EIPD

Gate probable **sí** (docs identidad + datos de expediente/extranjería). Ver análisis de riesgos en revisión del asesor; no inventar umbrales aquí.
