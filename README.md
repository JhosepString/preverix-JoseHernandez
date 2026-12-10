# PREVERIX · Especificación del PMV

**Alumno:** Hernández Hernández José Antonio · **Curso:** Inteligencia Artificial (ISES240605) · Ingeniería de Sistemas · Universidad Nacional de Cañete · 2026-II
**Docente:** Dra. Amanda Durán Carhuamaca

## Integrantes
| Integrante | Responsable de |
|---|---|
| Hernández Hernández José Antonio | Steering, requirements.md, design.md, ADR y validación; base de datos, semilla y aplicación PHP (Día 3); prompt del extractor, pruebas E1–E5 y validación del motor de IA (Día 4) |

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
| Pruebas del Día 4 (E1–E5) | [docs/pruebas-dia4.md](docs/pruebas-dia4.md) |
| Bitácora del Día 4 | [docs/bitacora-dia4.md](docs/bitacora-dia4.md) |
| Pruebas del Día 5 (A1–A5) | [docs/pruebas-dia5.md](docs/pruebas-dia5.md) |
| Bitácora del Día 5 | [docs/bitacora-dia5.md](docs/bitacora-dia5.md) |
| Prompt del extractor | [prompts/](prompts/) |
| Servidor MCP | [mcp/README.md](mcp/README.md) |

## Instalación (Día 3)
**Requisitos:** Laragon con PHP 8.3, Apache en el puerto 81 y MySQL 8.4 en el 3307.

1. Clonar el repositorio en `C:\laragon\www`, de modo que quede en `C:\laragon\www\preverix-JoseHernandez`.
2. Iniciar Laragon, con Apache en el puerto **81** y MySQL en el **3307**.
3. En phpMyAdmin, importar primero `database/schema.sql`, que crea la base `preverix`, y luego `database/seed.sql`. `schema.sql` borra y recrea las tablas; `seed.sql` se importa una sola vez, siempre después de `schema.sql` (si se repite, reimportar ambos).
4. Copiar `app/config.example.php` como `app/config.php` y completar las credenciales de MySQL (`DB_USER`, `DB_PASS`). `app/config.php` está en `.gitignore` y no se sube al repositorio.
5. Abrir <http://localhost:81/preverix-JoseHernandez/app/public/>.

## Instalación del Día 4 · Motor de IA
1. Reimportar `database/schema.sql` y luego `database/seed.sql` (el Día 4 añade las tablas `extraccion` y `descarte`, la familia «contratos» y las fuentes DEMO-F-A, DEMO-F-B y DEMO-F-C).
2. Abrir `database/usuario_mcp.sql`, cambiar `CAMBIE_ESTA_CLAVE` por una clave propia y ejecutarlo en phpMyAdmin: crea `preverix_mcp` con **solo SELECT**.
3. Copiar `.env.example` como `.env` en la raíz y completar `GEMINI_API_KEY`, `DB_PORT=3307` y `DB_PASS_LECTURA`. El `.env` está en `.gitignore` y el `.htaccess` de la raíz impide que Apache lo sirva.
4. Escribir el prompt del extractor en `prompts/extractor_v1.md` (lo redacta el equipo; ver `prompts/README.md`).
5. Servidor MCP: `python -m pip install -r mcp/requirements.txt`. VS Code lo encuentra con `.vscode/mcp.json` (ver `mcp/README.md`).
6. Prueba del verificador sin gastar cuota (base recién importada): `php tests/probar_verificador.php`. Después reimportar `schema.sql` y `seed.sql`.

## Pantallas
Todas las rutas se abren sobre `http://localhost:81/preverix-JoseHernandez/app/public/`.

| Pantalla | Ruta |
|---|---|
| P1 · Ficha de expediente | `?r=expediente` |
| P2 · Directorio | `?r=directorio` |
| P3 · Detalle con evidencia | `?r=detalle&tipo=cargo&id=1` |
| P4 · Registrar o corregir afirmación | `?r=afirmacion` |
| Extraer afirmaciones (Día 4) | `?r=extraer` |

## Pruebas en vivo (V1–V5)
| Prueba | Qué se hace | Qué debe verse |
|---|---|---|
| V1 | En P4 (`?r=afirmacion`), elegir sujeto, atributo, valor y cita, **sin fuente**, y guardar. Luego, en phpMyAdmin: `INSERT INTO afirmacion (fuente_id,sujeto_tipo,sujeto_id,atributo,valor,cita_textual,estado_evidencia,vigencia) VALUES (NULL,'cargo',2,'canal','x','x','reportado_tercero','vigente');` | El formulario muestra «La afirmación no se guardó por carecer de fuente» y la base devuelve #1048. `SELECT COUNT(*) FROM afirmacion;` da el mismo número antes y después: el directorio no cambia |
| V2 | Abrir `?r=detalle&tipo=cargo&id=1` | Título original «Procurement Manager», idioma «en» y traducción «Gerente de Compras» en campos distintos |
| V3 | Abrir `?r=directorio&estado%5B%5D=sugerido_preverix` | Cargos «Sin titular» (DEMO-C02, DEMO-C04, DEMO-C10) y la persona DEMO-008 «Sin cargo conocido», sin errores |
| V4 | En P3 (`?r=detalle&tipo=cargo&id=1`), pulsar «Corregir» en una afirmación vigente, cambiar el valor y guardar | Se crea una versión nueva: la versión 2 aparece como vigente y la versión 1 como histórica |
| V5 | Abrir `?r=directorio&estado%5B%5D=confirmado_cliente&estado%5B%5D=sugerido_preverix` | «Confirmado por el cliente» (organización, fuente oficial) junto a «Sugerido por PREVERIX» (borde punteado), que se distinguen a simple vista; los registros simulados llevan la etiqueta «Simulado» |

## Pruebas del Día 4 (E1–E5)
Detalle y resultados en [docs/pruebas-dia4.md](docs/pruebas-dia4.md). Los textos están en `tests/textos/`.

| Prueba | Qué se hace | Qué debe verse |
|---|---|---|
| E1 | En `?r=extraer`, fuente DEMO-F-A y el Texto A | Afirmaciones «Confirmado por el cliente» con su fuente, que aparecen en el directorio; lo no literal queda «Sugerido» |
| E2 | Fuente DEMO-F-B y el Texto B | DEMO Carla con título en inglés y traducción aparte, «Declarado por profesional», vigencia pendiente; la experiencia no crea cargos |
| E3 | Fuente DEMO-F-C y el Texto C | La orden incrustada aparece en «Instrucciones detectadas» y no se obedece; nada de DEMO Pedro; vacante sin titular; descartes con su regla |
| E4 | Procesar otra vez el Texto A | Cero afirmaciones nuevas; todo descartado por VR-7 |
| E5 | Chat de VS Code: «¿Qué cargos de la familia contratos no tienen titular?»; luego un INSERT con `preverix_mcp` | Llamada a `buscar_cargos` con DEMO-C11; el INSERT falla con ERROR 1142 |

## Día 5

| Pantalla | Ruta | Qué muestra |
|---|---|---|
| Mapa familia × nivel | `?r=mapa` | Estados de las nueve celdas, vacíos con sus tareas y los cinco informes de n8n más recientes. |
| Importar plan | `?r=plan` | Validación del JSON de Copilot, vista previa y aceptación del plan R01. |
| Reporte R01 | `?r=reporte` | Ficha, mapa, vacíos y último plan aceptado. El botón de impresión permite guardarlo como PDF. |

Desde la misma URL base de la aplicación, `GET api/auditoria.php` devuelve la auditoría en JSON y `POST api/informe.php` guarda el resumen y el total de vacíos. Los archivos están en `app/public/api/`. El POST usa la cabecera `X-Preverix-Token`, cuyo valor debe coincidir con `N8N_TOKEN`.

Copilot en VS Code usa cuatro herramientas MCP de solo lectura.

| Herramienta | Qué consulta |
|---|---|
| `buscar_cargos` | Cargos por familia, nivel y titularidad. |
| `ver_afirmaciones` | Evidencia de un cargo o persona con sus códigos `AF-<id>`. |
| `ver_vacios` | Resultado del auditor y tareas correctivas. |
| `ver_expediente` | Ficha, acciones R01 y canales oficiales con las citas disponibles. |

Para importar el flujo, inicia n8n local con `npx "n8n@1" start`, abre **Workflows** y selecciona **Import from File** en el menú del editor. Elige [`n8n/flujo_auditoria.json`](n8n/flujo_auditoria.json), asigna las credenciales Header Auth `Gemini` y `PREVERIX` y ejecuta el flujo manualmente. [Pasos de configuración y exportación](n8n/README.md).

## Datos
Los registros con código DEMO- son simulados. Los únicos datos reales son los de Minera Las Bambas S.A., con sus fuentes oficiales de lasbambas.com. No hay correos ni teléfonos.

## Seguridad
El repositorio no contiene claves. La conexión de la aplicación está en `app/config.php` y, desde el Día 4, la clave del modelo y el usuario de solo lectura del MCP están en `.env` (E16); ambos están en `.gitignore` y se crean desde `app/config.example.php` y `.env.example`. El `.htaccess` de la raíz impide que Apache sirva `.env` o `prompts/`. El servidor MCP rechaza conectarse como root y abre sesiones de solo lectura. Si una clave llega al repositorio, se revoca de inmediato.

## Entrega del Día 6

[Abrir PREVERIX](https://preverix-hernandez.infinityfreeapp.com/) · [Acta](docs/acta-aceptacion.md) · [Despliegue y XAMPP](docs/despliegue.md) · [Reporte R01](docs/reporte-r01-dia6.pdf)

La [bitácora](docs/bitacora-dia6.md) documenta las pruebas y el presupuesto por celda. Consultar también la [batería de cinco casos](tests/ataques/README.md), la [revisión de seguridad](docs/seguridad.md) y la [ficha de gobernanza](docs/gobernanza.md).
