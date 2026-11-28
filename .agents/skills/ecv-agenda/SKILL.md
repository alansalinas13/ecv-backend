---
name: ecv-agenda
description: "Usar para doctores, ciudades, hospitales, horarios, citas y correo en ECV backend."
---

# Doctores, ciudades, hospitales, horarios, citas y correo

1. Consultar las secciones pertinentes de `docs/ecv-modulos.md` desde la raíz del repositorio y las instrucciones AGENTS.md.
2. Localizar implementación real y distinguir diferencias del diseño histórico.
3. Trazar relaciones y flujo desde catálogo hasta cita y notificación. Confirmar nombres, estados, límites horarios, zona horaria y semántica de duplicados. Probar límites, fecha pasada, duplicado, concurrencia si procede, estado y propiedad. Usar Mail::fake o Notification::fake según implementación. Si se propone duración o slots, separar como cambio de alcance. En frontend verificar filtros, selector, estado, errores y datos del paciente solo para autorizados.
4. Aplicar solo cambios autorizados y registrar hallazgos, pruebas y pendientes.
