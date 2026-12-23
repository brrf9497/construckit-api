# ConstrucKIT · Análisis funcional de la API

Una empresa necesita conocer el gasto de cada equipo, estimar su consumo por hora e identificar qué equipos superaron el intervalo de mantención preventiva. El horómetro mide las horas acumuladas de uso y vincula esas tres consultas con la actividad diaria.

## Alcance solicitado y casos de uso

| ID | Acción de la persona usuaria | Resultado esperado |
|---|---|---|
| RF-01 | Autenticarse | Obtener acceso a las operaciones de la API. |
| RF-02 | Crear, listar, consultar, editar o eliminar equipos | Mantener un inventario con código interno único, tipo, patente opcional, marca, modelo, horómetro actual y estado operativo, en mantención o fuera de servicio. |
| RF-03 | Registrar una carga | Asociar al equipo fecha y hora, litros, monto en CLP y lectura del horómetro. |
| RF-04 | Registrar una mantención | Asociar al equipo tipo preventivo o correctivo, fecha, horómetro, costo en CLP y descripción. |
| RF-05 | Consultar un equipo entre dos fechas | Obtener litros totales, gasto en combustible, gasto en mantenciones y rendimiento promedio en L/h. |
| RF-06 | Consultar preventivas pendientes | Listar los equipos que acumulan más de 250 horas desde su última preventiva o desde cero si nunca tuvieron una. |

**Restricciones de la prueba.** API REST con PHP 8, Laravel 10 o superior y MySQL. El frontend es opcional. Se priorizan las pruebas de registro y reporte, los datos de ejemplo y el arranque con Docker Compose.

## Reglas que exige la consigna

- **RN-01.** El código interno identifica de manera única al equipo.
- **RN-02.** Las cargas y las mantenciones comparten el horómetro del equipo. Una lectura mayor lo actualiza. Una menor se rechaza con un error claro.
- **RN-03.** Una preventiva reinicia el cómputo de horas para la próxima alerta. Una correctiva conserva la referencia anterior. A las 250 horas exactas el equipo todavía queda fuera del listado.

## Decisiones propuestas para el README

| Tema | Criterio y motivo |
|---|---|
| Acceso | Una empresa y usuarios autenticados mediante tokens de Laravel Sanctum. El alcance no distingue permisos por cargo. |
| Validación | Litros positivos, horómetros no negativos y montos enteros en pesos desde cero. Se admiten mantenciones sin costo, por ejemplo bajo garantía. |
| Lecturas | Se admite una lectura igual porque dos operaciones pueden ocurrir sin uso intermedio. La edición de un equipo también impide retrocesos. |
| Historial | Se rechazan fechas futuras y operaciones anteriores al último día registrado para ese equipo. Se usa el día porque las mantenciones carecen de hora. Dentro del día se exige la misma progresión del horómetro. Esta simplificación impide cargar atrasos de días previos. |
| Baja | El borrado lógico conserva el historial y reserva el código. El equipo sale de los listados y deja de aceptar operaciones. |
| Estado | Registrar una mantención documenta un hecho. El operador actualiza por separado el estado del equipo, ya que se desconoce cuánto dura la intervención. |
| Fechas | Ambos días se incluyen según America/Santiago. Para cargas se consulta desde la medianoche inicial hasta antes de la medianoche posterior al último día. |

### Cómo calcular el consumo estimado

Sumar por separado las cargas y las mantenciones del equipo en el período. Unir directamente ambos conjuntos por equipo duplicaría importes cuando hay varias filas en cada uno.

1. Tomar como lectura inicial la mayor lectura de cargas o mantenciones anteriores al primer día.
2. Tomar como lectura final la mayor lectura de esas dos fuentes dentro del rango. La regla de progresión permite usar el máximo incluso cuando coinciden fechas.
3. Dividir los litros cargados en el rango por la diferencia entre ambas lecturas. Redondear el resultado a dos decimales.

Si falta una lectura de referencia o las horas son cero, devolver `null` en L/h y conservar los totales. Una suma sin registros vale cero. El horómetro actual del equipo podría incluir uso posterior al rango y por eso se excluye del cálculo histórico.

**Límite de la estimación.** Los litros cargados pueden diferir de los consumidos. Si la lectura previa es antigua, la diferencia puede incluir horas anteriores al período. Para medir consumo real harían falta niveles de tanque y lecturas en los límites del rango.

## Ejemplo reproducible para el reporte

Equipo CAM-001, rango del 1 al 7 de abril de 2025, ambas fechas incluidas.

| Fecha | Operación | Horómetro (h) | Litros | CLP |
|---|---|---:|---:|---:|
| 31 mar | Preventiva previa | 1.000 | — | 90.000 |
| 1 abr | Carga | 1.010 | 60 | 72.000 |
| 3 abr | Correctiva | 1.015 | — | 25.000 |
| 5 abr | Carga | 1.020 | 40 | 48.000 |
| 7 abr | Correctiva | 1.025 | — | 15.000 |
| 8 abr | Carga posterior | 1.030 | 30 | 36.000 |

**Resultado esperado.** 100 L, $120.000 en combustible, $40.000 en mantenciones y 4 L/h (100 L ÷ 25 h). La preventiva previa solo aporta la lectura inicial. La carga posterior queda fuera de todos los cálculos.

## Calidad y diseño técnico propuestos

- **Integridad.** En una transacción MySQL, bloquear la fila del equipo antes de validar la lectura y guardar la operación. Si falla la escritura, revertir también el cambio de horómetro. Aplicar la misma protección al editarlo.
- **Errores.** Responder en JSON con 401 ante credenciales inválidas, 404 para equipos inexistentes o dados de baja y 422 para datos inválidos. Ejemplo de mensaje de validación para el campo de horómetro «La lectura de 995 h es inferior a las 1.000 h actuales del equipo».
- **Consultas.** Indexar equipo y fecha en ambos historiales. Calcular las alertas en conjunto para evitar una consulta adicional por equipo.
- **Mantenimiento.** Compartir la validación del horómetro entre cargas y mantenciones y probar ambas rutas contra MySQL.

## Criterios de aceptación para las pruebas

| Referencia | Escenario independiente | Resultado esperado |
|---|---|---|
| RF-01 | Consultar equipos sin token y después con token válido | 401 y luego 200. |
| RF-02 | Crear sin patente, consultar, editar marca y eliminar | 201, 200, 200 y 204. Una consulta posterior devuelve 404. |
| RF-02 | Repetir un código o disminuir el horómetro al editar | 422 sin modificar el inventario. |
| RF-03 y RF-04 | Partir de 100 h, cargar a 110 h y registrar mantención a 109 h | La carga queda guardada. La mantención falla con 422 y el equipo conserva 110 h. |
| RF-03 y RF-04 | Registrar una mantención a 120 h y luego una carga a las mismas 120 h | Ambas se guardan. El horómetro queda en 120 h. |
| RF-03 | Registrar cero litros | 422 sin crear la carga ni actualizar el equipo. |
| RF-05 | Usar el ejemplo de abril y agregar movimientos de otro equipo | Se mantienen exactamente los cuatro resultados del ejemplo. |
| RF-05 | Consultar un rango vacío | Tres totales en cero y rendimiento nulo. |
| RF-05 | Registrar una sola carga sin lectura previa o con diferencia de cero horas | Se conservan litros y gasto. El rendimiento es nulo. |
| RF-05 | Invertir las fechas de consulta | 422 con el campo de fecha identificado. |
| RF-06 | Preventiva a 300 h y correctiva a 500 h | A 550 h queda fuera. A 551 h aparece en el listado. |
| RF-06 | Equipo sin preventivas | A 250 h queda fuera. A 251 h aparece en el listado. |

Quedan fuera de esta primera versión la administración multiempresa, la corrección retroactiva del historial y la programación de intervenciones. La prueba se concentra en registrar actividad y consultar resultados.
