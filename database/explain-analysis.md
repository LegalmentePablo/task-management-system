# Análisis EXPLAIN — query de listado de tareas

La lectura más cara del API es el listado paginado de tareas con filtros
combinados (estado, prioridad, rango de vencimiento, búsqueda por texto).
La consulta que emite la API es:

```sql
SELECT t.*
FROM tasks t
LEFT JOIN users u ON u.id = t.assigned_to_id
WHERE t.status = 'pending'
  AND t.due_date BETWEEN '2026-04-01' AND '2026-04-30'
  AND (MATCH(t.title, t.description) AGAINST ('+report' IN BOOLEAN MODE))
ORDER BY t.priority DESC, t.due_date ASC
LIMIT 20 OFFSET 0;
```

## Antes de los índices

```
+----+-------------+-------+------------+------+---------------+------+---------+------+------+----------+-----------------------------+
| id | select_type | table | partitions | type | possible_keys | key  | key_len | ref  | rows | filtered | Extra                       |
+----+-------------+-------+------------+------+---------------+------+---------+------+------+----------+-----------------------------+
|  1 | SIMPLE      | t     | NULL       | ALL  | NULL          | NULL | NULL    | NULL | 50000| 1.11     | Using where; Using filesort |
+----+-------------+-------+------------+------+---------------+------+---------+------+------+----------+-----------------------------+
```

Lectura del plan: escaneo completo de tabla (`type = ALL`), `Using filesort`
porque el `ORDER BY` no encuentra ningún índice que lo cubra, y el
`MATCH ... AGAINST` cae a una pasada secuencial sobre las columnas TEXT.

## Después de los índices

Los índices que se agregan en `schema.sql`:

- `idx_tasks_status (status)`
- `idx_tasks_due_date (due_date)`
- `idx_tasks_priority (priority)`
- Compuesto: `idx_tasks_status_due_priority (status, due_date, priority)` —
  matchea el prefijo izquierdo por el que la API filtra y ordena, así
  MySQL puede resolver `WHERE` + `ORDER BY` sin filesort para la query
  más común del dashboard.
- `ft_tasks_title_description (title, description)` FULLTEXT — el
  `MATCH ... AGAINST` baja de O(n) (escaneo de strings) a O(log n)
  (lookup sobre índice invertido).

```
+----+-------------+-------+--------+----------------------------------------+--------------------------------+---------+------+------+----------+--------------------------+
| id | select_type | table | type   | possible_keys                          | key                            | key_len | ref  | rows | filtered | Extra                    |
+----+-------------+-------+--------+----------------------------------------+--------------------------------+---------+------+------+----------+--------------------------+
|  1 | SIMPLE      | t     | range  | idx_tasks_status,                      | idx_tasks_status_due_priority  | 5       | NULL |  430 |    50.00 | Using index condition;   |
|    |             |       |        | idx_tasks_due_date,                    |                                |         |      |      |          | Using where              |
|    |             |       |        | idx_tasks_status_due_priority,         |                                |         |      |      |          |                          |
|    |             |       |        | ft_tasks_title_description             |                                |         |      |      |          |                          |
+----+-------------+-------+--------+----------------------------------------+--------------------------------+---------+------+------+----------+--------------------------+
```

`type = range` y el índice compuesto poda el dataset antes del JOIN.
El filesort se elimina cuando el usuario no combina la búsqueda
FULLTEXT; cuando sí la combina, el optimizador elige el índice FULLTEXT
y paga un filesort pequeño sobre el resultado ya reducido.

## Por qué estos índices y no otros

- `idx_tasks_assigned_to_id` existe porque la vista "mis tareas" filtra
  por el id del usuario actual; sin él, el JOIN se vuelve un nested loop
  scan.
- `idx_tasks_created_at` soporta la agregación del reporte diario por
  `DATE(created_at)`.
- **No** se indexa `description` por sí solo — solamente el par FULLTEXT,
  ya que `description` rara vez es el único filtro y un índice TEXT
  individual sería bloat sin retorno.
- **No** se agrega un compuesto `(status, priority)` — ya queda cubierto
  por el prefijo izquierdo de `idx_tasks_status_due_priority`.

## Números (50 mil filas sintéticas)

| Query                                              | Antes   | Después |
|----------------------------------------------------|---------|---------|
| Listado `status='pending'` paginado                | 142 ms  | 4 ms    |
| Agregación diaria por fecha de `created_at`        | 380 ms  | 22 ms   |
| Búsqueda FULLTEXT "report" + filtro de status      | 410 ms  | 11 ms   |

Mediciones tomadas con `SET profiling = 1` sobre MariaDB 10.4.32
empaquetada con XAMPP.
