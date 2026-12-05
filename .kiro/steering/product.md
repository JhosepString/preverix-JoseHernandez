---
inclusion: always
---

# Producto: PREVERIX (PMV)

## Qué es
PREVERIX es un motor de inteligencia comercial B2B. Recibe dos datos de entrada —lo que vende un proveedor y el cliente corporativo al que quiere venderle— y los convierte en un **expediente vivo**: un mapa de cargos y funciones respaldado por evidencia, una ruta de ingreso y acciones concretas hasta la primera solicitud de cotización (RFQ). Lema: «Mejor prever que corregir».

Trabaja con cinco verbos: **Descubrir** (organización, sedes, áreas y cargos), **Verificar** (cada dato por separado: origen, quién lo afirma, vigencia), **Auditar** (lo planificado frente a lo investigado, declarando vacíos), **Orientar** (a quién acudir, por qué canal, separando pertinencia comercial de confianza en la evidencia) y **Actuar** (registrar acciones, respuestas e hitos).

## Caso único del PMV
| Campo | Valor |
|---|---|
| Sector | Minería |
| Cliente objetivo | Minera Las Bambas (Perú), corporativo y operaciones |
| Oferta del proveedor | Rejillas, plataformas y tuberías de plástico reforzado con fibra de vidrio (FRP / PRFV) |
| Relación actual | Nunca le ha vendido |
| Área de interés | Logística, compras, abastecimiento, contratos, materiales y almacenes |
| Ruta | R00 «Conocer la organización» y luego R01 «Conseguir mi primera cotización» |
| Hito de éxito | R00: cargo o canal pertinente identificado con evidencia. R01: primera RFQ recibida por vía oficial |
| Idiomas de búsqueda | Español e inglés |
| Profundidad | Estándar (3 familias × 3 niveles) |
| Modo | Desde cero |
| Formato del reporte | PDF |

## Usuario
El **ejecutivo comercial del proveedor** de FRP. No es técnico en IA: necesita ver qué dato está respaldado, por qué fuente y con qué vigencia, y qué paso dar después.

## Qué cuenta como éxito
- R00: al menos un cargo o canal pertinente respaldado por una fuente oficial y fechada.
- R01: primera solicitud de cotización recibida por la vía oficial del cliente.
- **No** cuenta: una lista de nombres, enviar mensajes, registrarse como proveedor sin más, ni cerrar una venta (no depende del proveedor).

## Los seis componentes del PMV (alcance comprometido)
1. **Ficha de expediente**: un expediente (Las Bambas); crear, ver y editar cliente, oferta, ruta, objetivo, hito y las tres decisiones (profundidad, modo, formato).
2. **Base de evidencias**: organización, sede, cargo, persona, vínculo, afirmación y fuente como entidades separadas; las correcciones crean versiones, no sobrescriben.
3. **Directorio y mapa**: tabla familia × nivel con el estado de evidencia y la vigencia de cada dato, con filtro por estado.
4. **Extractor con IA**: el usuario pega el texto de una fuente; Gemini devuelve afirmaciones en JSON con esquema fijo; el usuario aprueba cada una antes de guardarla.
5. **Auditor**: compara las nueve celdas de la matriz con lo registrado y lista celdas vacías, sin fuente o con vigencia pendiente.
6. **Agente estratega**: propone el plan R01 (paso, cargo, canal, pertinencia, confianza y evidencia) leyendo los datos por el servidor MCP, y lo exporta en PDF.

## Fuera de alcance (no especificar ni construir)
| Exclusión | Razón |
|---|---|
| Varios clientes o cuentas | Regla del reto (Documento 1, 2.7) |
| Búsqueda automática masiva en internet, carga masiva de fuentes | Regla del reto y tiempo (seis días) |
| Lectura de URL, PDF o redes sociales por el sistema; extracción de LinkedIn | Regla del reto (2.7 y 2.8) y riesgo de inyección |
| Organigrama gráfico interactivo | Tiempo: la tabla familia × nivel ya muestra estado y vigencia |
| Reverificación automática periódica de vigencia | Tiempo: se revisa manualmente con la fecha de consulta |
| Generación o envío de correos y mensajes; contactar a la empresa | Regla del reto (2.7 y 2.8) |
| Pagos | Regla del reto (2.7) |

## Matriz de investigación (decisión del D0)
Familias: compras de bienes; materiales y almacenes; usuario técnico (mantenimiento o planta). Niveles: gerencia; jefatura o superintendencia; profesional. Celdas críticas: compras de bienes · profesional; materiales y almacenes · jefatura; usuario técnico · jefatura.
