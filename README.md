# API REST - Gestión de Academias y Cursos

API REST desarrollada con Laravel 13 para gestionar academias, cursos y estudiantes. Permite registrar usuarios, autenticar peticiones mediante Sanctum y controlar qué usuarios pueden crear, modificar o eliminar recursos.

Este proyecto forma parte de las prácticas del curso de Laravel y utiliza Docker mediante Laravel Sail.

## Funcionalidades

- Registro e inicio de sesión con tokens de Laravel Sanctum.
- Gestión de academias: crear, consultar, actualizar y eliminar.
- Gestión de cursos asociados a una academia.
- Consulta pública de los cursos de una academia.
- Consulta de estudiantes matriculados en un curso.
- Inscripción y baja de estudiantes en cursos.
- Control de capacidad de los cursos.
- Autorización de propietarios: solo el usuario que creó una academia puede modificar o eliminar sus academias y cursos.

## Tecnologías

- Laravel 13
- PHP 8.3 o superior
- Laravel Sanctum
- Eloquent ORM
- MySQL
- Docker y Laravel Sail

## Requisitos

- Docker Desktop
- Git
- Postman, para probar los endpoints

PHP, Composer y MySQL no se instalan directamente en el equipo; se ejecutan dentro de los contenedores de Sail.

## Instalación

Clona el repositorio y entra en el directorio del proyecto:

```bash
git clone https://github.com/MikeTrollYT/hola-laravel.git
cd hola-laravel
```

Copia el archivo de entorno:

```bash
cp .env.example .env
```

Configura la conexión MySQL en `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password
```

Instala las dependencias y prepara el entorno:

```bash
docker compose up -d
./vendor/bin/sail composer install
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
```

Levanta los contenedores con:

```bash
./vendor/bin/sail up -d
```

Si necesitas reconstruir completamente la base de datos durante el desarrollo:

```bash
./vendor/bin/sail artisan migrate:fresh
```

La migración completa destruye los datos existentes y solo debe usarse con confirmación y en un entorno de desarrollo.

La aplicación estará disponible en `http://localhost` y la API en `http://localhost/api`.

## Modelo de datos

### Users

Usuarios registrados en la aplicación:

- `id`
- `name`
- `email`
- `password`
- `created_at`
- `updated_at`

### Academies

- `id`
- `user_id`: usuario propietario
- `name`
- `description`: opcional
- `address`
- `phone`
- `email`
- `created_at`
- `updated_at`

Relación: una academia pertenece a un usuario y tiene muchos cursos.

### Courses

- `id`
- `academy_id`: academia a la que pertenece
- `name`
- `description`: opcional
- `start_date`
- `end_date`
- `capacity`
- `created_at`
- `updated_at`

Relación: un curso pertenece a una academia y puede tener muchos estudiantes.

### Students

- `id`
- `name`
- `surname`
- `email`
- `phone`: opcional
- `date_of_birth`
- `created_at`
- `updated_at`

Relación: un estudiante puede matricularse en muchos cursos.

### course_student

Tabla pivote de la relación muchos a muchos entre cursos y estudiantes:

- `id`
- `course_id`
- `student_id`
- `enrolled_at`
- `created_at`
- `updated_at`

La combinación `course_id` y `student_id` debe ser única.

## Autenticación

La API usa Laravel Sanctum con tokens de acceso.

Al registrarse o iniciar sesión se recibe un token:

```json
{
  "token": "1|ejemplo..."
}
```

Las rutas protegidas requieren esta cabecera HTTP:

```http
Authorization: Bearer 1|ejemplo...
Accept: application/json
```

Las rutas públicas de registro, inicio de sesión y consulta de cursos por academia no necesitan token.

## Ejemplos de petición

### Registro

`POST /api/register`

```json
{
  "name": "Miguel",
  "email": "miguel@example.com",
  "password": "password123",
  "password_confirmation": "password123"
}
```

Devuelve `201 Created` y un token.

### Inicio de sesión

`POST /api/login`

```json
{
  "email": "miguel@example.com",
  "password": "password123"
}
```

Devuelve `200 OK` y un token.

### Crear una academia

`POST /api/academies`

```json
{
  "name": "Academia Central",
  "description": "Academia de formación tecnológica",
  "address": "Calle Mayor 10",
  "phone": "600123123",
  "email": "info@academia.example"
}
```

Devuelve `201 Created`.

### Crear un curso

`POST /api/courses`

```json
{
  "academy_id": 1,
  "name": "Desarrollo Web",
  "description": "HTML, CSS y Laravel",
  "start_date": "2026-12-01",
  "end_date": "2027-02-28",
  "capacity": 25
}
```

Devuelve `201 Created`.

## Endpoints

La URL base local es `http://localhost/api`.

| Método | Endpoint | Protección | Descripción |
|---|---|---|---|
| `POST` | `/api/register` | Pública | Registra un usuario y devuelve un token |
| `POST` | `/api/login` | Pública | Inicia sesión y devuelve un token |
| `POST` | `/api/logout` | Bearer token | Invalida el token actual |
| `GET` | `/api/user` | Bearer token | Devuelve el usuario autenticado |
| `GET` | `/api/academies` | Bearer token | Lista todas las academias |
| `POST` | `/api/academies` | Bearer token | Crea una academia |
| `GET` | `/api/academies/{academy}` | Bearer token | Muestra una academia |
| `PUT/PATCH` | `/api/academies/{academy}` | Propietario | Actualiza una academia |
| `DELETE` | `/api/academies/{academy}` | Propietario | Elimina una academia |
| `GET` | `/api/academy/{academy}/courses` | Pública | Lista los cursos de una academia |
| `GET` | `/api/courses` | Bearer token | Lista todos los cursos |
| `POST` | `/api/courses` | Propietario | Crea un curso en una academia propia |
| `GET` | `/api/courses/{course}` | Bearer token | Muestra un curso |
| `PUT/PATCH` | `/api/courses/{course}` | Propietario | Actualiza un curso |
| `DELETE` | `/api/courses/{course}` | Propietario | Elimina un curso |
| `GET` | `/api/course/{course}/students` | Bearer token | Lista los estudiantes matriculados |
| `POST` | `/api/courses/{course}/enroll/{student}` | Propietario | Inscribe a un estudiante |
| `DELETE` | `/api/courses/{course}/unenroll/{student}` | Propietario | Da de baja a un estudiante |

## Códigos de estado HTTP

| Código | Significado |
|---|---|
| `200` | Petición correcta |
| `201` | Recurso creado |
| `204` | Recurso eliminado sin contenido |
| `401` | Token ausente, inválido o credenciales incorrectas |
| `403` | Usuario sin permiso para realizar la operación |
| `404` | Recurso no encontrado |
| `409` | Conflicto, como una matrícula duplicada o curso completo |
| `422` | Error de validación |

## Validación y autorizaciones

Laravel valida los datos recibidos antes de ejecutar las operaciones.

- `register`: `name`, `email` y `password` son obligatorios; la contraseña requiere mínimo 8 caracteres y confirmación.
- Academy: `name`, `address`, `phone` y `email` son obligatorios; `description` es opcional.
- Course: `academy_id`, `name`, `start_date`, `end_date` y `capacity` son obligatorios; `end_date` debe ser posterior a `start_date`.
- Solo el propietario de una academia puede actualizarla, eliminarla o gestionar sus cursos.
- Un estudiante no puede matricularse dos veces en el mismo curso.
- No se permiten matrículas si el curso ha alcanzado su capacidad máxima.

## Pruebas con Postman

1. Crea una colección llamada `Academias API`.
2. Configura la variable `base_url` con `http://localhost/api`.
3. Registra un usuario con `POST /register`.
4. Copia el token recibido.
5. En las peticiones protegidas, selecciona el tipo de autenticación **Bearer Token** y pega el token.
6. Para peticiones `POST`, `PUT` o `PATCH`, usa **Body → raw → JSON**.
7. Revisa siempre el código HTTP y el JSON devuelto.

## Comandos útiles con Sail

```bash
./vendor/bin/sail up -d
./vendor/bin/sail down
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan route:list
./vendor/bin/sail artisan route:clear
./vendor/bin/sail artisan tinker
./vendor/bin/sail mysql
./vendor/bin/sail artisan test
```
