# Matecosmos

[![CI](https://github.com/A6u5/matecosmos/actions/workflows/ci.yml/badge.svg)](https://github.com/A6u5/matecosmos/actions/workflows/ci.yml)
![PHP 8.3](https://img.shields.io/badge/PHP-8.3-777bb4)
![Laravel](https://img.shields.io/badge/Laravel-API-ff2d20)
![Symfony 7.4](https://img.shields.io/badge/Symfony-7.4-000000)
![Next.js 16](https://img.shields.io/badge/Next.js-16-000000)
![WooCommerce](https://img.shields.io/badge/WooCommerce-headless-96588a)
![License MIT](https://img.shields.io/badge/license-MIT-green)

**E-commerce headless de mates, termos y accesorios para el mercado argentino.**
WordPress + WooCommerce administra el catálogo, el contenido y los pedidos; una API en Laravel orquesta pagos, emails y envíos; un microservicio en Symfony calcula el costo de envío; y la tienda se construye en Next.js.

> Proyecto de portfolio. La marca, los productos y los precios son ficticios. Los pagos funcionan en **modo de prueba** de Mercado Pago: no se mueve dinero real.

![Portada de la tienda](docs/screenshots/01-home.png)

## Qué demuestra este proyecto

- **Arquitectura headless con WordPress:** el catálogo, el blog, los banners y los testimonios se editan en WordPress y se consumen por API. Incluye plugins propios con endpoints REST protegidos por token, tipos de contenido propios y un bloque de Gutenberg propio.
- **API en Laravel como capa intermedia (BFF):** valida los datos, crea los pedidos en WooCommerce, integra Mercado Pago Checkout Pro, envía emails y expone un panel de gestión.
- **Microservicio en Symfony:** calcula el envío por código postal con zonas, plazos y envío gratis desde un monto.
- **Frontend en Next.js 16:** App Router, Cache Components, carrito persistente, checkout con costo de envío en vivo, SEO (metadatos, sitemap, datos estructurados) y accesibilidad.
- **Calidad y seguridad:** tests automáticos (PHPUnit), integración continua con GitHub Actions, límites de uso por IP, CORS restringido, validación de monto y moneda antes de marcar un pago como aprobado, y cero secretos en el repositorio.
- **Todo corre con un solo `docker compose up`.**

## Capturas

| Tienda | Detalle de producto |
|---|---|
| ![Catálogo](docs/screenshots/02-catalogo.png) | ![Producto](docs/screenshots/05-producto.png) |

| Checkout con envío | Pago con Mercado Pago |
|---|---|
| ![Checkout](docs/screenshots/06-checkout.png) | ![Mercado Pago](docs/screenshots/07-mercadopago.png) |

| Estado del pedido | Email de confirmación (Mailpit) |
|---|---|
| ![Pedido](docs/screenshots/08-pedido-pagado.png) | ![Email](docs/screenshots/09-email.png) |

| Panel de gestión (Laravel) | Bloque propio en WordPress |
|---|---|
| ![Panel](docs/screenshots/10-panel-admin.png) | ![Gutenberg](docs/screenshots/11-wordpress-bloque.png) |

## Arquitectura

```mermaid
flowchart LR
    C([Cliente]) --> N["Next.js<br/>tienda :3000"]
    N -->|API REST| L["Laravel<br/>API y panel :8000"]
    L -->|Store API y plugins REST| W["WordPress + WooCommerce<br/>:8080"]
    L -->|cotiza envío| S["Symfony<br/>envíos :8001"]
    L -->|Checkout Pro| M["Mercado Pago<br/>(modo prueba)"]
    L -->|SMTP| P["Mailpit<br/>:8025"]
    W --- D1[("MySQL<br/>WordPress")]
    L --- D2[("MySQL<br/>Laravel")]
```

### Qué pasa cuando alguien compra

```mermaid
sequenceDiagram
    actor C as Cliente
    participant N as Next.js
    participant L as Laravel
    participant W as WooCommerce
    participant S as Symfony
    participant M as Mercado Pago

    C->>N: Completa el checkout
    N->>L: POST /api/orders
    L->>W: Crea el pedido (pendiente)
    L->>S: Cotiza el envío (CP, subtotal, unidades)
    S-->>L: Costo y plazo
    L->>W: Agrega el envío al pedido
    L->>M: Crea la preferencia de pago
    L-->>N: uuid del pedido
    N->>C: Página del pedido con botón "Pagar"
    C->>M: Paga en Mercado Pago
    loop Cada 4 segundos
        N->>L: GET /api/orders/{uuid}
        L->>M: Busca el pago por referencia
    end
    L->>L: Valida monto y moneda
    L->>W: Marca el pedido como pagado
    L-->>C: Email "Pago confirmado"
```

Decisiones de diseño:

- **Laravel entre Next.js y WooCommerce.** El navegador nunca habla con WordPress. Laravel valida, cachea el contenido, protege las credenciales y define el contrato de la API.
- **Plugins REST propios con token compartido** en lugar de claves de WooCommerce: acotan el acceso a exactamente lo necesario (crear pedido, registrar pago, agregar envío, leer stock).
- **El monto lo decide el servidor.** El navegador solo manda productos y cantidades: precios y envío se calculan del lado del servidor, y un pago se acepta solo si el monto y la moneda coinciden con el pedido.
- **Consulta periódica en vez de webhooks.** Mercado Pago no acepta `localhost` como URL de retorno ni de notificación, así que la página del pedido consulta el estado. En producción conviene sumar el webhook (ver "Próximos pasos").
- **Un servicio separado para el envío** (Symfony): una regla de negocio con su propio ciclo de tests, que puede crecer (transportistas, tarifas) sin tocar el resto.

## Decisiones técnicas

Lo que elegí, por qué, y qué cambiaría en producción.

**WordPress/WooCommerce como backend headless, no como tema clásico.**
Quería que quien administra la tienda siga usando lo que ya conoce (productos, pedidos, entradas de blog), y que la tienda pública sea una app moderna aparte. Next.js consume los datos por API, así que el diseño no queda atado a un tema de WordPress. El contenido editable (banners, testimonios, blog y el bloque "Consejo matero") vive en WordPress como tipos de contenido propios, sin tocar el código.

**Laravel en el medio, en lugar de llamar a WooCommerce directo desde el navegador.**
Next.js nunca habla con WordPress. Todo pasa por Laravel, que valida los datos, arma la respuesta que necesita la tienda y guarda las credenciales. Así las claves de WooCommerce y el token de Mercado Pago viven solo en el backend, y el frontend recibe únicamente lo que puede mostrar.

**El costo de envío es un microservicio en Symfony.**
Es una regla de negocio con entrada y salida claras (código postal e ítems → costo, zona y plazo), sin base de datos y fácil de probar aparte. Separarlo muestra cómo dos frameworks PHP pueden colaborar por HTTP, y deja cambiar las tarifas sin tocar la API principal. Si el servicio no responde, el pedido se cancela en WooCommerce en lugar de quedar a medias.

**Confirmación de pago por consulta (polling), no por webhook.**
La página del pedido pregunta a Laravel cada 4 segundos, y Laravel consulta a Mercado Pago por la referencia del pedido. Antes de marcar un pedido como pagado valida el estado, el monto y la moneda. La actualización se hace con una operación atómica, así el email de "pago confirmado" sale una sola vez aunque lleguen consultas en paralelo. Elegí polling porque un webhook necesita una URL pública y este proyecto corre en local. **En producción usaría un webhook** (`notification_url`), que además permite confirmar pagos asíncronos como efectivo o transferencia.

**El plugin de WordPress se protege con un token compartido.**
Laravel usa un plugin propio para crear pedidos y cambiar su estado. Ese plugin solo acepta pedidos que traigan el token secreto (`X-Matecosmos-Token`). Sin él, nadie de afuera puede marcar un pedido como pagado.

**Seguridad pensada desde el principio, no al final.**
CORS limitado al origen de la tienda, límites de uso por ruta (crear pedidos es más restrictivo que consultar el catálogo), panel `/admin` con credenciales que, si no están configuradas, lo dejan bloqueado, y WordPress endurecido (sin listado público de usuarios, sin XML-RPC, sin edición de archivos desde el panel). El repositorio no incluye secretos: los `.env` están ignorados y hay un `.env.example` de cada servicio.

**Todo levanta con Docker Compose y se prueba en CI.**
Un solo comando arranca los siete servicios, incluyendo Mailpit para ver los emails sin enviar nada real. GitHub Actions corre los tests de Laravel y Symfony, el estilo de código, el lint y el build del frontend en cada push, para que un cambio que rompe algo se note enseguida.

**Rendimiento: caché donde importa.**
El contenido del blog y de la portada se cachea 60 segundos en Laravel, y las imágenes de producto se sirven en varios tamaños (`srcset`) para que el navegador descargue solo el que necesita.

## Stack

| Capa | Tecnología |
|---|---|
| Tienda | Next.js 16 (App Router, Cache Components), React 19, Tailwind CSS 4, TypeScript |
| API y panel | Laravel (PHP 8.3), Blade, PHPUnit |
| Envíos | Symfony 7.4, PHPUnit |
| CMS y e-commerce | WordPress, WooCommerce, plugins propios (PHP) |
| Datos | MySQL 8 (una base para WordPress y otra para Laravel) |
| Pagos | Mercado Pago Checkout Pro (modo de prueba) |
| Emails | Laravel Mail + Mailpit |
| Infraestructura | Docker Compose, GitHub Actions |

## Puesta en marcha

Requisitos: **Docker** con Docker Compose y **Git**. No hace falta instalar PHP ni Node.

```bash
git clone https://github.com/A6u5/matecosmos.git
cd matecosmos

# 1) Variables de entorno
cp .env.example .env
cp backend/.env.example backend/.env
# Generá un token compartido y pegalo en MATECOSMOS_API_TOKEN, en AMBOS archivos:
openssl rand -hex 24

# 2) Levantar todo (la primera vez tarda unos minutos)
docker compose up -d --build

# 3) Preparar Laravel
docker compose exec laravel php artisan key:generate
docker compose exec laravel php artisan migrate
```

Completá además en `backend/.env`:

- `ADMIN_PASSWORD`: contraseña del panel `/admin`.
- `MP_ACCESS_TOKEN`: el Access Token de las **credenciales de prueba** de tu aplicación de Mercado Pago (<https://www.mercadopago.com.ar/developers/panel/app>). Nunca uses las credenciales de producción.

### Preparar WordPress (una sola vez)

1. Entrá a <http://localhost:8080> y completá la instalación.
2. En **Ajustes → Enlaces permanentes** elegí **Nombre de la entrada**.
3. Instalá y activá **WooCommerce**. En **WooCommerce → Ajustes → General** configurá la moneda en **Peso argentino (ARS)** con **0 decimales**.
4. En **Plugins**, activá los plugins propios: **Matecosmos - API de pedidos**, **Matecosmos - Contenido** y **Matecosmos - Seguridad**. El de contenido crea artículos, un banner y testimonios de ejemplo.
5. En **Productos → Importar**, cargá `seed/matecosmos-productos.csv` (17 productos con variaciones).
6. Opcional, para las fotos: dejá imágenes `SKU.jpg` en `wordpress/wp-content/matecosmos-imagenes/` y corré **Herramientas → Matecosmos: imágenes** (activá el plugin *Matecosmos - Importador de imágenes*). Las fotos no se incluyen en el repositorio; sin ellas la tienda muestra un ícono de mate.

### Direcciones

| Servicio | URL |
|---|---|
| Tienda | <http://localhost:3000> |
| API de Laravel | <http://localhost:8000/api/products> |
| Panel de gestión | <http://localhost:8000/admin> (usuario y contraseña de `backend/.env`) |
| WordPress | <http://localhost:8080/wp-admin> |
| Servicio de envíos | <http://localhost:8001/health> |
| Emails de prueba | <http://localhost:8025> |

## Probar una compra de punta a punta

1. Agregá productos al carrito y andá al checkout. Al escribir el código postal aparece el costo de envío.
2. Tras confirmar, llegás a la página del pedido y recibís el email "Recibimos tu pedido" en Mailpit.
3. Tocá **Pagar con Mercado Pago** y pagá en una ventana de incógnito con la **cuenta de prueba** del comprador y una tarjeta de prueba (titular `APRO` para pago aprobado). Los datos de prueba están en el panel de tu aplicación, en *Credenciales de prueba*.
4. La página del pedido pasa sola a "¡Pago recibido!", llega el email "Pago confirmado", el pedido queda en *Procesando* en WooCommerce y el panel `/admin` suma la venta.

### Modo demo sin Mercado Pago

La pantalla de pagos de prueba de Mercado Pago a veces falla según el navegador. Para demostrar el resto del flujo, hay un comando que aprueba un pedido **solo en entorno local** (se niega a correr si `APP_ENV` no es `local`):

```bash
docker compose exec laravel php artisan orders:simulate-payment <uuid-o-número-de-pedido>
```

Recorre el mismo camino que un pago real hacia WooCommerce y el email. La integración real con Mercado Pago está cubierta por los tests.

## Tests y calidad

```bash
make test            # PHPUnit: Laravel y Symfony
make lint            # estilo de Laravel (Pint) y Next.js (ESLint)
```

La integración continua (GitHub Actions) corre en cada push: estilo y tests de Laravel, tests de Symfony, lint, tipos y build de Next.js, y sintaxis de los plugins de WordPress.

Los tests de Laravel simulan WordPress, Mercado Pago y el servicio de envíos con `Http::fake`, y cubren entre otros: creación del pedido y del link de pago, aprobación con validación de monto, un solo email de pago aunque se consulte varias veces, envío gratis, cancelación del pedido si falla la cotización, panel protegido por contraseña, CORS y límites de uso.

## Estructura

```
├── backend/      Laravel: API, pagos, emails, panel /admin
├── shipping/     Symfony: cotización de envío
├── frontend/     Next.js: tienda
├── wordpress/
│   └── wp-content/plugins/
│       ├── matecosmos-pedidos/     API de pedidos, pagos, envío y stock
│       ├── matecosmos-contenido/   banners, testimonios y bloque "Consejo matero"
│       └── matecosmos-seguridad/   endurecimiento básico de WordPress
├── seed/         CSV con los productos de ejemplo
├── docs/         capturas de pantalla
└── docker-compose.yml
```

## API de Laravel

| Método | Ruta | Descripción |
|---|---|---|
| GET | `/api/products`, `/api/products/{slug}` | Catálogo desde WooCommerce |
| GET | `/api/content/home`, `/api/content/posts`, `/api/content/posts/{slug}` | Banner, testimonios y blog desde WordPress (con caché) |
| POST | `/api/shipping/quote` | Cotiza el envío para el checkout |
| POST | `/api/orders` | Crea el pedido, suma el envío y genera el link de pago |
| GET | `/api/orders/{uuid}` | Estado del pedido; confirma el pago si Mercado Pago lo aprobó |

## Seguridad

- Sin secretos en el repositorio: `.env` y `backend/.env` están ignorados; solo se versionan archivos `.env.example`.
- El Access Token de Mercado Pago vive únicamente en `backend/.env`; el navegador nunca lo ve.
- Los endpoints de WordPress exigen un token compartido comparado en tiempo constante (`hash_equals`).
- Límites de uso por IP con contadores separados, CORS limitado a la tienda y cabeceras de seguridad en Next.js.
- WordPress: sin listado público de usuarios, sin XML-RPC, sin editor de archivos en el panel.
- El panel `/admin` usa autenticación HTTP con límite de intentos y queda bloqueado si no hay contraseña configurada.

## Limitaciones y próximos pasos

- Pagos en modo de prueba; falta el webhook de Mercado Pago para producción (hoy se consulta el estado desde la página del pedido).
- Los emails se envían en la misma petición; en producción irían a una cola.
- Las tarifas de envío son de ejemplo.
- Sin cuentas de usuario, cupones ni reseñas.
- Sin despliegue público: se ejecuta en local con Docker.

## Créditos

- Las fotos de productos son de sus autores y no se incluyen en el repositorio:
https://www.mercadolibre.com.ar/yerbera-y-azucarera-stanley/up/MLAU3149213235
https://acdn-us.mitiendanube.com/stores/002/214/302/products/059031-eda3419d23657539a617588121347269-1024-1024.webp
https://www.matespremiumrosario.com/combos-materos/
https://www.mercadolibre.com.ar/yerbera-stanley-the-stay-fresh-500gr-acero-inoxidable-con-despolvillador-original-verde/p/MLA46210780
https://www.camperoarg.com.ar/productos/combo-matero-imperial-negro-termo-canasta-latas/
https://www.mercadolibre.com.ar/cepillo-limpia-bombillas-y-sorbetes-reutilizables-x-50-unid/up/MLAU322164024
https://www.mercadolibre.com.ar/matera-cuero-ecologico-gamuzado-canasta/p/MLA80276609
https://www.mercadolibre.com.ar/set-de-yerbero-y-azucarero-cuero-vacuno-las-carretas-cueros-marron-chocolate/p/MLA61928124
https://www.mercadolibre.com.ar/bombilla-mate-acero-inoxidable-resorte-desmontable-16cm/up/MLAU3915223861
https://www.mercadolibre.com.ar/bombilla-pico-loro-acero-inoxidable-filtro-pala-cuchara-gr/p/MLA2118478138
https://www.mercadolibre.com.ar/termo-acero-mate-system-bombilla-acero-inoxidable-doble-capa-termica-1-l/p/MLA80587245
https://matesrosario.com/es/productos/mate-de-algarrobo-premium-ranchero/
https://www.ragnarokstore.com.ar/mates/mate-acero
https://estilopersonalizado.com/producto/funda-para-termo-estampa-magnolia/
https://www.mercadolibre.com.ar/mate-artesanal-ceramica-esmaltada-c-caja-y-bolsa-p-regalo/up/MLAU3827136517
https://www.mercadolibre.com.ar/mate-imperial-roma-calabaza-personalizado-cuero-repujado/up/MLAU3880484672

- Tipografías: Unbounded y Onest (Google Fonts, licencia SIL OFL).

## Licencia

[MIT](LICENSE) © 2026 Agustín Torres
