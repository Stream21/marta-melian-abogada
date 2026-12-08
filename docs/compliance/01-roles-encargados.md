# Roles y encargados del tratamiento

| Rol | Quién | Notas |
|-----|-------|-------|
| Responsable | Bufete Melián (despacho Marta) | Decide fines y medios del tratamiento en la app |
| Encargado (hosting) | Hetzner (VPS) | Infraestructura; DPA art. 28 pendiente de archivo |
| Encargado (pagos) | Stripe | Cobros tarjeta |
| Encargado (facturación) | Holded | Contactos / facturas / cobros |
| Encargado (SMS/WA) | Twilio | OTP SMS; WhatsApp avisos |
| Encargado (email) | Proveedor MAILER_DSN | Transaccional |
| Encargado (TSP) | N/A en v1 | Solo si se adopta firma avanzada externa |
| Destinatarios internos | Staff con JWT (`app_user`) | Acceso need-to-know vía Voters (paso 3) |

Instancia **single-tenant** (ADR-002): una BD = un despacho.
