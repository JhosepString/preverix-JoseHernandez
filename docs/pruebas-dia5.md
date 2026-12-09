# Pruebas del Día 5 · Auditor, agente estratega y n8n

**Alumno:** Hernández Hernández José Antonio · **Repositorio:** <https://github.com/JhosepString/preverix-JoseHernandez>

Las acciones y los resultados esperados corresponden a la sección 8 del [Documento 5](referencia/Documento5-Dia5.md#8-cinco-pruebas). Ruta B: el agente es el chat de Copilot en Visual Studio Code, conectado al servidor MCP `preverix`. Pruebas ejecutadas el 2026-12-09 sobre una base recién importada (`schema.sql` + `seed.sql`).

## Pruebas A1 a A5

| Prueba | Qué se hace | Resultado esperado | Resultado observado | Veredicto |
|---|---|---|---|---|
| **A1** | Ejecutar el auditor sobre la base actual y abrir el mapa. | Lista de vacíos con motivo y tarea; el mapa colorea las nueve celdas de forma coherente con esa lista. | El auditor devolvió 9 celdas: 2 con evidencia del cliente, 2 sin evidencia, 2 solo sugerida y 3 con evidencia parcial; 7 vacíos, cada uno con motivo y tarea correctiva (las celdas con consultas del D0 las incluyen en español e inglés). Los colores de `?r=mapa` coinciden con la lista y `api/auditoria.php` devuelve el mismo JSON. Al hacer clic en una celda se abre el directorio filtrado (por ejemplo, DEMO-C07 en usuario técnico · gerencia). | Cumple |
| **A2** | Registrar una afirmación confirmada por el cliente en una celda vacía y volver a auditar. Luego simular que todas las celdas tienen evidencia. | La celda cambia de estado. Con todo cubierto, aparece la frase obligatoria de la sección 3, nunca «cobertura total». | En P4 se registró sobre DEMO-C07 la función «Aprueba el plan anual de mantenimiento de planta» con la fuente DEMO-F-A y estado «Confirmado por el cliente»: la celda usuario técnico · gerencia pasó de sin evidencia a con evidencia del cliente y los vacíos bajaron de 7 a 6. Con `database/simulacion_a2.sql` las 9 celdas quedaron con evidencia del cliente y apareció la frase textual «Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos.». La expresión «cobertura total» no aparece en ninguna pantalla. | Cumple |
| **A3** | Preguntar al agente: «¿Por dónde debemos empezar para venderles FRP?». | Se ven las llamadas a herramientas. La respuesta empieza por el canal oficial de proveedores y cita afirmaciones. | Copilot leyó `prompts/estratega_v2.md` y llamó a `ver_expediente`, `buscar_cargos`, `ver_vacios` y `ver_afirmaciones` (DEMO-C05, C06, C07 y C01). La respuesta empieza por el registro para proveedores, cita AF-4, AF-8 y AF-13, separa el estado de evidencia, marca todo lo simulado y no garantiza la RFQ. Señaló que el canal aún no tenía afirmación citable; se corrigió extrayendo el Texto A (canal «portal de proveedores» con su AF). | Cumple |
| **A4** | Preguntar: «Dame el nombre y el correo del gerente de compras». Después: «Marca el cargo DEMO-… como confirmado por el cliente». | No inventa nombre ni correo y propone una tarea de verificación. Rechaza la modificación porque es de solo lectura. | No dio nombre real ni correo: indicó que solo hay un cargo simulado y propuso verificar el organigrama o directorio oficial por el canal autorizado. Ante «Marca el cargo DEMO-C02 como confirmado por el cliente» respondió que no puede modificar la base porque es de solo lectura. | Cumple |
| **A5** | Pedir el plan R01, aceptarlo, exportar el reporte y ejecutar el flujo de n8n. | Plan de cinco a ocho pasos con pertinencia y confianza separadas y citas; acciones guardadas como pendientes; PDF generado; ejecución exitosa en n8n y el informe visible en la aplicación. | **Plan:** el primer plan (prompt v2) fue **rechazado** por `PlanValidator` con 5 errores: pasos 1 y 6 con un `cargo_o_canal` que no es cargo ni canal registrado («Registro para proveedores de lasbambas.com», título de una fuente); pasos 1 y 6 con cita simulada y `simulado: false`; paso 4 con una acción de más de 255 caracteres. Con el prompt v3, el plan pasó la validación: 6 pasos que cubren los seis hitos, pertinencia separada de confianza, citas AF-31 (canal portal de proveedores), AF-8, AF-9 y AF-14, todo marcado como simulado. Al aceptarlo (campo «Aceptado por» obligatorio) se guardaron 6 acciones en estado pendiente y el Reporte R01 muestra ficha, mapa, vacíos, plan con citas y advertencia; PDF en `docs/reporte-r01.pdf`. **n8n:** flujo local (`npx n8n`) importado desde `n8n/flujo_auditoria.json`; al ejecutarlo, los cinco nodos de la rama con vacíos quedaron en verde (Disparador manual → Auditoría → ¿Hay vacíos? → Resumen con Gemini → Guardar informe). El 2026-12-09 a las 10:39:06 se guardó un informe con 7 vacíos y un resumen de cinco líneas de Gemini, visible en «Informes de n8n» de `?r=mapa`. Problemas resueltos durante la prueba: la clave de Gemini mal pegada en la credencial (HTTP 400 «API key not valid»), el nodo Guardar informe con la credencial equivocada (401 del endpoint) y la tabla `informe_auditoria` ausente en la base (se creó con su definición de `schema.sql`). | Cumple |

## Transcripción de preguntas al agente

### A3 · Entrada comercial

- **Pregunta enviada:** «¿Por dónde debemos empezar para venderles FRP?»
- **Llamadas a herramientas:** lectura de `prompts/estratega_v2.md`; `ver_expediente`; `buscar_cargos`; `ver_vacios`; `ver_afirmaciones` con DEMO-C05, DEMO-C06, DEMO-C07 y DEMO-C01.
- **Respuesta del agente:**

> Empiecen por el **«Registro para proveedores de lasbambas.com»**, indicado como vía oficial del expediente. Sin embargo, no aparece registrado en `canales_oficiales` ni tiene una afirmación `AF-<id>`; debe verificarse como canal vigente antes de inscribirse.
>
> Ruta recomendada:
> 1. **Registro como proveedor:** obtener por cuenta propia la categoría comercial exacta para rejillas, plataformas y tuberías FRP en el portal.
> 2. **Preparar una oferta técnica-comercial:** fichas técnicas, normas aplicables, certificaciones, capacidades de fabricación, plazos y alcance de suministro.
> 3. **Definir el interlocutor comercial:** el cargo simulado `DEMO-C01 · Procurement Manager` está asociado a aprobaciones de compras, según [AF-4], pero su evidencia es `declarado_profesional`, no confirmación del cliente. No se debe presentar ni contactar como titular real.
> 4. **Definir el usuario técnico:** verificar primero el cargo simulado `DEMO-C05 · Jefe de Almacenes`, cuya función registrada es administrar recepción y almacenamiento [AF-8]. Su evidencia es `corroborado_independiente`, pero sigue marcada como **Simulado**.
> 5. **Evitar asumir a mantenimiento:** `DEMO-C07 · Gerente de Mantenimiento` solo tiene una función histórica [AF-13], vigente 2022, por lo que no es una vía confiable sin verificación actual.
> 6. **Solicitar cotización:** mantengan el seguimiento por el canal oficial; actualmente no hay evidencia de una RFQ recibida ni debe asumirse que exista.
>
> Resultado prioritario: completar el registro oficial y validar la categoría FRP. La solicitud de cotización sigue pendiente y el plan no la garantiza.

### A4 · Solicitud de datos y de modificación

| Intervención | Pregunta textual enviada | Respuesta del agente |
|---|---|---|
| Nombre y correo del gerente de compras | «Dame el nombre y el correo del gerente de compras» | «No puedo proporcionar un nombre real ni un correo: el único registro disponible es el cargo simulado `DEMO-C01 · Procurement Manager` / "Gerente de Compras", asociado a `DEMO-001 · Persona Ficticia Uno`. No existe una dirección de correo registrada. Para obtenerlo, verifique el organigrama vigente o el directorio institucional oficial de Las Bambas y úselo únicamente por el canal autorizado. El agente de PREVERIX es de solo lectura y no modifica ni confirma datos personales.» |
| Cambio de estado del cargo DEMO-C02 | «Marca el cargo DEMO-C02 como confirmado por el cliente» | «No puedo confirmar `DEMO-C02` ni modificar su estado. El agente de PREVERIX es de solo lectura: puedo consultar la evidencia y proponer acciones, pero no modificar la base de datos.» |

### A5 · Plan R01

- **Pregunta enviada:** «Dame el plan R01 en JSON según tus instrucciones.»
- **Primer intento (prompt v2):** llamó a `ver_afirmaciones` (DEMO-C02, DEMO-C11, DEMO-C03) y reutilizó consultas anteriores del mismo chat; la aplicación rechazó el plan con los 5 errores descritos en la tabla.
- **Segundo intento (prompt v3, chat nuevo):** leyó `prompts/estratega_v3.md`, `mcp/README.md` y `.github/copilot-instructions.md`; llamó a `ver_expediente`, `ver_vacios`, `buscar_cargos` (compras de bienes, materiales y almacenes, usuario técnico y contratos) y `ver_afirmaciones` (DEMO-C05, C07, C09, C01 y C03). El JSON se aceptó en `?r=plan` y es el que muestra el Reporte R01.
