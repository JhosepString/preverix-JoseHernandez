# PREVERIX · Especificación del PMV

**Alumno:** Hernández Hernández José Antonio · **Curso:** Inteligencia Artificial (ISES240605) · Ingeniería de Sistemas · Universidad Nacional de Cañete · 2026-II
**Docente:** Dra. Amanda Durán Carhuamaca

## Integrantes
| Integrante | Responsable de |
|---|---|
| Hernández Hernández José Antonio | Steering, requirements.md, design.md, ADR y validación |

## Qué es el PMV
PREVERIX ayuda a un proveedor de productos FRP (rejillas, plataformas y tuberías) a entrar a Minera Las Bambas.
Convierte lo que vende el proveedor y el cliente objetivo en un expediente vivo: cargos y canales respaldados por fuentes oficiales.
Cada dato guarda su fuente, su estado de evidencia y su vigencia, y nunca se presenta una inferencia como hecho.
Un extractor con Gemini propone afirmaciones desde textos fuente y un auditor lista los vacíos de la matriz de investigación.
Un agente estratega propone el plan R01 hasta la primera solicitud de cotización y lo exporta en PDF.

**Stack:** PHP 8.3 + MySQL 8.4 sobre Laragon (autorizado por la docente en lugar de XAMPP), HTML/CSS/JS sin frameworks, API de Gemini, servidor MCP en Python (solo lectura), n8n.

## Documentos
| Documento | Enlace |
|---|---|
| Producto (steering) | [.kiro/steering/product.md](.kiro/steering/product.md) |
| Stack técnico (steering) | [.kiro/steering/tech.md](.kiro/steering/tech.md) |
| Estructura y convenciones (steering) | [.kiro/steering/structure.md](.kiro/steering/structure.md) |
| Reglas e invariantes (steering) | [.kiro/steering/reglas-preverix.md](.kiro/steering/reglas-preverix.md) |
| Requisitos | [.kiro/specs/preverix-pmv/requirements.md](.kiro/specs/preverix-pmv/requirements.md) |
| Diseño | [.kiro/specs/preverix-pmv/design.md](.kiro/specs/preverix-pmv/design.md) |
| Tareas | [.kiro/specs/preverix-pmv/tasks.md](.kiro/specs/preverix-pmv/tasks.md) |
| D0 corregido | [docs/D0.pdf](docs/D0.pdf) |
| Validación | [docs/validacion.md](docs/validacion.md) |
| ADR-001 · Dónde se cumple INV-1 | [docs/adr/ADR-001-donde-se-cumple-inv1.md](docs/adr/ADR-001-donde-se-cumple-inv1.md) |
| ADR-002 · Historial sin sobrescritura | [docs/adr/ADR-002-historial-sin-sobrescritura.md](docs/adr/ADR-002-historial-sin-sobrescritura.md) |

## Seguridad
El repositorio no contiene claves. `.env` está en `.gitignore`.