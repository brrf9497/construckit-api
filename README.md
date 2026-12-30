# ConstrucKIT · Gestión de equipos

Esta API permite registrar equipos, cargas de combustible y mantenciones. Desde el panel se puede consultar cuánto gastó un equipo en un período, estimar su consumo por hora y ver qué equipos de la flota tienen una mantención preventiva pendiente.

Desarrollé la API con Laravel 12, PHP 8.4 y MySQL 8.4. Usé Sanctum para la autenticación y Blade con JavaScript para el panel.

## Cómo levantar el proyecto

Con Docker Desktop en modo de contenedores Linux y Docker Compose v2 o superior, ejecuta este comando desde la raíz del repositorio clonado.

```sh
docker compose up -d --build --wait
```

Abre [el panel](http://127.0.0.1:8080/) e ingresa con la cuenta de prueba.

| Correo | Contraseña |
| --- | --- |
| `demo@example.test` | `DemoLocal2026!` |

En el primer arranque se instalan las dependencias, se genera la clave de Laravel si falta, se ejecutan las migraciones y se cargan los datos de ejemplo. Al reiniciar, se conservan los cambios y las bajas de equipos. Para detener los servicios sin perder los datos, usa `docker compose down`.

La configuración y las credenciales de prueba son de uso local. Para conectarte a MySQL desde tu equipo usa `127.0.0.1:3307`. Dentro de Docker, Laravel se conecta a `db:3306`. Si algún puerto está ocupado, puedes cambiar `HTTP_PORT` o `MYSQL_HOST_PORT` antes de iniciar Compose.

Si el panel no abre, revisa [el estado de la aplicación](http://127.0.0.1:8080/up) y los registros con `docker compose logs --tail=80 app db web`.

## Qué probar primero

Selecciona **CAM-001** y consulta del **1 al 7 de abril de 2026**. En ese período se registraron dos cargas de combustible, una de 60 litros y otra de 40.

| Litros cargados | Gasto en combustible | Gasto en mantenciones | Horas de uso | Consumo estimado |
| ---: | ---: | ---: | ---: | ---: |
| 100 L | $120.000 CLP | $40.000 CLP | 25 h | 4 L/h |

La última lectura antes del período fue de 1.000 h y la última dentro del rango fue de 1.025 h. De ahí salen las 25 horas de uso y el cálculo de 100 ÷ 25 = 4 L/h.

En la tabla de preventivas aparece **EXC-001** con 250,01 h. **GEN-001** lleva exactamente 250 h y aún no aparece. Dejé ambos ejemplos para mostrar dónde se cumple la condición de la alerta.

## Pruebas

Para probar la API contra MySQL, importa la [colección de Postman](postman/ConstrucKIT.postman_collection.json) y ejecútala en orden. La colección inicia sesión, guarda el token y crea su propio equipo. Al terminar, da de baja ese equipo y cierra la sesión.

También puedes ejecutar la colección desde la terminal con Node.js y npm instalados.

```sh
npx --yes newman run postman/ConstrucKIT.postman_collection.json --env-var "baseUrl=http://127.0.0.1:8080/api/v1"
```

Si cambiaste el puerto HTTP, ajusta también `baseUrl`. El resultado esperado es **12 solicitudes y 13 comprobaciones sin fallos**. Una solicitud envía a propósito una lectura inferior a la actual. La respuesta esperada en ese caso es `422`.

Para ejecutar las pruebas de Laravel y revisar el estilo del código, usa estos comandos.

```sh
docker compose exec app php artisan test
docker compose exec app vendor/bin/pint --test
```

PHPUnit usa SQLite en memoria para mantener aislados los datos de prueba. Para comprobar las restricciones propias de MySQL o el comportamiento de los bloqueos entre solicitudes simultáneas hay que probar directamente en MySQL.

## Rutas de la API

La URL base es `http://127.0.0.1:8080/api/v1`. Envía las solicitudes con `Accept: application/json`. Para las rutas protegidas, agrega `Authorization: Bearer <token>`.

| Método | Ruta | Función |
| --- | --- | --- |
| POST | `/login` | Recibe `email` y `password`. Devuelve un token válido por 8 horas. |
| DELETE | `/logout` | Revoca el token actual. |
| GET | `/equipment` | Lista 25 equipos por página. |
| POST | `/equipment` | Registra un equipo. |
| GET | `/equipment/{id}` | Consulta la ficha del equipo. |
| PUT, PATCH | `/equipment/{id}` | Actualiza la ficha completa o algunos campos. |
| DELETE | `/equipment/{id}` | Da de baja el equipo y conserva su historial. |
| POST | `/equipment/{id}/fuel-loads` | Registra una carga de combustible. |
| POST | `/equipment/{id}/maintenances` | Registra una mantención preventiva o correctiva. |
| GET | `/equipment/{id}/report?from=2026-04-01&to=2026-04-07` | Consulta el consumo y los gastos del período. |
| GET | `/equipment/preventive-due` | Lista los equipos pendientes, de mayor a menor cantidad de horas transcurridas. |

Las consultas y ediciones devuelven `200`, las altas `201` y las bajas `204`. La API responde con `401` si falla la autenticación, `404` si el equipo no existe o fue dado de baja y `422` si los datos son inválidos.

## Decisiones y supuestos

**Inventario.** Dejé la patente como opcional porque un generador, por ejemplo, puede no tenerla. El código interno se guarda en mayúsculas y queda reservado aunque el equipo se dé de baja. El tipo de equipo admite texto libre. Para los estados y los tipos de mantención usé enums de PHP y restricciones en MySQL.

**Horómetro.** Una carga y una mantención pueden ocurrir sin que el equipo se use entre ambas. Por eso acepto lecturas iguales. Para evitar que dos solicitudes hagan retroceder el horómetro, bloqueo la fila del equipo dentro de una transacción, vuelvo a consultar la lectura y recién entonces guardo la operación. La misma regla se aplica al editar la ficha.

**Fechas.** Rechazo operaciones futuras o de días anteriores al último registrado. Como las mantenciones solo incluyen la fecha, para las operaciones del mismo día tomo el orden de registro. Las cargas admiten fecha y hora con zona, por ejemplo `2026-04-01T11:00:00-03:00`. Si se omite la zona, se interpreta como UTC.

**Reporte.** Incluyo ambos días según la zona horaria de Santiago de Chile. Sumo las cargas y las mantenciones por separado. Si un equipo tiene dos cargas y dos mantenciones, unir directamente ambos historiales por equipo produciría cuatro filas y duplicaría los gastos.

Para calcular las horas uso las lecturas de ambos historiales. El alta y las ediciones manuales de la ficha no generan lecturas históricas. Si falta una referencia o la diferencia es cero, devuelvo `null` en el consumo promedio y mantengo los totales. El consumo es una estimación porque solo conocemos los litros cargados y la lectura previa puede ser anterior al inicio del período por varios días.

**Mantenciones.** La alerta se activa al superar 250 horas desde la última preventiva. Si nunca hubo una, cuento desde cero. Una correctiva no reinicia el conteo. Dejé el cambio de estado a cargo del operador porque registrar una intervención no indica cuándo el equipo vuelve a estar disponible.

**Alcance.** La solución considera una empresa y usuarios con los mismos permisos. Dejé fuera la gestión de roles, las correcciones retroactivas y la programación de trabajos para concentrarme en la consistencia de los registros y los reportes.

[Análisis funcional](docs/analisis-funcional.md) · [Modelo de datos e índices](docs/base-de-datos.md)

## Parte 2 · Preguntas técnicas

### 1. Despliegue

Mi experiencia con Google Cloud es limitada, así que investigué qué servicios podría usar para este proyecto.  
Usaría Cloud Run para la aplicación y Cloud SQL para MySQL. Adaptaría el contenedor para recibir tráfico HTTP en el puerto que asigne Cloud Run.  
Guardaría la contraseña de MySQL y la clave de Laravel en Secret Manager. Daría a la cuenta de servicio de la aplicación acceso solo a esos dos secretos.  
Antes de pasar a producción probaría el despliegue sin los datos de ejemplo, desactivaría el modo de depuración y revisaría los costos.  
Configuraría respaldos diarios en Cloud SQL y probaría restaurar uno en una instancia separada.

### 2. Incidente

1. Preguntaría desde cuándo ocurre, a cuántas personas afecta y qué mensaje aparece. Avisaría que estoy revisándolo y que daré una actualización en 15 minutos.
2. Probaría /up para verificar que la aplicación está disponible y consultaría GET /api/v1/equipment desde Postman con un token válido. Así podría acotar si la falla está en la aplicación móvil o en la API.
3. Si recibiera un 401, revisaría la vigencia del token. Si la consulta tardara demasiado o devolviera un 500, revisaría los registros de Laravel y las conexiones y bloqueos en MySQL.
4. Si la falla coincide con un despliegue reciente, evaluaría volver a la versión anterior tras verificar que sea compatible con la base de datos.
5. Confirmaría con un supervisor que puede volver a consultar los equipos, comunicaría la recuperación y documentaría la causa.

### 3. Rendimiento

1. Repetiría la consulta para el mismo equipo y período. Mediría cuánto tiempo consume MySQL y cuánto se va en procesar y devolver la respuesta.
2. Revisaría cuántas filas lee cada consulta y si aprovecha los índices por equipo y fecha.
3. En este reporte miraría especialmente cómo se obtiene el horómetro inicial. Si recorrer todo el historial previo es lo más costoso, probaría buscar el último día con actividad en cada tabla y tomar la mayor lectura de ese día.
4. Si el problema está en sumar dos años de movimientos, evaluaría guardar totales diarios por equipo.
5. Compararía los tiempos antes y después con los mismos datos y comprobaría que los gastos y el consumo por hora sigan dando los mismos resultados.

### 4. Soporte TI

1. Preguntaría a ambos usuarios qué tarea necesitan completar y si tienen otra forma de hacerla. Si veo riesgo para la entrega, avisaría de inmediato a quien la espera.
2. Si el notebook deja a una persona sin poder trabajar, intentaría conseguirle un equipo de reemplazo y le diría cuándo podría entregárselo.
3. Para el correo, probaría el acceso web y revisaría si tiene bloqueos. Si afecta a varias personas o impide completar una tarea urgente, le daría prioridad.
4. Con los casos urgentes cubiertos, retomaría el desarrollo. Confirmaría la hora de entrega y acordaría con cada usuario cuándo volvería a contactarlo si su problema sigue abierto.



----------------------------------------------------------------------------------------------------------------------------



## TEST REUNIÓN

Agregué al reporte el indicador requerido en la reunión, considerando los gastos de combustible y mantenciones del período definido.

Para incorporar este indicador aproveché la consulta de reportes existente en `EquipmentReport.php`, donde ya obtenía los gastos de combustible, mantenciones y horas de uso del equipo.

Durante la implementación me fijé en que al registrar la primera operación de un equipo, perdía la referencia de su horómetro inicial. Para solucionar esto, agregué el campo `initial_hour_meter` mediante una migración y ajusté el registro de equipos para conservar ese valor.

Finalmente, incorporé el indicador al panel de consulta, agregué un caso de ejemplo en `DemoSeeder` y pruebas automatizadas para verificar el cálculo.

### Instrucciones

Si el proyecto ya se encuentra en ejecución, aplicar las migraciones y cargar los datos de ejemplo.

```sh
docker compose exec app php artisan migrate
docker compose exec app php artisan db:seed --class=DemoSeeder
```

Desde el panel, seleccionar el equipo `EXC-TEST-001` y consultar desde el 1 hasta el 3 de diciembre de 2026 (o cualquiera anterior a 1 de diciembre hasta después del 3 de diciembre).

```sh
docker compose exec app php artisan test --filter=MachineCostTest
```
