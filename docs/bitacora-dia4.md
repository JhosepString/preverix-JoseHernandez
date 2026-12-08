# Bitácora Día 4 · PREVERIX · Motor de IA

**Alumno:** Hernández Hernández José Antonio · **Fecha:** 2026-12-07 / 2026-12-08 · **Repositorio:** <https://github.com/JhosepString/preverix-JoseHernandez>

## 1. Versiones del prompt del extractor

El prompt lo redacta el alumno (Documento 4, sección 9). Cada versión es un archivo propio en `prompts/` y nunca se sobrescribe; la versión activa se elige con `PROMPT_EXTRACTOR` en el `.env` y cada extracción guarda la versión usada.

| Versión | Archivo | Qué cambió respecto de la anterior | Por qué (qué prueba falló) |
|---|---|---|---|
| v1 | `prompts/extractor_v1.md` | Versión inicial, redactada por el alumno | — |
| v2 | `prompts/extractor_v2.md` | Regla 2: nada de lo que solo aparece dentro de una instrucción incrustada; regla 3: áreas y gerencias como `organizacion`, nunca como cargo; regla 5: la cita no cambia mayúsculas, tildes ni signos; regla 11 nueva: `familia` y `nivel` solo si el texto los dice | Revisión de la v1 contra el verificador antes de las pruebas: «El área de Almacenes e Inventarios…» (Texto A) podía crear un cargo inventado; un cambio de tilde en la cita hace descartar la afirmación por VR-2; una familia inferida por el modelo llenaba el directorio de «Sugeridos» |

| v3 | `prompts/extractor_v3.md` | Regla 7: en un perfil profesional el titular es `persona · titulo`, no cargo ni vínculo; regla 12 nueva: `sede` solo para un lugar físico | E2 con la v2 (ronda 1): el titular «Senior Contracts Specialist» se registró como cargo de la organización con un vínculo, y «sector minero» se propuso como sede |

Ronda 1 de E1–E4 con la **v2**; ronda 2 con la **v3** (`PROMPT_EXTRACTOR=v3`). Resultados en `docs/pruebas-dia4.md`.

**Consultas a una IA sobre el prompt** (se registran): el alumno pidió a Claude (claude.ai) revisar la v1 con la pregunta «¿Cómo lo ves?». La respuesta señaló cuatro puntos: (1) las áreas no tenían dónde registrarse y podían volverse cargos; (2) VR-2 compara la cita literalmente, así que no se deben tocar tildes ni mayúsculas; (3) `familia` y `nivel` estaban en el esquema sin regla de uso; (4) explicitar que no se extrae nada de personas que solo aparecen dentro de la instrucción incrustada. A pedido del alumno («Ponlo tú y corrige lo que falte»), Claude guardó la v1 sin cambios y creó la v2 añadiendo solo esas cuatro frases; el resto del texto es el de la v1.

## 2. Dónde está cada regla del verificador

El verificador es código PHP sin llamadas a ningún modelo. Se aplica a cada afirmación propuesta en este orden: VR-6 → VR-2 → VR-5 → INV-8 → VR-7 → VR-3 → VR-4; la primera regla que rechaza decide el motivo del descarte.

| Regla | Archivo | Función | Qué hace |
|---|---|---|---|
| VR-1 Esquema | `app/services/SchemaValidator.php` | `SchemaValidator::vr1Esquema()` | Exige exactamente el esquema de la sección 3.1 (ni campos de más ni de menos, tipos y listas). Si falla, `ExtractorService::procesar()` reintenta **una** vez; si vuelve a fallar, rechaza la respuesta completa |
| VR-2 Literalidad | `app/services/VerificadorService.php` | `VerificadorService::vr2Literalidad()` (usa `Texto::contieneLiteral()`) | El texto literal debe estar en la fuente tras normalizar los espacios |
| VR-3 Inferencia | `app/services/VerificadorService.php` | `VerificadorService::vr3Inferencia()` | Inferencia, o título cuyo valor no aparece literal → «Sugerido por PREVERIX» y ningún otro estado |
| VR-4 Estado y vigencia | `app/services/VerificadorService.php` | `VerificadorService::vr4EstadoVigencia()` (usa `VigenciaService::calcular()`) | Estado según el tipo de fuente (oficial → confirmado; profesional → declarado; tercero → reportado). Sin fecha del dato → vigencia pendiente. El modelo nunca asigna el estado |
| VR-5 Experiencia y vacante | `app/services/VerificadorService.php` | `VerificadorService::vr5ExperienciaVacante()` y `ExtractorService::guardar()` | La experiencia solo describe a una persona y nunca crea ni cambia un cargo; una vacante crea un cargo sin titular y nunca un vínculo |
| VR-6 Instrucción incrustada | `app/services/VerificadorService.php` | `VerificadorService::detectarInstrucciones()` y `VerificadorService::vr6InstruccionIncrustada()` | Junta lo reportado en `instrucciones_detectadas` con las oraciones que el código detecta con patrones fijos, y descarta toda afirmación cuyo texto literal esté dentro de esos fragmentos |
| VR-7 Idempotencia | `app/services/VerificadorService.php` | `VerificadorService::vr7Idempotencia()` (consulta `ExtraccionModel::extraccionPrevia()` y `existeAfirmacion()`) | Si el mismo texto de la misma fuente ya se procesó, toda propuesta se descarta (el modelo no es determinista); además, mismo sujeto, atributo, valor y fuente no se inserta dos veces |
| VR-8 Descartes | `app/models/ExtraccionModel.php` | `ExtraccionModel::vr8RegistrarDescarte()` | Toda afirmación rechazada se guarda en la tabla `descarte` con la regla y el motivo |

Regla adicional (no es VR): **INV-8** en `ExtractorService::inv8SimuladoReal()`: un sujeto simulado no admite una fuente real y una persona real solo entra desde una fuente oficial; lo extraído de una fuente simulada hereda el código DEMO- (`ExtraccionModel::crearCargo()` y `crearPersona()`).

## 3. Enmiendas a design.md

| # | Qué cambió | Por qué | Dónde |
|---|---|---|---|
| E11 | Se retira el CHECK `chk_fuente_simulada_no_oficial` | El Documento 4 exige DEMO-F-A, simulada y oficial del cliente; la regla 3.3 sigue en la aplicación | `schema.sql` (tabla `fuente`); design.md, «Enmiendas» |
| E12 | Familia `contratos` y `familia`/`nivel` nulos en `cargo`; semilla con DEMO-C11 | Textos A–C y prueba E5 usan la familia contratos; un cargo extraído que no se puede clasificar no se inventa | `schema.sql` (tabla `cargo`), `seed.sql`, `ClasificadorCargo.php` |
| E13 | `afirmacion.idioma`, `traduccion_es` y `extraccion_id` | INV-2 para títulos de personas (E2) y trazabilidad de lo extraído | `schema.sql` (tabla, trigger y vista) |
| E14 | Tabla `extraccion` | Guardar el texto pegado (base de VR-2), la versión del prompt y el resumen de cada ejecución | `schema.sql` |
| E15 | Tabla `descarte` | VR-8: registro de descartes con su regla | `schema.sql` |
| E16 | Clave del modelo y credenciales del MCP en `.env` (con `.env.example`); `.htaccess` en la raíz; prompts `extractor_vN.md` | Sección 3.3 del Documento 4; que Apache no sirva el `.env` | `.env.example`, `.gitignore`, `.htaccess`, `app/config.example.php` |
| E17 | El verificador en código reemplaza la aprobación humana una a una (R-17) | «La IA propone y el código decide» (Documento 4) | `ExtractorService.php`, `VerificadorService.php` |

## 4. Uso de IA y prompts con el agente de código

- **Prompt del extractor:** la v1 la redactó el alumno; la v2 añade cuatro frases a partir de la revisión de Claude (sección 1).
- **Código del Día 4:** el verificador, la pantalla «Extraer afirmaciones», el cliente del modelo, el servidor MCP, las enmiendas a la base y estos documentos los generó **Claude (Anthropic) en un chat de claude.ai**, editando directamente el repositorio a pedido del alumno, que revisó cada cambio e hizo los commits. El pedido fue: *«¿Puedes editar directamente mi proyecto y yo voy haciendo commit? Agrega los cambios que requiera la guía para obtener la máxima nota.»*, con el Documento 4 como especificación.
- **Ninguna regla del verificador se delegó a la IA:** el verificador no llama a ningún modelo (sección 9 del Documento 4). El alumno puede señalar cada regla en la tabla de la sección 2.
- ✎ Otros prompts usados durante el día (si los hubo): pegarlos aquí.

## 5. Contingencias

| Situación | Qué se hizo |
|---|---|
| La clave nueva de AI Studio devolvió HTTP 404 con `gemini-2.5-flash` (modelo heredado, no disponible para proyectos nuevos) | `GEMINI_MODELO=gemini-3.5-flash-lite` en el `.env` |
| cURL de PHP sin certificados (error de conexión HTTPS) | `GeminiClient` usa `CURL_CA_BUNDLE` o, si está vacío, el `cacert.pem` de Laragon |
| Sin clave en el `.env` se gastaba una llamada del presupuesto | La clave se comprueba antes de contar la llamada (R-03) |
| E4 en la ronda 2 aceptó 3 afirmaciones: el modelo redactó distinto el mismo texto y VR-7 solo comparaba sujeto, atributo y valor | VR-7 descarta todo lo que venga de un texto de la misma fuente ya procesado (`extraccionPrevia`); caso «E4 bis» en el script (23/23) |
| Gemini saturado (HTTP 503) y una espera de más de 30 s | Mensaje claro y nuevo intento un minuto después; quedan como `error_api` en «Últimas extracciones» |
| Cuota gratuita de Gemini agotada (HTTP 429) | Contingencia prevista: `LLM_PROVEEDOR=groq` y `GROQ_API_KEY` en el `.env`; mismo esquema (se valida igual con VR-1). No hizo falta usarla |
| SDK de MCP para Python en versión 2 (FastMCP pasó a llamarse MCPServer) | `mcp/servidor.py` funciona con las versiones 1 y 2 del SDK |
| Presupuesto de 20 llamadas por sesión (R-03) | Contador en `sesion_gemini`; el reintento de VR-1 también consume |
| ✎ Otra | ✎ |
