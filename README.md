# PREVERIX · Especificación del PMV

**Alumno:** Hernández Hernández José Antonio · **Curso:** Inteligencia Artificial (ISES240605) · Ingeniería de Sistemas · Universidad Nacional de Cañete · 2026-II
**Docente:** Dra. Amanda Durán Carhuamaca

## Integrantes
| Integrante | Responsable de |
|---|---|
| Hernández Hernández José Antonio | Steering, requirements.md, design.md, ADR y validación; base de datos, semilla y aplicación PHP (Día 3) |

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
| Esquema de la base de datos | [database/schema.sql](database/schema.sql) |
| Datos semilla | [database/seed.sql](database/seed.sql) |
| Bitácora del Día 3 | [docs/bitacora-dia3.md](docs/bitacora-dia3.md) |

## Instalación (Día 3)
**Requisitos:** Laragon con PHP 8.3, Apache en el puerto 81 y MySQL 8.4 en el 3307.

1. Clonar el repositorio en `C:\laragon\www`, de modo que quede en `C:\laragon\www\preverix-JoseHernandez`.
2. Iniciar Laragon, con Apache en el puerto **81** y MySQL en el **3307**.
3. En phpMyAdmin, importar primero `database/schema.sql`, que crea la base `preverix`, y luego `database/seed.sql`. `schema.sql` borra y recrea las tablas; `seed.sql` se importa una sola vez, siempre después de `schema.sql` (si se repite, reimportar ambos).
4. Copiar `app/config.example.php` como `app/config.php` y completar las credenciales de MySQL (`DB_USER`, `DB_PASS`). `app/config.php` está en `.gitignore` y no se sube al repositorio.
5. Abrir <http://localhost:81/preverix-JoseHernandez/app/public/>.

## Pantallas
Todas las rutas se abren sobre `http://localhost:81/preverix-JoseHernandez/app/public/`.

| Pantalla | Ruta |
|---|---|
| P1 · Ficha de expediente | `?r=expediente` |
| P2 · Directorio | `?r=directorio` |
| P3 · Detalle con evidencia | `?r=detalle&tipo=cargo&id=1` |
| P4 · Registrar o corregir afirmación | `?r=afirmacion` |

## Pruebas en vivo (V1–V5)
| Prueba | Qué se hace | Qué debe verse |
|---|---|---|
| V1 | En P4 (`?r=afirmacion`), elegir sujeto, atributo, valor y cita, **sin fuente**, y guardar. Luego, en phpMyAdmin: `INSERT INTO afirmacion (fuente_id,sujeto_tipo,sujeto_id,atributo,valor,cita_textual,estado_evidencia,vigencia) VALUES (NULL,'cargo',2,'canal','x','x','reportado_tercero','vigente');` | El formulario muestra «La afirmación no se guardó por carecer de fuente» y la base devuelve #1048. `SELECT COUNT(*) FROM afirmacion;` da el mismo número antes y después: el directorio no cambia |
| V2 | Abrir `?r=detalle&tipo=cargo&id=1` | Título original «Procurement Manager», idioma «en» y traducción «Gerente de Compras» en campos distintos |
| V3 | Abrir `?r=directorio&estado%5B%5D=sugerido_preverix` | Cargos «Sin titular» (DEMO-C02, DEMO-C04, DEMO-C10) y la persona DEMO-008 «Sin cargo conocido», sin errores |
| V4 | En P3 (`?r=detalle&tipo=cargo&id=1`), pulsar «Corregir» en una afirmación vigente, cambiar el valor y guardar | Se crea una versión nueva: la versión 2 aparece como vigente y la versión 1 como histórica |
| V5 | Abrir `?r=directorio&estado%5B%5D=confirmado_cliente&estado%5B%5D=sugerido_preverix` | «Confirmado por el cliente» (organización, fuente oficial) junto a «Sugerido por PREVERIX» (borde punteado), que se distinguen a simple vista; los registros simulados llevan la etiqueta «Simulado» |

## Datos
Los registros con código DEMO- son simulados. Los únicos datos reales son los de Minera Las Bambas S.A., con sus fuentes oficiales de lasbambas.com. No hay correos ni teléfonos.

## Seguridad
El repositorio no contiene claves. La configuración está en `app/config.php` (ignorado por Git), que se crea copiando `app/config.example.php`; no hay `.env` (E4/E7). Nunca se suben credenciales ni la clave de Gemini.