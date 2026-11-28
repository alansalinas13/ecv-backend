---
name: ecv-acceso
description: "Usar para autenticación, roles, usuarios y permisos en ECV backend."
---

# Autenticación, roles, usuarios y permisos

1. Consultar las secciones pertinentes de `docs/ecv-modulos.md` desde la raíz del repositorio y las instrucciones AGENTS.md.
2. Localizar implementación real y distinguir diferencias del diseño histórico.
3. Auditar matriz de roles 1/2/3, registro público, propiedad de recursos, cambio de rol y eliminación. Probar invitado, usuario, doctor, admin y acceso a recurso ajeno; verificar 401/403 y ausencia de filtración de datos. En backend aplicar middleware y comprobación de propiedad; en frontend proteger rutas y acciones, sin sustituir backend.
4. Aplicar solo cambios autorizados y registrar hallazgos, pruebas y pendientes.
