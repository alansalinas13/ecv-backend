---
name: ecv-verificacion
description: "Usar para pruebas, regresiones, build y revisión de cambios en ECV backend."
---

# Pruebas, regresiones, build y revisión de cambios

1. Consultar las secciones pertinentes de `docs/ecv-modulos.md` desde la raíz del repositorio y las instrucciones AGENTS.md.
2. Localizar implementación real y distinguir diferencias del diseño histórico.
3. Inspeccionar diff y scripts disponibles. Elegir pruebas relevantes positivas y negativas, mocks para servicios externos, datos sintéticos. Backend: confirmar aislamiento de BD antes de tests y revisar rutas. Frontend: ejecutar build, lint/test solo si definidos; comprobar manualmente roles y flujos si hay navegador disponible. Registrar comando, salida resumida y resultado real; si no se ejecutó, marcar pendiente y dar pasos reproducibles. No afirmar éxito por mera inspección.
4. Aplicar solo cambios autorizados y registrar hallazgos, pruebas y pendientes.
