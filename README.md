# Sistema de gestión · Asociación Qory Maky

Sistema web de la **Asociación de Productores de Derivados Lácteos “Qory Maky”**, que elabora **queso pasteurizado** y **queso Paria**. Controla el flujo completo:
**acopio de leche (20 proveedores) → producción por lotes → inventario → ventas**, con el pago semanal y mensual de cada ganadero.

Laravel 12 · PHP 8.2+ · MySQL (XAMPP) o SQLite · Bootstrap 5

## Cómo encenderlo

Necesitas **PHP 8.2+**. Si usas MySQL, enciéndelo en XAMPP y crea una base vacía con el nombre de `DB_DATABASE` en `.env`.

```bash
php artisan sistema:preparar   # crea o actualiza la base de datos SIN borrar tus datos
php artisan serve              # abrir http://127.0.0.1:8000
```

En Windows basta con hacer doble clic en `instalar.bat`: hace los dos pasos y abre el navegador. **Úsalo siempre al recibir una versión nueva** para que la base de datos quede actualizada.

- **Empezar con el sistema vacío** (sin recepciones ni ventas de ejemplo): pon `SEED_DEMO=false` en `.env` y ejecuta `php artisan migrate:fresh --seed` (¡esto sí borra todo y reinicia!).
- **MySQL:** en `.env` usa `DB_CONNECTION=mysql`, `DB_DATABASE=...`, `DB_USERNAME=root`, `DB_PASSWORD=`. **SQLite:** `DB_CONNECTION=sqlite` (el archivo se crea solo).
- **Pruebas:** `php artisan test` (35 pruebas). Bootstrap se carga por internet.
- **Si algo falla:** `php diagnostico.php` revisa PHP, extensiones, `.env`, base de datos y permisos, y dice cómo arreglarlo.
- **Para publicarlo en un servidor real:** genera otra clave con `php artisan key:generate`, pon `APP_DEBUG=false` y cambia las contraseñas.

## Personalizar

- **Nombre y datos de la asociación, precio por litro sugerido:** `config/planta.php`.
- **Logo:** guarda tu imagen como `public/img/logo.png` y aparece sola en el menú y en el inicio de sesión.
- **Colores:** variables al inicio de `resources/views/partials/tema.blade.php` (verde pasto y dorado).

## Usuarios de demostración (contraseña: `password`)

| Rol | Correo | Acceso |
|---|---|---|
| admin | admin@lacteos.test | Todo, incluido anular ventas |
| recepcion | recepcion@lacteos.test | Proveedores y recepción de leche |
| produccion | produccion@lacteos.test | Quesos y lotes de producción |
| ventas | ventas@lacteos.test | Clientes y ventas |

Todos ven el Panel. **Cambia las contraseñas antes de usarlo en serio.**

## Uso diario del acopio

1. **Proveedores:** los 20 ganaderos con su documento, zona, teléfono y **precio pactado por litro**. Los nombres que trae el sistema son de ejemplo: edítalos o cámbialos en `database/seeders/DatabaseSeeder.php`.
2. **Recepción de leche:** cada día se anota por proveedor, en una sola fila: **litros, precio por litro (S/ 1.30), grasa y acidez medidas ese día**. El sistema indica en el momento si la leche queda **Aprobada o Rechazada** y calcula el pago del día.
   Ejemplo: el lunes Juan entrega 50 L, con grasa 3.4 % y acidez 15 °D → aprobada → 50 × 1.30 = **S/ 65.00**. Si el martes su acidez sale fuera de rango, ese día queda rechazada, no entra al inventario y no se paga.
3. Arriba están los días de la semana (lunes a domingo): se elige el día y se pulsa **Guardar este día**. En cada fila se ve el **pago del día** y el **pago mensual** del proveedor; en las pestañas de arriba, los litros de cada día.

## Módulos

| Módulo | Qué hace |
|---|---|
| Proveedores | CRUD de los 20 ganaderos, precio pactado, litros y pago del mes |
| Recepción de leche | Planilla por día: litros, grasa y acidez diarias, aprobado/rechazado, pago del día y del mes |
| Quesos y lotes | Catálogo fijo (pasteurizado y Paria, con nombre, unidad, precio y litros por kg editables); cada lote descuenta leche y suma queso |
| Clientes y ventas | Venta con varios productos, comprobante imprimible, **edición** (recalcula stock) y anulación |

## Reglas de negocio

| ID | Regla |
|---|---|
| RB-01 | **Cada día** la leche se aprueba solo con acidez 14–18 °D y grasa ≥ 2.8 %. La temperatura es opcional: si se mide, debe ser ≤ 10 °C |
| RB-02 | Solo la leche aprobada entra al inventario y se paga (litros × precio) |
| RB-03 | No se produce con más leche de la disponible |
| RB-04 | No se vende más de lo que hay en stock |
| RB-05 | Anular una venta (solo admin) devuelve el stock |
| RB-06 | Proveedores, clientes y quesos con historial no se eliminan: se desactivan |
| RB-07 | Una recepción solo se edita o elimina si su leche no se usó en producción |
| RB-08 | Un lote solo se edita o elimina si su queso no se vendió |

> Los límites de RB-01 y los litros de leche por kg de queso (`Quesos`) son **valores de ejemplo**: confírmalos con los procedimientos reales de la asociación.

## Si ves «500 Server Error»

| Causa | Solución |
|---|---|
| La base de datos es de una versión anterior | `php artisan sistema:preparar` (no borra datos) |
| MySQL apagado o base inexistente | Enciende MySQL en XAMPP y crea la base con el nombre de `DB_DATABASE` |
| Falta el archivo `.env` | Se crea solo al abrir el sistema. Si no, `copy .env.example .env` |
| Cambiaste `.env` y no se nota | `php artisan config:clear` |
| Otra causa | Ejecuta `php diagnostico.php`. También puedes abrir `storage/logs/laravel.log`: la última línea dice el error real |

## Estructura

```
routes/web.php          rutas y permisos por rol
app/Http/Controllers/   reciben la petición, validan y delegan
app/Services/           lógica de negocio con transacciones (Recepción, Producción, Venta, Inventario)
app/Console/Commands/   sistema:preparar y sistema:estado
app/Models/             Eloquent
config/planta.php       nombre de la asociación y datos de pantalla
database/               migraciones y datos iniciales
resources/views/        pantallas Blade
tests/Feature/          pruebas automatizadas
docs/                   especificación de lo que falta (fase 2)
```

## Lo que falta (fase 2)

Insumos y recetas, pagos y saldos a ganaderos, ventas a crédito, control de calidad por lote, equipos y gastos. Está especificado en `docs/AMPLIACION_MODULOS_PLANTA.md`.
