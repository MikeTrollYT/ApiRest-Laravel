# Proyecto: hola-laravel

Aplicación de prácticas del curso de Laravel (CRUD de productos con categorías y autenticación, más un servicio web API REST).
Sigue siempre las convenciones y la forma de trabajar descritas en este archivo, que reflejan lo que se enseña en el curso.

## Contexto y forma de trabajar

- Soy estudiante: el código que escribas debe ser **sencillo, didáctico y fiel a lo que se explica en el curso**. No uses patrones avanzados (repositorios, servicios, DTOs, Livewire, Inertia, API Resources, etc.) salvo que lo pida expresamente.
- **Explica brevemente qué hace cada cosa** que añadas (rutas, métodos, directivas Blade, migraciones...). Prefiero entenderlo antes que copiarlo.
- Idioma: responde y comenta el código en **español**. Nombres de clases, tablas, columnas, rutas y variables en **inglés** (como en las prácticas: `Product`, `products`, `name`, `price`). Esto incluye los campos de los JSON de la API (`name`, `price`, no `nombre`, `precio`).
- Antes de hacer cambios grandes, di qué archivos vas a tocar.
- Si algo del enunciado no está claro, pregunta en vez de inventar.

## Stack

- Laravel 13 (requiere PHP 8.3 o superior)
- Entorno: **Docker con Laravel Sail** (PHP, Composer, Node y MySQL van dentro de contenedores)
- Base de datos: MySQL (servicio de Sail). Las versiones recientes de Laravel usan SQLite por defecto, así que `.env` debe tener `DB_CONNECTION=mysql`
- Vistas: **Blade** (renderizado en servidor, arquitectura MVC)
- Frontend: Vite + Tailwind (se cargan con `@vite(['resources/css/app.css', 'resources/js/app.js'])`)
- Autenticación web: **Laravel Breeze** (stack Blade)
- API REST: rutas en `routes/api.php`, respuestas en **JSON**, autenticación con **Laravel Sanctum** (tokens)
- Pruebas de la API: **Postman**
- ORM: **Eloquent** (QueryBuilder solo si Eloquent no basta; SQL crudo casi nunca)

## Comandos (SIEMPRE con Sail)

PHP, Composer, Node y MySQL **no están instalados en la máquina**, así que nunca ejecutes `php`, `artisan`, `npm` o `composer` directamente. Usa el prefijo `./vendor/bin/sail`:

```bash
./vendor/bin/sail up -d                       # Levantar contenedores
./vendor/bin/sail down                        # Pararlos
./vendor/bin/sail php --version               # Versión de PHP del contenedor
./vendor/bin/sail artisan <comando>           # Artisan
./vendor/bin/sail artisan route:list          # Ver rutas registradas
./vendor/bin/sail artisan route:clear         # Limpiar caché de rutas
./vendor/bin/sail artisan migrate             # Lanzar migraciones pendientes
./vendor/bin/sail artisan migrate:fresh --seed  # Reconstruir BD y cargar seeders
./vendor/bin/sail artisan tinker              # Consola interactiva
./vendor/bin/sail artisan install:api         # Habilitar la API (crea routes/api.php e instala Sanctum). Solo una vez
./vendor/bin/sail mysql                       # Consola de MySQL
./vendor/bin/sail npm run dev                 # Vite en vivo mientras se edita CSS/JS
./vendor/bin/sail npm run build               # Compilar versión final de CSS/JS
./vendor/bin/sail composer require <paquete>  # Instalar dependencias PHP
```

- La app se ve en `http://localhost` y la API en `http://localhost/api/...`.
- Comprueba que los contenedores están levantados antes de lanzar comandos artisan.
- `migrate:fresh`, `migrate:reset`, `migrate:rollback` y `db:wipe` son **destructivos**: avísame antes de ejecutarlos.

## Estructura del proyecto

- `app/Http/Controllers/` controladores · `app/Models/` modelos Eloquent
- `routes/web.php` rutas web · `routes/api.php` rutas de la API (se crea con `install:api`) · `routes/auth.php` rutas de Breeze (no tocar salvo necesidad)
- `resources/views/` vistas Blade · `resources/views/layouts/app.blade.php` master layout
- `resources/views/productos/` vistas del recurso products (`index`, `create`, `edit`, `show`)
- `database/migrations/` migraciones · `database/seeders/` seeders
- `config/`, `bootstrap/`, `storage/`, `vendor/`: **no editar** (salvo `config/` si es imprescindible)
- `.env` contiene datos sensibles: **nunca** lo subas a Git ni lo muestres. Verifica que está en `.gitignore`.

## Convenciones de Laravel (convención sobre configuración)

Respeta las convenciones para no tener que configurar nada extra:

- Tabla en **plural y snake_case** (`products`, `categories`); modelo en **singular y CamelCase** (`Product`, `Category`).
- Controlador en singular + `Controller` (`ProductController`).
- Clave primaria `id`; clave foránea `<modelo_en_singular>_id` (`category_id`).
- Tabla pivote en N:N: nombres de los dos modelos en singular, snake_case y **orden alfabético** (`category_product`).
- Si hay que salirse de la convención, indícalo explícitamente (`$table`, `$primaryKey`, segundo parámetro en `hasMany`/`belongsTo`, etc.) y avísame.

## Rutas

- Las rutas web van en `routes/web.php` (las de la API, en `routes/api.php`; ver sección "API REST"). Importa siempre el controlador con `use`.
- Sintaxis: `Route::get('/ruta', [MiController::class, 'metodo'])`.
- **Pon nombre a las rutas** con `->name('...')` y en el código/vistas usa `route('nombre')`, nunca URLs a mano.
- Para CRUD usa `Route::resource('products', ProductController::class)` (7 rutas REST). Para APIs, `Route::apiResource` (5 rutas).
- Nombres REST generados: `products.index`, `products.create`, `products.store`, `products.show`, `products.edit`, `products.update`, `products.destroy`.
- **El orden importa**: Laravel usa la primera ruta que coincide. Las rutas fijas (`/usuario/crear`) van **antes** que las rutas con parámetro (`/usuario/{nombre}`).
- Restringe parámetros cuando convenga: `->whereNumber('id')`, `->whereAlpha('nombre')`, etc.
- Verbos: GET (consultar), POST (crear), PUT/PATCH (actualizar), DELETE (borrar). HTML solo admite GET y POST, así que en formularios se simulan con `@method('PUT')`, `@method('PATCH')` o `@method('DELETE')`.
- Rutas protegidas: middleware `auth`. Ejemplo ya aplicado en el proyecto:

```php
Route::resource('products', ProductController::class)->only(['index', 'show']);

Route::middleware('auth')->group(function () {
    Route::resource('products', ProductController::class)->except(['index', 'show']);
});
```

## Controladores

- Se crean con Artisan: `sail artisan make:controller ProductController --resource` (o `--api` para APIs).
- Heredan de `Controller`. Cada método termina con un `return`: una vista (`view(...)`), una redirección (`redirect()->route(...)`), JSON (`response()->json(...)`) o un string.
- Los datos de formularios se leen con el objeto `Request` inyectado (`$request->input('x')`, `$request->all()`), no con `$_GET`/`$_POST`.
- **Siempre valida en el servidor** con `$request->validate([...])` antes de guardar.
- Patrón habitual en este proyecto:

```php
public function store(Request $request)
{
    $request->validate([
        'name'  => 'required|max:100',
        'price' => 'required|numeric|min:0',
    ]);

    Product::create($request->all());

    return redirect()->route('products.index');
}
```

- Usa `findOrFail($id)` para que un id inexistente dé un 404.
- Pasar datos a la vista: `compact('productos')` o array `['productos' => $productos]` (las formas más usadas).
- Los controladores no llevan SQL: usan los modelos.

## Vistas Blade

- Todas las vistas **heredan del master layout**: `@extends('layouts.app')`, con `@section('title', '...')` y `@section('content') ... @endsection`.
- El layout (`layouts/app.blade.php`) define `@yield('title')`, `@yield('content')` y carga `@vite([...])`.
- Mostrar variables con `{{ $variable }}` (escapa HTML y protege de XSS). Valor por defecto: `{{ $x ?? 'texto' }}`. No uses `<?php ... ?>` ni `echo`.
- Condiciones y bucles con directivas: `@if/@else/@endif`, `@foreach/@endforeach`, `@forelse/@empty`, `@isset`, `@switch`. Dentro de un bucle, `$loop` da información de la iteración.
- Enlaces y formularios con `route('nombre', $parametro)`.
- Los datos de los modelos se acceden como objeto: `$producto->name` (no `$producto['name']`, que era solo para los arrays de prueba).
- Relaciones en vistas: `{{ $producto->category ? $producto->category->name : 'Sin categoría' }}` (la categoría puede ser nula).
- Evita `@php` salvo que sea imprescindible.

### Formularios

Todo formulario debe llevar:

1. `@csrf` (obligatorio en cualquier formulario que modifique datos).
2. `@method('PUT' | 'PATCH' | 'DELETE')` si no es GET/POST, con `method="POST"` en la etiqueta.
3. `old('campo')` en los valores para repoblar tras un error de validación.
4. `@error('campo') <span>{{ $message }}</span> @enderror` junto a cada campo.

```blade
<form method="POST" action="{{ route('products.store') }}">
    @csrf
    <input type="text" name="name" value="{{ old('name') }}">
    @error('name') <span>{{ $message }}</span> @enderror
    <button type="submit">Guardar producto</button>
</form>
```

- Valida también en el cliente (atributos HTML como `required`), pero **nunca como sustituto** de la validación del servidor.
- El borrado se hace con un formulario `POST` + `@method('DELETE')`, nunca con un enlace.

## Base de datos: migraciones y seeders

- Cambios de estructura **siempre por migración**, nunca a mano en MySQL.
- Crear tabla: `sail artisan make:migration create_<tabla>_table` (o `make:model Nombre -m`).
- Modificar una tabla existente: **nueva migración** con `--table=<tabla>`; no edites una migración ya ejecutada (salvo en desarrollo y avisándome, porque implica reconstruir la tabla y perder datos).
- Toda migración necesita `up()` y un `down()` que la revierta correctamente.
- Tipos habituales: `string('name', 100)`, `text('description')->nullable()`, `decimal('price', 8, 2)`, `integer`, `date`, `timestamps()`.
- Claves foráneas: `$table->foreignId('category_id')->nullable()->constrained()->onDelete('set null');`. Usa `onDelete('cascade')` con cuidado.
- Seeders: `sail artisan make:seeder NombreSeeder` (en singular), y regístralos con `$this->call([...])` en `DatabaseSeeder.php`.

## Eloquent (modelos)

- Crear modelo: `sail artisan make:model Product` (añade `-m` si también hace falta migración).
- Define **`$fillable`** con los campos permitidos para asignación masiva (`create()`, `update()`, `fill()`):

```php
class Product extends Model
{
    protected $fillable = ['name', 'description', 'price', 'category_id'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
```

- Métodos habituales: `all()`, `find()`, `findOrFail()`, `where()->get()`, `first()`, `orderBy()`, `create()`, `update()`, `save()`, `delete()`, `count()`, `max()`.
- Relaciones (se definen en **ambos** modelos):
  - 1:1 → `hasOne` / `belongsTo`
  - 1:N → `hasMany` / `belongsTo` (ejemplo del proyecto: `Category` tiene muchos `Product`)
  - N:N → `belongsToMany` en ambos lados; en la tabla pivote se usa `attach()`, `sync()` y `detach()`
- Se accede a una relación como atributo (`$user->articulos`) o como consulta extensible (`$user->articulos()->where(...)->first()`).
- Usa QueryBuilder (`DB::table(...)`) solo para informes o consultas que no encajen en los modelos. SQL crudo solo si no hay otra opción, **siempre con parámetros** (`?`) para evitar inyección SQL.

## Sesiones y autenticación (web)

- Autenticación con **Laravel Breeze** (Blade). Rutas en `routes/auth.php`, vistas en `resources/views/auth/`. No reescribas el login a mano.
- Autenticación = quién eres; autorización = qué puedes hacer.
- En vistas: `@auth ... @endauth` y `@guest ... @endguest`. Usuario actual: `Auth::user()` (o `Auth::check()`).
- El logout de Breeze es **POST** (formulario con `@csrf`), no un enlace.
- Variables flash (duran una petición): `->with('mensaje', '...')` en la redirección y `session('mensaje')` en la vista.
- Los botones de crear/editar/borrar se ocultan a invitados con `@auth`, **y además** las rutas se protegen con el middleware `auth` (ocultar el botón no basta).
- Esto es solo para la parte web (cookies y sesión). La API usa tokens: ver sección siguiente.

## API REST (servicios web)

### Concepto

- Un servicio web (API) es una aplicación pensada para ser usada por **otras aplicaciones** (app móvil, React/Vue, otro servidor), no por personas en un navegador. Cliente y servidor son dos piezas de software distintas e independientes de la plataforma.
- **No tiene vistas ni devuelve HTML**: devuelve datos en **JSON**. Sigue siendo MVC, pero sin la V: rutas + controladores + modelos. El controlador pide los datos al modelo y los devuelve como JSON.
- **REST** está orientado a **recursos**, no a acciones: la URL representa el recurso (`/api/products`, nunca `/api/getProducts` ni `/api/obtenerProductos`) y la acción se indica con el **verbo HTTP**.
- Una API es **RESTful** si respeta estrictamente esos principios y responde en JSON.
- SOAP (XML, WSDL) es tecnología heredada: **no se usa** en este proyecto. Tampoco GraphQL, WebSocket, MQTT ni gRPC (no se ven en el curso).

### Las 5 operaciones (sin `create` ni `edit`, que solo servían para mostrar formularios)

| Operación | Verbo       | Ruta                | Qué hace el método del controlador |
|-----------|-------------|---------------------|------------------------------------|
| `index`   | GET         | `/api/products`     | Devuelve JSON con la lista de productos (o un error) |
| `show`    | GET         | `/api/products/{id}`| Devuelve JSON con el producto pedido (o un error) |
| `store`   | POST        | `/api/products`     | Recibe JSON, crea el producto y devuelve **201 Created** (o un error) |
| `update`  | PUT / PATCH | `/api/products/{id}`| Recibe JSON, actualiza y devuelve los datos modificados (o un error) |
| `destroy` | DELETE      | `/api/products/{id}`| Elimina y devuelve **204 No Content** o mensaje de éxito (o un error) |

- PUT suele usarse para reemplazar el objeto entero y PATCH para modificar solo algunos campos.
- Respeta esta convención de verbos/rutas: cualquier programador sabe por convención que un POST a `/api/products` crea un producto.

### Puesta en marcha

1. Habilitar la API **una sola vez**: `./vendor/bin/sail artisan install:api`. Crea `routes/api.php` e instala y configura **Laravel Sanctum**. Todas las rutas de ese archivo llevan automáticamente el prefijo `/api/` (ej. `http://localhost/api/products`).
2. Crear el controlador con `--api` (sin `create` ni `edit`): `./vendor/bin/sail artisan make:controller ProductController --api`.
3. Declarar las 5 rutas de una vez en `routes/api.php`:

```php
use App\Http\Controllers\ProductController;

Route::apiResource('products', ProductController::class);
```

> ⚠️ **Aviso (no está en los apuntes, avísame antes de decidir):** en este proyecto ya existe un `ProductController` para la parte web, y `apiResource` genera los mismos nombres de ruta (`products.index`, ...). Si hace falta una API de `products` junto a la web, **no sobrescribas ni mezcles** el controlador web: pregúntame cómo prefiero separarlos (por ejemplo, otro controlador en `App\Http\Controllers\Api` y nombres de ruta distintos).

### Controlador API

- Dentro de los métodos **no se usa `return view(...)` ni `redirect()`**: se devuelve JSON.
- Se puede devolver el modelo o la colección y Laravel lo convierte a JSON, pero en las prácticas se usa `response()->json(...)` para que sea explícito, con su **código de estado**:

```php
public function index()
{
    $products = Product::all();
    return response()->json($products);
    // También valdría `return Product::all();`: Laravel lo convierte a JSON
}

public function show($id)
{
    $product = Product::findOrFail($id); // 404 si no existe
    return response()->json($product);
}

public function store(Request $request)
{
    $request->validate([
        'name'  => 'required|max:100',
        'price' => 'required|numeric|min:0',
    ]);

    $product = Product::create($request->all());

    return response()->json($product, 201); // 201 = Created
}
```

- **Sigue validando con `$request->validate([...])`**, igual que en la parte web. En una API, si la validación falla Laravel devuelve **automáticamente un JSON con error 422** y los detalles, en lugar de redirigir: no hace falta código extra.
- Códigos de estado habituales: `200` OK, `201` creado, `204` sin contenido (tras borrar), `401` no autenticado, `404` no encontrado, `422` validación fallida.
- En una API **no hay** `@csrf`, `old()`, `@error`, sesión ni variables flash (`->with()`): nada de eso aplica.

### Autenticación con Laravel Sanctum (tokens)

- En una API **no hay estado (stateless)** y no se puede asumir que el cliente maneje cookies, así que no se usa la sesión de Breeze. Se usan **tokens de acceso**: tras identificarse, el servidor emite un token y el cliente lo envía en cada petición.
- Sanctum ya queda instalado y configurado por `install:api`. No añadas otro sistema de autenticación para la API.
- **Login** (POST `/api/login` con `email` y `password`): comprueba las credenciales y, si son correctas, genera el token:

```php
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

public function login(Request $request)
{
    $request->validate([
        'email'    => 'required|email',
        'password' => 'required',
    ]);

    $user = User::where('email', $request->email)->first();

    if (! $user || ! Hash::check($request->password, $user->password)) {
        return response()->json(['message' => 'Credenciales incorrectas'], 401);
    }

    // Generamos el token con Sanctum
    $token = $user->createToken('token_de_acceso')->plainTextToken;

    // Devolvemos el token al cliente (app móvil, React, etc.)
    return response()->json(['token' => $token]);
}
```

- **Rutas protegidas** en `routes/api.php`, con el middleware `auth:sanctum` (en la web es `auth`):

```php
Route::middleware('auth:sanctum')->group(function () {
    // Estas rutas requieren un token válido
    Route::apiResource('products', ProductController::class);
});
```

- Sin token (o con uno inválido) la API responde **401 Unauthorized**.
- El cliente debe enviar **obligatoriamente** la cabecera: `Authorization: Bearer <token>`.
- Para saber quién hace la petición (y autorizar si puede editar o borrar un recurso) se usa `$request->user()` o `Auth::user()`, igual que en la web.

### Probar la API con Postman

- Se prueba con **Postman** (app de escritorio recomendada). Si aparece el asistente de IA, se ignora: ve a la interfaz clásica (`File -> New Postman Window`).
- Organiza las peticiones en una **colección** (ej. `Tienda API`) con "Add request". La URL base de la API en local es `http://localhost/api`.
- **GET**: elige el verbo GET, escribe la URL (`http://localhost/api/products`) y pulsa *Send*.
- **POST/PUT/PATCH con datos**: pestaña *Body* → *raw* → *JSON*, y escribe el JSON (con campos en inglés, igual que las columnas):

```json
{
  "name": "Wireless mouse",
  "description": "Optical mouse with USB",
  "price": 25.90
}
```

- **DELETE**: elige el verbo DELETE sobre `/api/products/{id}`.
- Para rutas protegidas: primero haz POST a `/api/login`, copia el token y pégalo en la autenticación *Bearer Token* de la petición (o en la cabecera `Authorization: Bearer <token>`).
- Revisa siempre el **código de estado** y el JSON de la respuesta.
- Si te ayudo a generar un archivo `.json` de colección para importarlo en Postman (*Import*), basa los endpoints y campos en la estructura real de las tablas del proyecto y no inventes endpoints que no existan en `routes/api.php`.

## Reglas de oro

- No inventes rutas, métodos ni clases de Laravel: si dudas, consulta la documentación oficial (https://laravel.com/docs) o pregúntame.
- No edites `vendor/`, `storage/` ni `bootstrap/`.
- No añadas paquetes de Composer/npm sin preguntarme (Sanctum ya viene con `install:api`; no uses Passport, JWT ni similares).
- Tras cambiar rutas, comprueba con `sail artisan route:list` (y `route:clear` si no aparecen).
- Tras cambiar CSS/JS, recuerda `sail npm run dev` (desarrollo) o `sail npm run build` (versión final).
- No ejecutes comandos destructivos sobre la BD sin confirmación.
- En la API: devuelve siempre JSON con el código de estado adecuado, valida en el servidor y protege las rutas con `auth:sanctum` (no uses `redirect()`, `view()` ni sesiones).
- Mantén el código limpio y comentado de forma breve, en español, siguiendo el estilo de las prácticas.