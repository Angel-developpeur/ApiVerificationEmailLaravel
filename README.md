# Laravel Email Verification API

API REST para la verificación de correos electrónicos mediante un código de un solo uso de 6 dígitos. Este proyecto está encapsulado en contenedores de Docker (usando Alpine Linux y SQLite como base de datos local) e incluye un programador de tareas (cronjob) automático para el mantenimiento y limpieza de códigos obsoletos.

---

## 🚀 Requisitos Previos

Asegúrate de tener instalados los siguientes componentes en tu sistema:
- [Docker](https://www.docker.com/) (motor de contenedores)
- [Docker Compose](https://docs.docker.com/compose/) (orquestador de contenedores)

---

## 🛠️ Instalación y Arranque Rápido

### Opción A: Usando el script local `./task` (Recomendado)

Hemos incluido un script local ejecutable en el proyecto llamado `task` que simplifica todos los comandos comunes de Docker. Puedes arrancar todo el entorno con el siguiente comando:

```bash
# Iniciar la aplicación y el planificador
./task up
```

Este comando realizará las siguientes tareas automáticamente:
1. Copiará el archivo `.env.example` a `.env` (si no existe) y generará la clave de cifrado de la aplicación.
2. Creará la base de datos local SQLite (`database/database.sqlite`).
3. Construirá las imágenes y levantará los contenedores de Docker en segundo plano.
4. Ejecutará las migraciones de la base de datos.

Una vez que termine, la API estará activa y escuchando en **`http://localhost:8000`**.

### Opción B: Usando comandos tradicionales de Docker Compose

Si prefieres no usar el script local, puedes levantar el entorno manualmente ejecutando:

```bash
# Construir y levantar los contenedores
docker-compose up -d --build
```

---

## 📧 Configuración del Envío de Correos (Gmail)

Por defecto, la API escribe todos los correos simulados en el archivo de registros local `storage/logs/laravel.log` (`MAIL_MAILER=log`). 

Si deseas configurar el envío de correos electrónicos reales mediante **Gmail**, sigue estos pasos:

1. **Activar Verificación en dos pasos:**
   Ve a la sección de Seguridad de tu Cuenta de Google y asegúrate de tener activada la *Verificación en dos pasos*.

2. **Generar una Contraseña de Aplicación:**
   - En el buscador de tu Cuenta de Google escribe "Contraseñas de aplicación" (App Passwords) o accede mediante [este enlace](https://myaccount.google.com/apppasswords).
   - Crea una nueva contraseña de aplicación dándole un nombre descriptivo (por ejemplo: `Laravel Verification API`).
   - Copia el código de 16 caracteres generado por Google (este código actúa como una contraseña exclusiva y segura para tu contenedor).

3. **Configurar el archivo `.env`:**
   Abre el archivo `.env` en la raíz del proyecto y edita las siguientes líneas:

   ```env
   MAIL_MAILER=smtp
   MAIL_HOST=smtp.gmail.com
   MAIL_PORT=587
   MAIL_USERNAME=tu-correo-remitente@gmail.com
   MAIL_PASSWORD=los_16_caracteres_de_google_sin_espacios
   MAIL_ENCRYPTION=tls
   MAIL_FROM_ADDRESS="tu-correo-remitente@gmail.com"
   MAIL_FROM_NAME="Laravel API Verification"
   ```

4. **Recargar configuración:**
   Si la aplicación ya se está ejecutando, reinicia los servicios para que Laravel cargue los nuevos valores del `.env`:
   ```bash
   ./task restart
   ```

---

## 📬 Endpoints de la API

La aplicación expone dos endpoints bajo el prefijo `/api/verification`:

### 1. Solicitar Código de Verificación
Genera un código aleatorio de 6 dígitos, guarda el registro en la base de datos y envía el correo con una plantilla HTML personalizada.

- **URL:** `POST http://localhost:8000/api/verification/request`
- **Headers:** `Accept: application/json`, `Content-Type: application/json`
- **Body (JSON):**
  ```json
  {
    "email": "usuario@ejemplo.com"
  }
  ```
- **Respuesta (200 OK):**
  ```json
  {
    "success": true,
    "message": "Código de verificación enviado con éxito al correo proporcionado."
  }
  ```

### 2. Validar Código de Verificación
Valida si el código introducido coincide con el correo, no ha sido verificado anteriormente y fue creado hace menos de 30 minutos.

- **URL:** `POST http://localhost:8000/api/verification/verify`
- **Headers:** `Accept: application/json`, `Content-Type: application/json`
- **Body (JSON):**
  ```json
  {
    "email": "usuario@ejemplo.com",
    "code": "123456"
  }
  ```
- **Respuesta Exitosa (200 OK):**
  ```json
  {
    "success": true,
    "message": "El correo electrónico ha sido verificado con éxito."
  }
  ```
- **Respuesta de Error / Expirado (400 Bad Request):**
  ```json
  {
    "success": false,
    "message": "El código de verificación es inválido o ha expirado."
  }
  ```

---

## ⏱️ Programador de Tareas (Cronjob)

De acuerdo con los requisitos, se implementó un programador que ejecuta la limpieza de la tabla de verificación cada 30 minutos:
- Elimina los registros que **ya han sido validados** (`is_verified = true`).
- Elimina los registros creados **hace 30 minutos o más**, aun cuando no hayan sido validados (códigos expirados).

Este proceso se gestiona automáticamente en el contenedor `verification_laravel_scheduler` ejecutando el comando integrado de Laravel `php artisan schedule:work`.

Si deseas ejecutar esta limpieza de forma manual e inmediata, puedes utilizar:

```bash
# Con el script local
./task clean-db

# Con Docker Compose
docker-compose exec app php artisan email:clean-verifications
```

---

## 🧪 Pruebas Automatizadas

El proyecto incluye un set completo de pruebas que validan el comportamiento de solicitud, envío, validación, expiración y limpieza del sistema.

Para ejecutar las pruebas:

```bash
# Con el script local
./task test

# Con Docker Compose
docker-compose exec app php artisan test
```

---

## 📁 Comandos Adicionales Útiles

| Tarea / Acción | Comando con `./task` | Comando con `docker-compose` |
| :--- | :--- | :--- |
| Detener contenedores | `./task down` | `docker-compose down` |
| Ver logs del sistema | `./task logs` | `docker-compose logs -f` |
| Entrar al contenedor | `./task shell` | `docker-compose exec app bash` |
| Forzar migraciones | `./task migrate` | `docker-compose exec app php artisan migrate` |
| Reiniciar servicios | `./task restart` | `docker-compose restart` |
