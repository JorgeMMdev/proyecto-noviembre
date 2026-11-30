# Truekea
 
Web de **trueque de servicios**: ayudas a otros usuarios, ganas puntos y los gastas en los servicios de los demás. Al registrarte recibes 50 puntos.
 
Proyecto integrado de 2º DAW · IES Las Fuentezuelas · Jorge Muñoz Martínez
 
**Tecnologías:** PHP 8.3, MySQL 8, Apache, Twig, Composer, JavaScript vanilla y CSS nativo, todo en Docker.
 
## Puesta en marcha
 
Necesitas Docker Desktop y Git.
 
```bash
git clone https://github.com/JorgeMMdev/proyecto-noviembre.git
cd proyecto-noviembre
cp .env.example .env          # en PowerShell: Copy-Item .env.example .env
docker compose up -d --build
```
 
La primera vez tarda unos minutos. La base de datos se crea sola con `db/init.sql`.
 
| Qué | Dirección |
|---|---|
| Aplicación | http://localhost:8080 |
| Correos (código de inicio de sesión) | http://localhost:8025 |
| phpMyAdmin | http://localhost:8081 |
| MySQL (Workbench) | `127.0.0.1:33070`, usuario `app` / `app` |
 
## Usuarios de prueba
 
Contraseña de todos: **`Trueque2026!`**
 
| Correo | Rol |
|---|---|
| `admin@bancohoras.com` | Administrador |
| `carlos@mail.com`, `lucia@mail.com`, `miguel@mail.com`, `ana@mail.com` | Profesionales |
 
Al iniciar sesión se pide un código de 6 dígitos: se lee en MailHog (http://localhost:8025).
 
## Comandos útiles
 
```bash
docker compose up -d        # arrancar
docker compose stop         # parar
docker compose down -v      # borrar la base de datos (al volver a arrancar se crea de nuevo)
```
 
Si un puerto está ocupado, cámbialo en el `.env`.
 
## Decisión de diseño: retención de puntos
 
Los puntos se descuentan al cliente **al hacer la solicitud** y aparecen como "En movimiento". Si el profesional la rechaza o se cancela, se devuelven. Cuando los dos confirman que el servicio está hecho, pasan al profesional.
 
Así nadie puede pedir más servicios de los que puede pagar. Cada movimiento de puntos va en una transacción de MySQL.

 