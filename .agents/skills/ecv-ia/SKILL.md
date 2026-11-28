---
name: ecv-ia
description: "Usar para autoevaluación cardiovascular, puntuación, ollama y asistente ecv en ECV backend."
---

# Autoevaluación cardiovascular, puntuación, Ollama y Asistente ECV

1. Consultar las secciones pertinentes de `docs/ecv-modulos.md` desde la raíz del repositorio y las instrucciones AGENTS.md.
2. Localizar implementación real y distinguir diferencias del diseño histórico.
3. Revisar algoritmo existente y probar límites de puntuación con casos sintéticos; no modificar pesos sin aprobación. Separar salida determinista de texto IA. Validar indisponibilidad, timeout, salida vacía y entradas adversarias; usar mocks HTTP en backend. Mantener avisos de urgencia y no diagnóstico visibles, incluso con texto colapsado. En frontend renderizar texto seguro, gestionar carga, reintento y tarjetas expansibles. No atribuir escala clínica ni exactitud no probada.
4. Aplicar solo cambios autorizados y registrar hallazgos, pruebas y pendientes.
