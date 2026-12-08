# Bypass operativo OTP (Twilio caído)

Si Twilio SMS falla y un trámite tiene `requiere_otp_firma=true`:

1. **Preferido:** en config del trámite, desactivar temporalmente «Requiere OTP firma» y documentar en nota del expediente.
2. **Alternativa:** firmar en despacho (pad presencial) o aceptar PDF escaneado subido por staff.
3. Reactivar OTP cuando Twilio vuelva.

No existe bypass de código en producción (`APP_ENV=prod`). No loguear códigos OTP.
