# claude-mem — ritual de sesión (Cursor)

Memoria local offline en `C:\Users\<user>\.claude-mem`. Hooks + MCP a **nivel usuario**. Identidad de proyecto por **git remote** (`CLAUDE_MEM_PROJECT_NAME_SOURCE=git-remote`). No va en git.

Viewer: [http://127.0.0.1:37777](http://127.0.0.1:37777)

## Ritual al empezar (~30 s)

1. Abre este repo en Cursor (tras install: reinicio de Cursor una vez).
2. Si el chat es nuevo: pide al agente *“recupera el estado abierto de este proyecto con claude-mem”* (o confía en la inyección automática desde el 2.º chat).
3. Comprueba trabajo abierto: MCP `work_state_read` (o que el agente lo haga).
4. Si no hay contexto útil: trabaja normal; la memoria se siembra sola.

No hace falta tocar el worker si responde en el viewer / `doctor`.

## Ritual al cerrar (~30 s)

1. Deja **siguiente paso** explícito en el último mensaje (el hook `stop` resume la sesión).
2. Si hay tareas multi-paso: `work_state_write` con lo que sigue abierto / en curso / hecho.
3. Ritual de producto del repo: `docs/PROGRESS.md` (Hecho / Pendiente / docs / secretos).
4. **No** pares el worker a propósito; **no** reinicies uno sano.
5. Cierra el chat. Listo.

## Uso durante la sesión

- Trabaja normal (edits, shell, MCP): se captura solo.
- Buscar pasado: MCP `search` → `timeline` → `get_observations` (filtrar IDs; no volcar todo).
- Listas canónicas de trabajo: `work_state_write` / `work_state_read` (preferir frente a todos genéricos del IDE si usas memoria).

## Offline a otro PC

1. Para el worker: `npx claude-mem stop` (desde `C:\Users\<user>`, no desde cwd UNC WSL).
2. Copia la carpeta `%USERPROFILE%\.claude-mem` al otro equipo.
3. Instala claude-mem allí (`npx claude-mem install`, elegir Cursor) y pega/restaura la carpeta.
4. Si el nombre de proyecto no cuadra: `npx claude-mem project merge <clave-antigua> <clave-nueva>`.
5. Alternativa: `npx claude-mem backup list` / `npx claude-mem restore <file>` (backups locales activados).

## Salud rápida

Worker sano: `http://127.0.0.1:37777`. Si instalas/reparas, usa un path Windows normal, no `\\wsl.localhost\...`.

**PowerShell (Windows):**

```powershell
cd $env:USERPROFILE
npx claude-mem doctor
```

**WSL/zsh (prompt `Stream%`):** `$env:USERPROFILE` no existe. Tras instalar claude-mem, **reinicia Cursor** (o cierra WSL) para que el PATH coja `...\claude-mem\bin`. Luego:

```bash
cd /mnt/c/Users/pivit
npx claude-mem doctor
```

Si doctor sigue diciendo que el launcher no está en PATH sin reiniciar:

```bash
export PATH="/mnt/c/Users/pivit/AppData/Local/claude-mem/bin:$PATH"
cd /mnt/c/Users/pivit
npx claude-mem doctor
```
