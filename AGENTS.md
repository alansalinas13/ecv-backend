# AGENTS.md — ECV backend

Proyecto académico de Ingeniería Informática, orientación cardiovascular. Prioridad: conservar lo que funciona, corregir defectos con cambios mínimos y dejar evidencia reproducible.

- El código actual, migraciones, rutas y tests son fuente de verdad sobre implementación; `docs/ecv-modulos.md` describe el diseño histórico, no una auditoría. Si difieren, informar y no restaurar comportamiento antiguo automáticamente. Solicitar aclaración si cambia una regla de negocio.
- Revisar git status y archivos pertinentes antes de editar. No revertir cambios ajenos, reescribir arquitectura, cambiar dependencias principales ni introducir servicios pagos sin autorización. Mantener UTF-8, convenciones existentes y mensajes en español.
- No leer/imprimir secretos innecesarios; nunca versionar .env, tokens, contraseñas SMTP ni datos de pacientes. No ejecutar migrate:fresh, truncate, seeds destructivos, pruebas sobre BD real, commit, push o deploy sin permiso. Usar datos ficticios y entorno aislado.
- Cada cambio debe preservar permisos por rol y propiedad, compatibilidad API y manejo de fallos. La IA no es diagnóstico; no inventar resultados clínicos ni evidencia de tesis.
- Utilizar las skills pertinentes en `.agents/skills/`. Consultar el contrato funcional para cambios de módulo. Usar `$ecv-verificacion` al terminar cambios de código y `$ecv-documentacion` para documentación o evidencia.
- Entregar resumen, archivos cambiados, decisiones, pruebas realmente ejecutadas con resultado, pruebas pendientes y riesgos. Para un cambio cruzado, identificar contrato y coordinación con el otro repositorio; no simular que se editó un repo inaccesible.
- Al preparar contexto para ChatGPT o actualizar la tesis, usar `docs/tesis/09_RESUMEN_PARA_LA_TESIS.md` como punto de entrada. Contrastar los cambios recientes con el código y las verificaciones fechadas.

## Backend
Laravel/PHP, PostgreSQL, Sanctum, SMTP Gmail, Ollama. Entorno histórico Windows/XAMPP; arranque `php artisan serve`. Confirmar versiones en composer.json/lock. Inspeccionar routes/api.php, middleware, modelos, migraciones, controladores, servicios y tests pertinentes. Backend es autoridad de permisos, validación de fechas, estados y puntuación. Evitar N+1, datos privados en serialización y errores internos públicos. Migraciones incrementales y reversibles; no alterar migraciones ya aplicadas sin acuerdo. Verificar `php artisan route:list` y `php artisan test` solo con BD de pruebas confirmada. Mantener contratos existentes. Usar `$ecv-acceso`, `$ecv-agenda`, `$ecv-ia`, `$ecv-foro` según tarea.
