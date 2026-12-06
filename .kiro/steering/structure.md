---
inclusion: always
---

# Estructura y convenciones

## Carpetas del proyecto
El repositorio vive en `C:\laragon\www\preverix-JoseHernandez`, de modo que Laragon lo sirve en `http://localhost:81/preverix-JoseHernandez/app/public/`.

```
preverix-JoseHernandez/
├─ README.md
├─ .gitignore
├─ .kiro/
│  ├─ steering/              # product.md, tech.md, structure.md, reglas-preverix.md
│  └─ specs/preverix-pmv/    # requirements.md, design.md, tasks.md
├─ docs/
│  ├─ D0.pdf
│  ├─ validacion.md
│  └─ adr/                   # ADR-NNN-tema.md
├─ app/                      # aplicación PHP (desde el Día 3)
│  ├─ config.example.php     # MySQL, BASE_URL y GEMINI_API_KEY sin valores reales (versionado)
│  ├─ config.php             # configuración real (en .gitignore, no se sube)
│  ├─ public/                # index.php, css/, js/  (punto de entrada web)
│  ├─ controllers/
│  ├─ models/
│  ├─ views/
│  └─ services/              # GeminiClient.php, Extractor.php, Auditor.php
├─ database/
│  ├─ schema.sql             # tablas, restricciones y triggers
│  └─ seed.sql               # datos semilla: organización y 3 fuentes oficiales reales; lo demás DEMO-
├─ mcp/                      # servidor MCP en Python, solo lectura (Día 4)
├─ n8n/                      # flujos exportados en JSON (Día 5)
└─ prompts/                  # biblioteca de instrucciones versionada (Día 4)
```

## Convenciones de nombres
| Elemento | Convención | Ejemplo |
|---|---|---|
| Tablas MySQL | `snake_case`, singular, en español | `afirmacion`, `celda_matriz` |
| Clave primaria | `id` (INT AUTO_INCREMENT) | `cargo.id` |
| Clave foránea | `<tabla>_id` | `afirmacion.fuente_id` |
| Campos | `snake_case` en español | `titulo_original`, `fecha_consulta` |
| Booleanos | prefijo `es_` o `tiene_` | `es_historico`, `es_simulada` |
| Fechas | prefijo `fecha_` | `fecha_dato` |
| Clases PHP | `PascalCase` | `AfirmacionModel`, `ExtractorService` |
| Archivos PHP de vista | `snake_case.php` | `directorio.php` |
| Funciones y variables PHP/JS | `camelCase` | `guardarAfirmacion()` |
| Identificadores de requisito | `R-NN` estable, nunca se renumera | `R-01` |
| Invariantes | `INV-N` | `INV-6` |
| ADR | `ADR-NNN-tema-en-kebab.md` | `ADR-001-donde-se-cumple-inv1.md` |
| Personas simuladas | `DEMO-NNN` | `DEMO-001` |
| Ramas Git | `dia-N-descripcion` | `dia-2-especificacion` |

## Reglas de trabajo
- Cada requisito de `requirements.md` conserva su identificador `R-NN` en `design.md`, `tasks.md` y `docs/validacion.md`.
- Los valores de estados (evidencia, vigencia, acción, investigación) se escriben exactamente igual en la base, el código y los documentos.
