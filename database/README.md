# Base de datos

## Importar desde phpMyAdmin

1. Inicia **MySQL** desde el panel de XAMPP.
2. Abre `http://localhost/phpmyadmin`.
3. Pestaña **Importar**.
4. Selecciona `database/base_datos.sql`.
5. Ejecuta la importación.

El script crea la base de datos `plan_mejora_adso`, las tablas `usuarios` y `aprendices`, sus índices, dos usuarios y diez aprendices de prueba.

## Importar desde consola

```powershell
cd C:\xampp\mysql\bin
.\mysql.exe -u root -p < "C:\ruta\al\proyecto\database\base_datos.sql"
```

Si el usuario `root` no tiene contraseña, omite `-p`.

## Usuarios creados

| Correo | Contraseña | Rol |
|---|---|---|
| admin@sena.edu.co | Admin123* | Administrador |
| instructor@sena.edu.co | Instructor123* | Instructor |

Las contraseñas se almacenan con `password_hash()` (bcrypt). No hay contraseñas en texto plano.
