# Consultas útiles para verificar la integración con MySQL

```sql
USE plan_mejora_adso;

-- Usuarios (las contraseñas deben verse como hashes $2y$...)
SELECT id, nombre, correo, rol, LEFT(password_hash, 20) AS hash_parcial, ultimo_acceso
FROM usuarios;

-- Aprendices registrados
SELECT id, documento, nombre, correo, programa, estado, created_at
FROM aprendices
ORDER BY id;

-- Totales usados en el reporte
SELECT
    COUNT(*) AS total,
    SUM(estado = 'Activo') AS activos,
    SUM(estado = 'Inactivo') AS inactivos
FROM aprendices;

-- Totales por programa
SELECT programa, COUNT(*) AS total
FROM aprendices
GROUP BY programa
ORDER BY total DESC;

-- Verificar que el documento es único
SHOW INDEX FROM aprendices WHERE Key_name = 'uk_aprendices_documento';

-- Comprobar que una contraseña corresponde al hash (ejemplo con PHP)
-- php -r "var_dump(password_verify('Admin123*', 'HASH_ALMACENADO'));"
```
