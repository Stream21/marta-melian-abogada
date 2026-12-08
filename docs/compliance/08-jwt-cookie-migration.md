# Migración JWT staff: localStorage → cookie HttpOnly

## Estado actual

- JWT Lexik en `localStorage` (`bufete_jwt_token`) + cookie auxiliar.
- Riesgo XSS: script inyectado puede robar el token.

## Mitigación inmediata

- CSP en nginx (default + staging) reduce superficie XSS.
- No usar `dangerouslySetInnerHTML` con input de usuario.

## Objetivo

1. Login responde `Set-Cookie` HttpOnly + Secure + SameSite=Lax/Strict con el JWT (o cookie de sesión opaca).
2. Frontend deja de leer/escribir el JWT en `localStorage`.
3. API lee cookie (Lexik cookie extractor) o Authorization header solo en transición.
4. Logout borra cookie.

## Decisión

Aceptada como **siguiente endurecimiento** tras CSP (SECURITY.md). No bloquea cifrado de `var/`.
