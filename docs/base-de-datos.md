# ConstrucKIT · Diseño de base de datos

## Modelo conceptual y lógico

Un equipo puede existir sin actividad. Cada carga y cada mantención pertenecen a un único equipo. El equipo conserva el horómetro vigente y cada operación conserva la lectura observada. Esto permite consultar la flota sin reconstruir el historial y calcular reportes sin depender de una lectura actual que podría ser posterior al período.

```mermaid
erDiagram
    equipment ||--o{ fuel_loads : registra
    equipment ||--o{ maintenances : recibe
    equipment {
        bigint id PK
        varchar internal_code UK
        varchar type
        varchar license_plate
        varchar brand
        varchar model
        decimal current_hour_meter
        varchar status
        timestamp deleted_at
    }
    fuel_loads {
        bigint id PK
        bigint equipment_id FK
        datetime loaded_at
        decimal liters
        bigint amount_clp
        decimal hour_meter
    }
    maintenances {
        bigint id PK
        bigint equipment_id FK
        varchar type
        date maintenance_date
        decimal hour_meter
        bigint cost_clp
        text description
    }
```

La autenticación utiliza las tablas estándar de Laravel y Sanctum, con usuarios en `users` y tokens en `personal_access_tokens`. La aplicación considera una sola empresa. La atribución de operaciones a usuarios queda fuera del alcance inicial.

## Modelo físico y diccionario · MySQL 8.4

Las tres tablas usan InnoDB y utf8mb4. Cada una incluye `id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, además de `created_at` y `updated_at` de Laravel, ambos TIMESTAMP anulables. Los campos siguientes son obligatorios salvo indicación expresa.

| Tabla y campo | Tipo | Uso y restricción |
|---|---|---|
| equipment.internal_code | VARCHAR(50) | Único incluso después de la baja. Recortar espacios y normalizar a mayúsculas. |
| equipment.type | VARCHAR(80) | Tipo de equipo. Texto abierto para admitir otras categorías. |
| equipment.license_plate | VARCHAR(20) NULL | Patente opcional. |
| equipment.brand | VARCHAR(100) | Marca. |
| equipment.model | VARCHAR(100) | Modelo. |
| equipment.current_hour_meter | DECIMAL(12,2) | Horas acumuladas, desde cero. |
| equipment.status | VARCHAR(24) | operational, in_maintenance u out_of_service. |
| equipment.deleted_at | TIMESTAMP NULL | Fecha de baja lógica. |
| fuel_loads.equipment_id | BIGINT UNSIGNED | Referencia a equipment.id. |
| fuel_loads.loaded_at | DATETIME | Fecha y hora de la carga en UTC. |
| fuel_loads.liters | DECIMAL(12,3) | Volumen estrictamente positivo. |
| fuel_loads.amount_clp | BIGINT UNSIGNED | Monto total en pesos enteros. |
| fuel_loads.hour_meter | DECIMAL(12,2) | Lectura no negativa al cargar. |
| maintenances.equipment_id | BIGINT UNSIGNED | Referencia a equipment.id. |
| maintenances.type | VARCHAR(16) | preventive o corrective. |
| maintenances.maintenance_date | DATE | Día local de la intervención. |
| maintenances.hour_meter | DECIMAL(12,2) | Lectura no negativa al intervenir. |
| maintenances.cost_clp | BIGINT UNSIGNED | Costo en pesos enteros. Se admite garantía sin costo. |
| maintenances.description | TEXT | Descripción obligatoria con contenido. |

## Restricciones e índices para las migraciones

| Tabla | Clave o índice | Justificación |
|---|---|---|
| equipment | UNIQUE (internal_code) | Evita duplicados aun con solicitudes simultáneas. |
| fuel_loads | INDEX (equipment_id, loaded_at) | Selecciona las cargas del equipo en el intervalo. |
| maintenances | INDEX (equipment_id, maintenance_date) | Selecciona ambos tipos en el intervalo. |
| maintenances | INDEX (type, equipment_id, hour_meter) | Permite agrupar preventivas por equipo y obtener su mayor lectura. Validar el plan con EXPLAIN. |

Ambas claves foráneas usan ON DELETE RESTRICT. Aplicar CHECK para lecturas no negativas, litros positivos y listas de estados y tipos de mantención. Validar también en Laravel para devolver errores por campo. Los importes usan tipos enteros sin signo y validación de mínimo cero.

## Consistencia y consultas

- **Normalización.** Los atributos de inventario permanecen en el equipo. Los detalles de cada operación dependen de su propia clave. No se persisten totales ni alertas. El horómetro vigente se mantiene explícitamente porque el equipo puede iniciar con horas acumuladas.
- **Escritura.** Abrir una transacción, localizar el equipo activo con bloqueo de fila, comparar la lectura con la vigente, insertar la operación y actualizar si aumentó. Revertir todo ante un fallo. Serializar también las ediciones de horómetro.
- **Preventivas.** Agrupar solo preventivas por equipo y calcular MAX(hour_meter). La progresión de lecturas hace que coincida con la última preventiva. Unir con LEFT JOIN para conservar equipos sin historial y filtrar por diferencia estrictamente mayor que 250, con cero como referencia ausente.
- **Reporte.** Sumar cada historial por separado. Convertir los límites locales de America/Santiago a UTC para las cargas y usar el día local para mantenciones. Aplicar la [regla de consumo](analisis-funcional.md#cómo-calcular-el-consumo-estimado). Las ediciones manuales y el alta no crean lecturas históricas. Sin referencia anterior devolver L/h nulo y conservar los tres totales.
