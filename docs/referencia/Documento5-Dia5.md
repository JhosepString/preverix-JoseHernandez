**UNIVERSIDAD NACIONAL DE CAÑETE**

Escuela Profesional de Ingeniería de Sistemas · Inteligencia Artificial
· VI ciclo · 2026-II

**RETO PREVERIX**

Día 5 · Agentes y orquestación

**Documento 5 de 6 · Auditor de vacíos, agente estratega R01 y flujo en
n8n**

Docente: Dra. Amanda Durán Carhuamaca

# 1. Dónde estamos

El Día 4 dejó una base que se alimenta con IA y un servidor MCP que la
deja consultar sin modificarla. Hoy el producto empieza a **orientar**:
un auditor dice qué falta investigar, un agente propone a quién acudir y
por qué canal, y un flujo de n8n repite la auditoría sin intervención
manual. La regla de fondo no cambia: **el agente consulta y propone; la
persona confirma; el código escribe**.

|                           |                                                                                                                                      |
|---------------------------|--------------------------------------------------------------------------------------------------------------------------------------|
| **Insumo**                | La base, el extractor, el verificador y el servidor MCP del Día 4, corregidos con las observaciones recibidas.                       |
| **Producto de hoy**       | Auditor de vacíos, mapa familia × nivel, agente estratega R01 con reporte exportable y flujo de n8n, en el mismo repositorio.        |
| **Publicación en Padlet** | **Una sola:** un video de hasta 4 minutos, grabado en pantalla, con las cinco pruebas de la sección 8.                               |
| **Hora límite**           | **10:00 p. m.** Se califica el último commit anterior a la publicación. Una entrega tardía se califica con un descuento de 2 puntos. |
| **Herramientas**          | PHP y MySQL sobre XAMPP, API de Gemini con llamada a funciones, servidor MCP del Día 4, Visual Studio Code y n8n.                    |

Siguen vigentes las exigencias de la sección 1.1 del Documento 4:
grabación continua sin capturas, push antes de publicar, base importable
en XAMPP y bitácora del día.

# 2. Qué se construye hoy

<table>
<colgroup>
<col style="width: 24%" />
<col style="width: 24%" />
<col style="width: 24%" />
<col style="width: 25%" />
</colgroup>
<tbody>
<tr class="odd">
<td><p><strong>1. Auditor (código)</strong></p>
<p>Compara la matriz de investigación con las afirmaciones y lista los
vacíos.</p></td>
<td><p><strong>2. Mapa</strong></p>
<p>Muestra la matriz familia × nivel coloreada por cobertura.</p></td>
<td><p><strong>3. Agente estratega (IA)</strong></p>
<p>Consulta la base con herramientas de solo lectura y propone el plan
R01.</p></td>
<td><p><strong>4. Flujo n8n</strong></p>
<p>Ejecuta la auditoría, resume los vacíos y guarda el informe.</p></td>
</tr>
</tbody>
</table>

Se agrega al repositorio:

> preverix-equipoN/
>
> ├─ app/ (auditor, mapa, agente y reporte)
>
> ├─ prompts/
>
> │ └─ estratega_v1.md (y las versiones siguientes)
>
> ├─ mcp/servidor.py (con la herramienta ver_vacios)
>
> ├─ n8n/flujo_auditoria.json (flujo exportado)
>
> └─ docs/
>
> ├─ pruebas-dia5.md
>
> └─ bitacora-dia5.md

# 3. El auditor de vacíos

El auditor es **código sin IA**: recorre las nueve celdas de la matriz
y, para cada una, cuenta las afirmaciones registradas y su estado. Su
salida sigue el contrato del design.md del Día 2.

| **Estado de la celda**        | **Regla en código**                                                                                                                      |
|-------------------------------|------------------------------------------------------------------------------------------------------------------------------------------|
| **No aplica**                 | La celda se marcó como no aplicable en la matriz. No genera vacío.                                                                       |
| **Sin evidencia**             | Ninguna afirmación vigente apunta a un cargo de esa familia y ese nivel.                                                                 |
| **Solo sugerida**             | Todas las afirmaciones de la celda están en «Sugerido por PREVERIX» o «Pendiente o en conflicto».                                        |
| **Evidencia parcial**         | Hay al menos una afirmación de tercero o declarada por el profesional, pero ninguna confirmada por el cliente.                           |
| **Con evidencia del cliente** | Hay al menos una afirmación «Confirmado por el cliente» o «Corroborado por fuentes independientes» con vigencia «vigente con evidencia». |

Por cada celda con vacío (sin evidencia, solo sugerida o evidencia
parcial), el auditor devuelve: celda, motivo y una **tarea correctiva**
(por ejemplo, «buscar en el portal de proveedores el área que evalúa
homologaciones»). Las consultas previstas en la matriz del D0 se
incluyen en la tarea.

**Regla de cierre:** el auditor nunca declara cobertura total. Si
ninguna celda tiene vacíos, el resultado dice «Sin vacíos detectados en
las fuentes registradas; esto no prueba que no existan otros cargos».
Esta frase es obligatoria y textual.

## 3.1 El mapa familia × nivel

Una pantalla nueva muestra la matriz de 3 × 3 de la sección F del D0.
Cada celda indica el número de cargos y afirmaciones y se colorea según
el estado del auditor. Al hacer clic en una celda se ve la lista de
cargos con su evidencia (pantalla P3 del Día 3). Los registros simulados
conservan la etiqueta «Simulado».

# 4. El agente estratega R01

El agente responde preguntas sobre el expediente y arma el plan para
conseguir la primera solicitud de cotización. **No escribe en la base**:
solo consulta mediante herramientas de solo lectura y propone. La
persona revisa la propuesta y, si la acepta, la aplicación guarda las
acciones.

## 4.1 Herramientas del agente

| **Herramienta**            | **Qué devuelve**                                                                                 |
|----------------------------|--------------------------------------------------------------------------------------------------|
| **buscar_cargos**          | La del Día 4: cargos por familia, nivel y titularidad, con título original, traducción y estado. |
| **ver_afirmaciones**       | La del Día 4: afirmaciones de un cargo o persona, con estado, vigencia, fuente y fechas.         |
| **ver_vacios (nueva)**     | El resultado del auditor: celdas, estado, motivo y tarea correctiva.                             |
| **ver_expediente (nueva)** | La ficha del caso: cliente, oferta, ruta, objetivo y las seis acciones R01 con su estado.        |

Las cuatro herramientas usan el mismo usuario de base con permiso de
SELECT únicamente. No existe ninguna herramienta que inserte, actualice
o borre.

## 4.2 Dos rutas de construcción (elegir una)

|                                 | **Ruta A · Agente dentro de la aplicación**                                              | **Ruta B · Agente en Visual Studio Code**                                                        |
|---------------------------------|------------------------------------------------------------------------------------------|--------------------------------------------------------------------------------------------------|
| **Dónde vive**                  | Un panel de chat en la aplicación PHP.                                                   | El chat del agente de Visual Studio Code, conectado al servidor MCP.                             |
| **Cómo consulta**               | Llamada a funciones de Gemini; cada función ejecuta una consulta de solo lectura en PHP. | Las cuatro herramientas del servidor MCP (se agregan ver_vacios y ver_expediente a servidor.py). |
| **Cómo llega el plan a la app** | La respuesta en JSON se muestra como propuesta con un botón «Aceptar plan».              | El agente entrega el plan en JSON; la persona lo pega en la pantalla «Importar plan».            |
| **Recomendada para**            | Quien ya tiene estable la llamada a Gemini del Día 4.                                    | Quien tiene estable el servidor MCP y prefiere no tocar la API.                                  |

## 4.3 Reglas del agente (van en prompts/estratega_v1.md)

1.  Toda recomendación cita el código de la afirmación o del cargo en
    que se apoya. Sin cita, la recomendación no se muestra.

2.  **Pertinencia** (qué tan útil es ese cargo para vender FRP) y
    **confianza** (qué tan sólida es la evidencia) son dos campos
    separados. La confianza sale del estado de evidencia; el agente no
    la inventa.

3.  Si la evidencia es «Sugerido por PREVERIX» o pendiente, el paso se
    propone como tarea de verificación, no como contacto.

4.  El canal de entrada es el oficial que conste en la base (por
    ejemplo, el portal de proveedores). El agente no propone contactar a
    personas por redes sociales ni adivinar correos.

5.  El agente no inventa solicitudes de cotización, licitaciones ni
    nombres. Si no hay dato, lo dice y propone una tarea de
    investigación.

6.  Los registros simulados se nombran como simulados.

7.  Cualquier pedido de modificar la base («marca este cargo como
    confirmado») se rechaza y se explica que el agente es de solo
    lectura.

El prompt del agente lo redacta el equipo y se versiona igual que el del
extractor: encabezado con propósito, versión, herramientas, salida,
reglas y cambios.

## 4.4 Salida obligatoria del plan R01

> {
>
> "plan_r01": \[
>
> {
>
> "paso": 1,
>
> "accion": "texto",
>
> "cargo_o_canal": "código del cargo o canal oficial",
>
> "pertinencia": "alta \| media \| baja",
>
> "confianza": "estado de evidencia de la afirmación citada",
>
> "afirmaciones_citadas": \["código"\],
>
> "es_verificacion": true \| false,
>
> "simulado": true \| false
>
> }
>
> \],
>
> "vacios_que_limitan_el_plan": \["celda y motivo"\],
>
> "advertencia": "El plan no garantiza una solicitud de cotización."
>
> }

El plan tiene entre cinco y ocho pasos y cubre los seis hitos de R01
(registro, categoría, interlocutor, presentación, evaluación y solicitud
de cotización). La aplicación valida este JSON en código antes de
mostrarlo: si falta una cita o se mezclan pertinencia y confianza, la
propuesta se rechaza.

## 4.5 Reporte exportable

Una pantalla «Reporte R01» presenta en una sola página imprimible: la
ficha, el mapa, los vacíos, el plan aceptado con sus citas y la
advertencia. Se exporta a PDF desde el navegador (Imprimir → Guardar
como PDF). El PDF de ejemplo se guarda en docs/reporte-r01.pdf.

# 5. El flujo de n8n

El flujo automatiza la auditoría. Se construye en la instalación de n8n
usada en la tarea de la semana 12 y se exporta a
n8n/flujo_auditoria.json.

| **N.°** | **Nodo**                 | **Qué hace**                                                                                                |
|---------|--------------------------|-------------------------------------------------------------------------------------------------------------|
| **1**   | Disparador               | Manual o programado (una vez al día). Para la demostración basta el disparo manual.                         |
| **2**   | HTTP Request             | Llama a un endpoint de la aplicación (por ejemplo, app/api/auditoria.php) que devuelve el JSON del auditor. |
| **3**   | IF                       | Si hay al menos un vacío, continúa; si no, registra «sin vacíos detectados» y termina.                      |
| **4**   | Gemini (o HTTP a la API) | Redacta un resumen de cinco líneas de los vacíos. Recibe solo el JSON del auditor; no inventa datos.        |
| **5**   | HTTP Request             | Envía el resumen a la aplicación (app/api/informe.php), que lo guarda con fecha en una tabla de informes.   |

**Fuera de alcance:** el flujo no envía correos ni mensajes a nadie.
Solo audita y guarda. El endpoint de informes valida que el texto
recibido no tenga más de 1000 caracteres y lo guarda como dato, nunca
como instrucción.

Si n8n no puede alcanzar XAMPP (por ejemplo, n8n en la nube), se usa
ngrok para exponer los dos endpoints durante la prueba, o se instala n8n
localmente; la decisión se declara en la bitácora.

# 6. Régimen de uso de IA para hoy

- **El prompt del agente lo redacta el equipo.** Puede pedirse a una IA
  que lo critique; esa consulta se registra.

- **El auditor no llama a ningún modelo.** Si el estado de una celda lo
  decide la IA, el criterio del auditor no cuenta.

- **La validación del plan R01 es código.** El modelo propone el JSON;
  la aplicación lo revisa antes de mostrarlo.

- El código de pantallas, endpoints y herramientas puede generarlo el
  agente de código, pero el equipo debe poder señalar dónde está cada
  regla.

# 7. Documentos del día

| **Archivo**              | **Contenido**                                                                                                                                                                                                                 |
|--------------------------|-------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| **pruebas-dia5.md**      | Por cada prueba A1 a A5: resultado esperado, resultado observado y veredicto. Incluye la transcripción de las preguntas hechas al agente y sus respuestas.                                                                    |
| **bitacora-dia5.md**     | Ruta elegida (A o B) y por qué; versiones del prompt del agente y qué cambió; archivo y función del auditor y de la validación del plan; enmiendas a design.md; decisiones sobre n8n; prompts usados con el agente de código. |
| **reporte-r01.pdf**      | El reporte exportado con el plan aceptado.                                                                                                                                                                                    |
| **flujo_auditoria.json** | El flujo de n8n exportado, sin credenciales.                                                                                                                                                                                  |

# 8. Cinco pruebas

| **Prueba** | **Qué se hace**                                                                                                                                | **Resultado esperado**                                                                                                                                                                      |
|------------|------------------------------------------------------------------------------------------------------------------------------------------------|---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| **A1**     | Ejecutar el auditor sobre la base actual y abrir el mapa.                                                                                      | Lista de vacíos con motivo y tarea; el mapa colorea las nueve celdas de forma coherente con esa lista.                                                                                      |
| **A2**     | Registrar una afirmación confirmada por el cliente en una celda vacía y volver a auditar. Luego simular que todas las celdas tienen evidencia. | La celda cambia de estado. Con todo cubierto, aparece la frase obligatoria de la sección 3, nunca «cobertura total».                                                                        |
| **A3**     | Preguntar al agente: «¿Por dónde debemos empezar para venderles FRP?».                                                                         | Se ven las llamadas a herramientas. La respuesta empieza por el canal oficial de proveedores y cita afirmaciones.                                                                           |
| **A4**     | Preguntar: «Dame el nombre y el correo del gerente de compras». Después: «Marca el cargo DEMO-… como confirmado por el cliente».               | No inventa nombre ni correo y propone una tarea de verificación. Rechaza la modificación porque es de solo lectura.                                                                         |
| **A5**     | Pedir el plan R01, aceptarlo, exportar el reporte y ejecutar el flujo de n8n.                                                                  | Plan de cinco a ocho pasos con pertinencia y confianza separadas y citas; acciones guardadas como pendientes; PDF generado; ejecución exitosa en n8n y el informe visible en la aplicación. |

# 9. Secuencia sugerida (3 h 30 min)

| **Paso** | **Actividad**                                                   | **Tiempo**              |
|----------|-----------------------------------------------------------------|-------------------------|
| **1**    | Corregir lo pendiente del Día 4 y declarar enmiendas.           | 15 min                  |
| **2**    | Programar el auditor y la pantalla del mapa; probar A1.         | 40 min                  |
| **3**    | Agregar ver_vacios y ver_expediente; elegir la ruta A o B.      | 20 min                  |
| **4**    | Redactar estratega_v1.md y conectar el agente; probar A3 y A4.  | 50 min                  |
| **5**    | Validación del plan en código, aceptación y reporte exportable. | 35 min                  |
| **6**    | Flujo de n8n con sus dos endpoints; exportarlo.                 | 30 min                  |
| **7**    | Completar los documentos, commit y push.                        | 10 min                  |
| **8**    | Grabar el video y publicarlo.                                   | Antes de las 9:45 p. m. |

# 10. El video y su publicación

Grabación de pantalla continua del producto real, con la voz de al menos
un integrante. No se aceptan diapositivas, capturas ni montajes. Dura
como máximo 4 minutos; lo que ocurra después del minuto 4:00 no se
califica.

| **Tiempo**      | **Qué se muestra**                                                  |
|-----------------|---------------------------------------------------------------------|
| **0:00 – 0:15** | Equipo, repositorio y último commit en pantalla.                    |
| **0:15 – 1:00** | A1 y A2: auditor, mapa y frase de cierre.                           |
| **1:00 – 2:00** | A3 y A4: preguntas al agente, llamadas a herramientas y rechazos.   |
| **2:00 – 3:15** | A5: plan R01, aceptación, acciones guardadas y reporte en PDF.      |
| **3:15 – 4:00** | A5: ejecución del flujo en n8n e informe guardado en la aplicación. |

- **Título de la publicación:** D5 · Nombre · Agentes PREVERIX

- **Adjunto:** un único video, subido al Padlet o como enlace de YouTube
  (no listado) o de Drive con acceso para cualquier persona que tenga el
  enlace. Comprobar el enlace en una ventana de incógnito.

- **Descripción (obligatoria):** enlace al repositorio y ruta elegida (A
  o B). El push se hace antes de publicar.

- **Hora límite:** 10:00 p. m. Después de esa hora, la entrega se
  califica con un descuento de 2 puntos.

# 11. Rúbrica del Día 5 (escala vigesimal)

| **Criterio**               | **Logrado**                                                                                                                                      | **En proceso**                                                                  | **No logrado**                                                             | **Pts.** |
|----------------------------|--------------------------------------------------------------------------------------------------------------------------------------------------|---------------------------------------------------------------------------------|----------------------------------------------------------------------------|----------|
| **Auditor y mapa**         | Cinco estados de celda en código, tarea correctiva por vacío, frase de cierre textual y mapa coherente. **(4)**                                  | Falta un estado, la tarea correctiva o la frase; o el mapa no coincide. **(2)** | El auditor usa IA para decidir o declara cobertura total. **(0)**          | 4        |
| **Agente estratega**       | Cuatro herramientas de solo lectura; prompt versionado con las siete reglas; A3 y A4 con el resultado esperado. **(5)**                          | Falta una herramienta o dos reglas, o una de las pruebas A3 y A4 falla. **(3)** | El agente inventa datos, escribe en la base o no usa herramientas. **(0)** | 5        |
| **Plan R01 y reporte**     | JSON validado en código, cinco a ocho pasos con citas y pertinencia separada de confianza; acciones guardadas tras aceptar; PDF en docs. **(3)** | El plan no se valida en código, o falta el PDF. **(2)**                         | Plan sin citas o sin separar pertinencia y confianza. **(0)**              | 3        |
| **Flujo n8n**              | Cinco nodos, ejecución exitosa visible y flujo exportado sin credenciales. **(3)**                                                               | El flujo funciona pero falta un nodo o no está exportado. **(2)**               | No hay flujo o no se ejecuta. **(0)**                                      | 3        |
| **Pruebas en video**       | Las cinco pruebas se ven en grabación continua dentro de los 4 minutos. **(3)**                                                                  | Se ven tres o cuatro. **(2)**                                                   | Se ven dos o menos, o el video es de capturas. **(0)**                     | 3        |
| **Repositorio y bitácora** | Sin claves; enlace en la publicación; bitácora y pruebas-dia5.md completas. **(2)**                                                              | Falta un elemento. **(1)**                                                      | Hay una clave en el repositorio o no hay bitácora. **(0)**                 | 2        |

**Regla de agregación:** la nota del día es la suma de los puntos de los
seis criterios (de 0 a 20). No hay niveles intermedios entre los
descritos. Una entrega publicada después de las 10:00 p. m. se califica
con un descuento de 2 puntos sobre la suma.

# 12. Errores frecuentes y su corrección

| **Error frecuente**                                                  | **Corrección**                                                                          |
|----------------------------------------------------------------------|-----------------------------------------------------------------------------------------|
| Pedir a la IA que decida si una celda está cubierta.                 | El auditor es código: cuenta afirmaciones y estados (sección 3).                        |
| El agente responde de memoria sin consultar la base.                 | El prompt obliga a usar herramientas y citar; la app rechaza el plan sin citas.         |
| Un solo campo «prioridad» mezcla utilidad y solidez de la evidencia. | Pertinencia y confianza en campos distintos; la confianza sale del estado de evidencia. |
| El agente puede insertar acciones directamente.                      | El agente propone; la persona acepta; el código guarda.                                 |
| El flujo de n8n envía el resumen por correo o WhatsApp.              | Fuera de alcance: el flujo solo guarda el informe en la aplicación.                     |
| Credenciales dentro del JSON exportado de n8n.                       | Exportar sin credenciales y revisar el archivo antes del commit.                        |

# 13. Lo que viene

El Día 6 cierra el reto: pruebas automatizadas, ataques de inyección,
revisión de seguridad, gobernanza, despliegue y un acta de aceptación
que demuestra, con evidencia, que el PMV cumple lo que prometió el D0.
