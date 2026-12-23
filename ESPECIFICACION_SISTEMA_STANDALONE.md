# Especificación Técnica y Funcional: Sistema Standalone "The Love Language" (EN / ES)

**Versión base de referencia:** `tll-plugin` v1.5.5  
**Objetivo:** Construir un sistema web 100% independiente (**standalone**, sin WordPress) que replique toda la funcionalidad, datos, lógica de negocio, pasarelas de pago, API de miembros y panel de administración del plugin original, completamente bilingüe (**Inglés y Español**) y optimizado para funcionar en un **hosting compartido estándar (cPanel / LAMP)**.

---

## 1. Requisitos de Entorno (Hosting Compartido)

Para garantizar compatibilidad total con cualquier hosting compartido económico (cPanel, DirectAdmin, Plesk) sin depender de Node.js, Docker, Redis ni procesos demonio:

| Componente | Requisito | Notas para Hosting Compartido |
| :--- | :--- | :--- |
| **Lenguaje Backend** | PHP 8.0+ (recomendado 8.1 o 8.2) | Extensiones estándar: `pdo_mysql`, `curl`, `mbstring`, `json`, `openssl`. |
| **Base de Datos** | MySQL 5.7+ / MariaDB 10.3+ | Motor `InnoDB`, cotejamiento `utf8mb4_unicode_ci` (soporte de emojis para check-ins y banderas). |
| **Servidor Web** | Apache con `mod_rewrite` | Uso de `.htaccess` para enrutamiento limpio (`/quiz`, `/es/quiz`, `/api/v1/...`) y seguridad. |
| **Frontend** | HTML5 + CSS3 + Vanilla JS (o jQuery ligero) | Sin pasos de compilación obligatorios en servidor. |
| **Envío de Emails** | PHPMailer (carpeta `vendor/` subida por FTP/ZIP) | Envío vía SMTP autenticado (evita bloqueos de `mail()` nativo en hostings compartidos). |
| **Caché** | Archivos planos (`storage/cache/`) o tabla MySQL | Reemplaza `wp_cache` y `transients` sin necesitar Redis/Memcached. |
| **Tareas Programadas** | Cron Job de cPanel (1 vez por hora) | Ejecuta `php /ruta/cron/cleanup.php` para limpiar OTPs y caché expirado (con fallback por probabilidad si no se configura cron). |

---

## 2. Arquitectura y Estructura de Directorios

El diseño desacopla el código fuente y la configuración sensible del directorio público web (`public_html`), o bien los protege estrictamente mediante `.htaccess` si el hosting exige subir todo dentro de `public_html`.

```text
love-language-app/
├── public/                         # DocumentRoot (o contenido de public_html/)
│   ├── index.php                   # Front Controller (enrutador principal)
│   ├── .htaccess                   # Reglas de rewrite, HTTPS, bloqueo de archivos sensibles
│   └── assets/
│       ├── css/
│       │   └── app.css             # Estilos públicos (migrado de tll-public.css)
│       ├── js/
│       │   └── app.js              # Lógica del funnel (migrado de tll-public.js)
│       └── img/                    # Assets migrados de /imagenes/
│           ├── logo.png
│           ├── logo-blanco.png
│           ├── visa.svg
│           ├── mastercard.webp
│           ├── paypal.svg
│           ├── stripe.svg
│           ├── amex.svg
│           ├── whatsapp-class-new-1024w.webp
│           ├── iconos/             # Gifts.svg, Service.svg, Time.svg, Touch.svg, Words.svg
│           └── testimoniales/      # sarah.jpg, daniel.jpg
├── config/
│   ├── config.php                  # Credenciales BD, APP_KEY, APP_URL, zona horaria (protegido)
│   └── .htaccess                   # Deny from all
├── content/
│   ├── quiz/
│   │   ├── en.json                 # 100 preguntas (A/B) en inglés
│   │   ├── es.json                 # 100 preguntas (A/B) en español
│   │   ├── en-15.json              # 15 preguntas (A-E) en inglés
│   │   └── es-15.json              # 15 preguntas (A-E) en español
│   └── ui/
│       ├── en.json                 # Textos de interfaz en inglés
│       └── es.json                 # Textos de interfaz en español
├── src/
│   ├── Core/
│   │   ├── Database.php            # Conexión PDO Singleton y helpers de consulta
│   │   ├── Router.php              # Enrutador HTTP (Web, AJAX, API REST, Admin)
│   │   ├── Settings.php            # Lectura/escritura de configuración (reemplaza wp_options)
│   │   ├── Cache.php               # Caché/Transients en BD o archivos (reemplaza transients)
│   │   ├── Security.php            # CSRF, sesiones, hashing HMAC/bcrypt, rate limiting
│   │   ├── I18n.php                # Detección de idioma (EN/ES) y traducciones
│   │   └── Mailer.php              # Wrapper de PHPMailer SMTP
│   ├── Services/
│   │   ├── StripeService.php       # API REST Stripe vía cURL + verificación Webhook HMAC
│   │   ├── PayPalService.php       # API REST PayPal OAuth2 vía cURL + caché de token
│   │   ├── StyleGenerator.php      # Generador de CSS variables dinámicas + Google Fonts
│   │   ├── PartnerSyncService.php  # Emparejamiento exacto, difuso (Levenshtein) y recíproco
│   │   └── EmailService.php        # Envío de emails OTP, Bienvenida e Invitación de pareja
│   └── Controllers/
│       ├── FunnelController.php    # Renderizado de los 5 pasos del funnel
│       ├── AjaxController.php      # Endpoints internos del funnel (checkout, tracking, etc.)
│       ├── ApiController.php       # API REST pública /api/v1/* (App de miembros + Webhooks)
│       └── AdminController.php     # Panel de administración completo (/admin/*)
├── templates/
│   ├── layout/                     # Header, footer, base HTML
│   ├── funnel/                     # quiz.php, processing.php, landing.php, checkout.php, confirmation.php
│   ├── emails/                     # otp-email.php, welcome-email.php, partner-invite.php
│   └── admin/                      # login.php, dashboard.php, questions.php, leads.php, tasks.php, guides.php, stats.php
├── storage/
│   ├── cache/                      # CSS generado, preguntas cacheadas, etc.
│   ├── logs/                       # app.log (errores SMTP, webhooks, pagos)
│   └── .htaccess                   # Deny from all
├── cron/
│   └── cleanup.php                 # Limpieza de OTPs expirados y caché vencida
├── install.php                     # Instalador inicial (crea tablas, siembra JSONs y crea admin; eliminar tras instalar)
└── vendor/                         # PHPMailer (sin necesidad de ejecutar Composer en el hosting)
```

### Equivalencias de Migración (WordPress → Standalone)

| Funcionalidad en WordPress | Equivalente Standalone |
| :--- | :--- |
| `$wpdb` + `dbDelta()` | `PDO` con prepared statements + migrador SQL en `install.php` y herramienta `Verify & Repair`. |
| `get_option()` / `update_option()` | Tabla `settings` (`option_key`, `option_value`) con caché en memoria por request. |
| `get_transient()` / `set_transient()` | Tabla `cache_store` (`cache_key`, `cache_value`, `expires_at`) para rate limits, token PayPal y anti-duplicado de bienvenida. |
| `wp_create_nonce()` / `check_ajax_referer()` | Tokens CSRF almacenados en `$_SESSION` y validados con `hash_equals()`. |
| `wp_hash()` | `hash_hmac('sha256', $valor, APP_KEY)` con clave secreta única definida en `config.php`. |
| `wp_mail()` + `phpmailer_init` | `PHPMailer` configurado directamente desde `settings` SMTP. |
| `wp_remote_get()` / `wp_remote_post()` | Cliente HTTP nativo con `cURL` (con timeouts de 15-20s y validación SSL). |
| `wp_cron` (`tll_cron_cleanup_otps`) | Cron Job real de cPanel cada hora (`cron/cleanup.php`). |
| Usuarios / roles de `wp-admin` | Tabla `admin_users` con contraseñas `password_hash(..., PASSWORD_DEFAULT)` y sesiones seguras. |

---

## 3. Sistema Multi-Idioma (Inglés y Español)

El sistema debe operar de forma nativa e integral en **Inglés (`en`)** y **Español (`es`)**.

### 3.1. Detección de Idioma (Orden de Prioridad)
1. **Prefijo en la URL** (máxima prioridad): `/es/quiz`, `/es/results`, `/es/checkout`, etc. → `es`. (Opcionalmente `/en/...` → `en`).
2. **Parámetro Query explícito**: `?lang=es` o `?lang=en`.
3. **Configuración por defecto**: valor `default_lang` en tabla `settings` (por defecto `en`).

### 3.2. Cobertura Bilingüe Completa
- **Textos de UI (`content/ui/en.json` y `content/ui/es.json`)**: Migrar las 109 claves existentes y **agregar las claves faltantes** que en el plugin original estaban fijas en inglés dentro de PHP/JS:
  - Paso 2 (Processing): título principal, los 6 pasos animados y el bloque de calificación (`4.8 based on +12,000 reviews`).
  - Paso 3 (Landing Teaser): notificaciones rotativas de compras recientes, títulos de la tarjeta de oferta, bullets, lista "What's Included", "What You'll Learn", testimonios de Sarah y Daniel, barra de cuenta regresiva y CTA sticky.
  - Paso 4 (Checkout): resumen de orden, aviso de trial ya utilizado, disclaimers de Stripe y PayPal, mensajes de error de validación.
  - Paso 5 (Confirmación): textos de cabecera, explicaciones detalladas de los 5 lenguajes del amor, nombres cortos de las mini-tarjetas y selector de pareja.
- **Datos en BD**:
  - Preguntas del Quiz (`full`: 100 pares A/B en EN y ES; `short`: 15 preguntas con 5 opciones A-E en EN y ES).
  - Retos diarios (`tll_tasks`): 4 categorías × 3 retos iniciales en EN y ES.
  - Guías semanales (`guides_data`): estructura jerárquica `idioma (en|es) → modo (basic|full) → lenguaje (w|q|s|t|g) → [semanas]`.
  - Plantillas de correo electrónico (OTP, Bienvenida, Invitación de pareja) 100% bilingües según el idioma del lead.

---

## 4. Esquema de Base de Datos (MySQL / MariaDB)

Todas las tablas usan `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci`.

### 4.1. Tablas de Infraestructura (Nuevas para Standalone)

1. **`admin_users`**:
   - `id` (BIGINT PK AI), `email` (VARCHAR 255 UNIQUE), `password_hash` (VARCHAR 255), `name` (VARCHAR 100), `role` (VARCHAR 20 DEFAULT `'admin'`), `last_login_at` (DATETIME NULL), `created_at` (DATETIME).
2. **`settings`**:
   - `option_key` (VARCHAR 100 PK), `option_value` (LONGTEXT), `updated_at` (DATETIME).
   - Almacena toda la configuración del sistema (pasarelas, claves, SMTP, rutas, A/B testing, estilos JSON, layout JSON, guías JSON, webhook secret, developer mode).
3. **`cache_store`**:
   - `cache_key` (VARCHAR 120 PK), `cache_value` (LONGTEXT), `expires_at` (DATETIME NULL, INDEX).
   - Reemplaza transients de WordPress (rate limiting por IP/email, intentos OTP, access token de PayPal, control anti-duplicado de email de bienvenida).

### 4.2. Tablas de Negocio (Migradas Exactamente del Plugin)

4. **`tll_questions`**:
   - `id` (BIGINT PK AI), `external_id` (INT, INDEX), `quiz_set` (VARCHAR 20: `'full'` | `'short'`, INDEX), `lang` (VARCHAR 10: `'en'` | `'es'`, INDEX), `question_text` (TEXT NULL), `created_at` (DATETIME), `updated_at` (DATETIME NULL).
5. **`tll_options`**:
   - `id` (BIGINT PK AI), `question_id` (BIGINT, INDEX, FK → `tll_questions.id` ON DELETE CASCADE), `option_label` (VARCHAR 5: `'A'..'E'`), `option_text` (TEXT), `option_code` (VARCHAR 5: `'W'`, `'Q'`, `'S'`, `'T'`, `'G'`).
6. **`tll_leads`**:
   - `id` (BIGINT PK AI)
   - `token` (VARCHAR 64 UNIQUE) — token criptográfico (`bin2hex(random_bytes(32))`)
   - `email` (VARCHAR 255, INDEX)
   - `lang` (VARCHAR 10)
   - `variant` (VARCHAR 50: `'quiz100'` | `'quiz15'`)
   - `score_w`, `score_q`, `score_s`, `score_t`, `score_g` (INT DEFAULT 0)
   - `primary_result` (VARCHAR 100 NULL) — `'Words of Affirmation'`, `'Quality Time'`, `'Acts of Service'`, `'Physical Touch'`, `'Receiving Gifts'`
   - `partner_language` (VARCHAR 10 NULL: `'w'`, `'q'`, `'s'`, `'t'`, `'g'`)
   - `partner_email` (VARCHAR 255 NULL, INDEX)
   - `partner_test_completed` (TINYINT 1 DEFAULT 0)
   - `step_reached` (VARCHAR 50: `'captured'`, `'checkout_started'`, `'completed'`, `'cancelled'`)
   - `payment_gateway` (VARCHAR 20 DEFAULT `'paypal'`, INDEX: `'paypal'` | `'stripe'`)
   - `paypal_subscription_id` (VARCHAR 100 NULL, INDEX)
   - `paypal_customer_id` (VARCHAR 100 NULL)
   - `stripe_subscription_id` (VARCHAR 100 NULL, INDEX)
   - `stripe_customer_id` (VARCHAR 100 NULL)
   - `first_name` (VARCHAR 100 NULL), `last_name` (VARCHAR 100 NULL)
   - `has_used_trial` (TINYINT 1 DEFAULT 0)
   - `streak_count` (INT DEFAULT 0), `streak_paused` (TINYINT 4 DEFAULT 0)
   - `last_activity_date` (DATE NULL), `last_activity_datetime` (DATETIME NULL)
   - `subscription_expires_at` (DATETIME NULL)
   - `ignore_sync` (TINYINT 1 DEFAULT 0) — permite cuentas VIP/manuales sin validación contra pasarela
   - `otp_code` (VARCHAR 64 NULL) — **siempre hasheado**, nunca en texto plano
   - `otp_expiry` (DATETIME NULL) — almacenado en **UTC**
   - `created_at` (DATETIME), `updated_at` (DATETIME NULL)
7. **`tll_checkins`**:
   - `id` (BIGINT PK AI), `lead_id` (BIGINT, INDEX), `mood_emoji` (VARCHAR 10), `created_at` (DATETIME).
8. **`tll_tasks`**:
   - `id` (BIGINT PK AI), `external_id` (INT, INDEX), `task_category` (VARCHAR 50: `'morning'`, `'hard_week'`, `'everyday'`, `'connection'`, INDEX), `lang` (VARCHAR 10, INDEX), `task_text` (TEXT), `created_at` (DATETIME), `updated_at` (DATETIME NULL).
9. **`tll_registered_emails`** (Anti-abuso de período de prueba):
   - `id` (BIGINT PK AI), `email` (VARCHAR 255 UNIQUE), `first_registered_at` (DATETIME), `has_used_trial` (TINYINT 1 DEFAULT 1).
10. **`tll_quiz_attempts`** (Analítica de inicio y abandono por pregunta):
    - `id` (BIGINT PK AI), `session_id` (VARCHAR 64, INDEX), `lead_id` (BIGINT NULL), `variant` (VARCHAR 20 DEFAULT `'quiz100'`, INDEX), `lang` (VARCHAR 10 DEFAULT `'en'`), `status` (VARCHAR 20 DEFAULT `'started'`: `'started'` | `'in_progress'` | `'completed'`, INDEX), `current_question_index` (INT DEFAULT 1), `last_question_id` (VARCHAR 100 NULL), `questions_answered` (INT DEFAULT 0), `is_admin` (TINYINT 1 DEFAULT 0, INDEX), `started_at` (DATETIME, INDEX), `last_activity_at` (DATETIME), `completed_at` (DATETIME NULL).

### 4.3. Seeding Inicial
El instalador (`install.php`) debe importar automáticamente si las tablas están vacías:
- Las 100 preguntas de `content/quiz/en.json` y `content/quiz/es.json` (`quiz_set = 'full'`).
- Las 15 preguntas de `content/quiz/en-15.json` y `content/quiz/es-15.json` (`quiz_set = 'short'`).
- Los 12 retos diarios por idioma (3 por cada categoría: `morning`, `hard_week`, `everyday`, `connection`).
- La estructura base de guías semanales (`en`/`es` × `basic`/`full` × `w/q/s/t/g`).
- Un `webhook_secret` aleatorio de 32 caracteres.

---

## 5. Flujo del Funnel Público (5 Pasos)

Las rutas por defecto son configurables desde el panel (ej. `/quiz`, `/processing`, `/results`, `/checkout`, `/confirmation`, y con prefijo `/es/...` para español).

### Paso 1: Quiz (`/quiz`)
- **Selección de Variante A/B**:
  - Por query param `?variant=quiz15|quiz100`, o configuración fija en `settings`, o **A/B Split 50/50** persistido en cookie `tll_ab_variant` por 30 días.
- **Mecánica en Frontend**:
  - Las preguntas se inyectan en JSON desde la BD (`full` = 100 preguntas con enunciado fijo *"I feel most loved when my partner…"* / *"Me siento más amado/a cuando mi pareja…"* y opciones A/B; `short` = 15 preguntas con enunciado propio y 5 opciones A-E).
  - Mezcla aleatoria (`shuffle`) guardada en `localStorage` (`tll_quiz_progress_{variant}`) junto con el índice actual y las respuestas (`external_id → W|Q|S|T|G`).
  - Soporta `?reset=1` para limpiar `localStorage` y reiniciar el test.
  - Auto-avance a los 350ms tras seleccionar una opción.
  - En `quiz100`: pantalla intermedia motivacional (*interstitial*) cada 20 preguntas y banner de aliento al 25%, 50% y 75%.
- **Tracking Remoto**:
  - Genera un `session_id` en `localStorage` y envía eventos AJAX (`track-quiz-start`, `track-quiz-progress` en cada pregunta, `track-quiz-complete` al finalizar), marcando `is_admin = 1` si el navegador tiene sesión activa de administrador.
- Al completar, redirige automáticamente al Paso 2 (`/processing?variant=...`).

### Paso 2: Procesando (`/processing`)
- Muestra una animación secuencial de 6 pasos con barra de progreso y efecto *shimmer* (~3.4 segundos totales).
- Al finalizar, muestra brevemente el bloque de prueba social (`4.8 ★★★★★ · +12,000 reviews`) y redirige automáticamente al Paso 3 (`/results?lang=...&variant=...`).

### Paso 3: Landing Teaser / Oferta (`/results`)
- **Notificaciones rotativas** cada 4.2 segundos simulando desbloqueos recientes (nombre, lenguaje, bandera).
- **Tarjeta de oferta principal**: Test Results + Premium Love Guide, 3 beneficios, precio **\$1.95 today · 7-day access**, botón CTA hacia `/checkout`, y enlace para reiniciar el test (con confirmación y limpieza de `localStorage`).
- **Bloque de confianza**: Garantía de devolución + 100% Seguro + logos SVG/WebP (Visa, Mastercard, PayPal, Stripe, Amex).
- **Temporizador de cuenta regresiva** de 15:00 minutos (sincronizado con un botón CTA *sticky* inferior que aparece al hacer scroll más allá de la tarjeta de oferta).
- **Secciones informativas**: "What's Included", calificación 4.8 (12,847 reviews), vista previa difuminada del gráfico de resultados con botón de desbloqueo, "What You'll Learn" (4 ítems), Testimonios verificados (Sarah y Daniel) y CTA final.

### Paso 4: Checkout (`/checkout`)
- **Modos de pasarela** configurables desde Admin: `paypal` (solo PayPal), `stripe` (solo Tarjeta), o `both` (selector por pestañas Tarjeta / PayPal).
- **Resumen de orden**: Muestra \$1.95 (o **\$29.00** dinámicamente si el correo ya usó el período de prueba).
- **Validación Anti-Trial en Tiempo Real**: Al escribir el email (`blur`/`change`), consulta `POST /ajax/check-email-trial`. Si el correo está en `tll_registered_emails` o tiene un lead previo con `has_used_trial = 1` o `step_reached = 'completed'`, muestra un aviso amarillo, actualiza el monto visual a \$29.00 y ajusta el texto legal (disclaimer).
- **Flujo Stripe (Tarjeta)**:
  1. Solicita Nombre y Email (obligatorios) + tarjeta vía Stripe Elements (`https://js.stripe.com/v3/`).
  2. `POST /ajax/create-stripe-intent`: crea Customer y Subscription en Stripe (con `trial_period_days = 7` + ítem de factura de \$1.95 si aplica trial, o sin trial si ya lo usó). Obtiene `client_secret` (de `PaymentIntent` o `SetupIntent`, con fallback para facturas abiertas de trial).
  3. Confirma en cliente con `stripe.confirmCardPayment()` o `stripe.confirmCardSetup()`.
  4. `POST /ajax/verify-stripe-sub`: asocia el `payment_method` como método por defecto en la suscripción y el cliente de Stripe, calcula puntajes `W/Q/S/T/G` y `primary_result` a partir de las respuestas de `localStorage`, guarda/actualiza el lead (`step_reached = 'completed'`, `has_used_trial = 1`, `subscription_expires_at`), registra el email en `tll_registered_emails`, envía el **Email de Bienvenida**, limpia `localStorage` y redirige a `/confirmation?t=TOKEN`.
- **Flujo PayPal**:
  1. Carga PayPal JS SDK (`vault=true&intent=subscription`) y renderiza Smart Buttons con el `plan_id` correspondiente (con o sin trial).
  2. Al aprobar (`onApprove`), llama a `POST /ajax/verify-paypal-sub` con `subscription_id` y las respuestas de `localStorage`.
  3. El servidor consulta la API de PayPal para obtener email, nombre y `next_billing_time`, valida que el `subscription_id` no pertenezca a otra cuenta, guarda/actualiza el lead, registra el email, envía el Email de Bienvenida y redirige a `/confirmation?t=TOKEN`.

### Paso 5: Confirmación y Resultados (`/confirmation?t=TOKEN`)
- **Sub-paso 5A (Desglose de Resultados)**:
  - Calcula porcentajes exactos de los 5 lenguajes normalizados para sumar exactamente 100%.
  - Gráfico **Donut SVG** animado con el porcentaje dominante en color coral (`#F05338`).
  - Título del lenguaje dominante con palabra clave resaltada + párrafo explicativo en EN/ES.
  - Grilla de 4 mini-tarjetas con los lenguajes secundarios (icono SVG outline, porcentaje y etiqueta corta).
  - Botón *"Put This Into Practice"* / *"Pon esto en práctica"*.
- **Sub-paso 5B (Lenguaje de la Pareja)**:
  - Selector visual de los 5 lenguajes para adivinar el lenguaje de la pareja.
  - Al confirmar, envía `POST /ajax/update-partner-language` y redirige al Portal de Miembros (`/app`).

> **Nota sobre mejoras pendientes detectadas en `cambios.txt`:**
> En el repositorio original existe un archivo `cambios.txt` con 4 ajustes solicitados:
> 1. Quitar el espacio superior del header en mobile.
> 2. Reemplazar textos de tarjetas por logos (ya implementado en `tll-plugin`).
> 3. Unificar estilos de la marca en la pantalla de checkout.
> 4. **Evaluar mover el selector del lenguaje de la pareja un paso antes del pago** (entre el Landing y el Checkout, o al inicio del Checkout) manteniendo la misma estética. Confirmar antes de implementar si se mantiene en el Paso 5B o se mueve antes del pago.

### Modo Desarrollador (`developer_mode`)
- Cuando está activo en `settings`, inyecta una barra flotante inferior en todas las vistas del funnel con accesos directos a los 5 pasos y botones rápidos: *Completar Quiz Rápido*, *Saltar Procesamiento* y *Simular Pago Exitoso* (usa `DEV_MODE_SUB`).

---

## 6. Pasarelas de Pago y Webhooks

Todas las llamadas a Stripe y PayPal se realizan mediante **cURL nativo en PHP** (sin requerir SDKs pesados).

### 6.1. Stripe
- **Modos**: `test` y `live` (claves separadas para cada entorno).
- **Credenciales**: `Publishable Key`, `Secret Key`, `Webhook Signing Secret` (`whsec_...`), `Price ID Trial` (\$1.95), `Price ID Definitivo` (\$29/mes).
- **Endpoint Webhook**: `POST /api/v1/webhook/stripe`
  - Verifica firma HMAC-SHA256 del header `Stripe-Signature` (`t=...`, `v1=...`) usando `hash_equals()`.
  - Eventos soportados:
    - `payment_intent.succeeded`, `invoice.payment_succeeded`, `customer.subscription.updated`: actualiza `step_reached` (`completed` o `cancelled` según estado), `subscription_expires_at`, `stripe_customer_id`, registra email y dispara bienvenida.
    - `customer.subscription.deleted`, `charge.refunded`: marca `step_reached = 'cancelled'`.
- **Verificación desde Admin**: prueba conexión contra `GET /v1/balance`, valida ambos `Price IDs` (existencia y `active = true`) y formato de `whsec_`.

### 6.2. PayPal
- **Modos**: `sandbox` (`api-m.sandbox.paypal.com`) y `live` (`api-m.paypal.com`).
- **Credenciales**: `Client ID`, `Client Secret`, `Plan ID (con Trial)`, `Plan ID (sin Trial)`.
- **OAuth2**: obtiene token vía `POST /v1/oauth2/token` y lo cachea en `cache_store` por `expires_in - 60` segundos.
- **Endpoint Webhook**: `POST /api/v1/webhook/paypal?secret=WEBHOOK_SECRET`
  - Valida `secret` con `hash_equals()`.
  - Eventos soportados:
    - `BILLING.SUBSCRIPTION.CANCELLED`, `BILLING.SUBSCRIPTION.EXPIRED`, `BILLING.SUBSCRIPTION.SUSPENDED` → `step_reached = 'cancelled'`.
    - `PAYMENT.SALE.COMPLETED` → consulta suscripción en PayPal, actualiza `subscription_expires_at` y `step_reached = 'completed'`, registra email y envía bienvenida.
- **Verificación desde Admin**: obtiene token OAuth2 y valida estado `ACTIVE` de ambos Plan IDs.

---

## 7. API REST del Portal de Miembros (`/api/v1/...`)

Diseñada para alimentar la Web App de miembros (ya sea alojada en el mismo dominio `/app` o en un subdominio separado). Incluye cabeceras **CORS** restringidas al dominio configurado en `app_url` y el dominio principal.

| Endpoint | Método | Descripción y Reglas de Negocio |
| :--- | :--- | :--- |
| `/api/v1/request-otp` | `POST` | Recibe `email`. Rate limit: **máx. 5 req / 10 min por IP** y **1 req / 60 seg por email**. Valida lead con suscripción activa (`step_reached = 'completed'`). Si `subscription_expires_at` venció localmente y `ignore_sync = 0`, consulta Stripe/PayPal en tiempo real para detectar renovaciones. Genera OTP de 6 dígitos (`random_int`), guarda hash + expiración UTC (+15 min) y envía correo HTML bilingüe. |
| `/api/v1/verify-otp` | `POST` | Recibe `email` y `otp`. Rate limit: **máx. 5 intentos fallidos / 10 min por email**. Valida hash con `hash_equals` y expiración UTC. Limpia `otp_code`/`otp_expiry` tras éxito y devuelve `{ success: true, token }`. |
| `/api/v1/verify-token` | `GET` | Recibe `?token=...&lang=en\|es`. Valida token y estado (`completed` o `cancelled` vigente). Revalida renovación contra Stripe/PayPal si expiró localmente. Ejecuta **sincronización de pareja** (`PartnerSyncService`). Aplica regla de racha: calcula `time_remaining_seconds` (bloqueo 24h); si pasaron ≥ 48h sin actividad y `streak_paused = 0`, divide la racha a la mitad (`floor(count/2)`) y activa `streak_paused = 1`. Devuelve perfil, scores, racha, últimos 10 check-ins, retos diarios (cacheados), guías y estado. |
| `/api/v1/save-progress` | `POST` | Recibe `token` y `action`:<br>• `mark_done`: valida que hayan pasado ≥ 24h desde `last_activity_datetime`, incrementa `streak_count`, desactiva pausa.<br>• `simulate_missed_day`: solo si `developer_mode = yes`, divide racha a la mitad y pausa.<br>• `save_partner_language`: guarda `w/q/s/t/g` (bloqueado si `partner_test_completed = 1`).<br>• `toggle_streak_pause`: alterna `streak_paused` (0/1).<br>• `save_checkin`: inserta `mood_emoji` en `tll_checkins` y devuelve los últimos 10. |
| `/api/v1/cancel-subscription` | `POST` | Recibe `token`. Cancela la suscripción activa en Stripe (`DELETE /v1/subscriptions/{id}`) o PayPal (`POST /v1/billing/subscriptions/{id}/cancel`) y marca `step_reached = 'cancelled'`. |
| `/api/v1/invite-partner` | `POST` | Recibe `token` y `partner_email`. Impide auto-invitación. Ejecuta sincronización de pareja (si ya hizo el test, vincula resultado inmediatamente). Envía email HTML bilingüe con botón al Quiz y `Reply-To` del invitador. |

### Lógica de Sincronización de Pareja (`PartnerSyncService`)
1. Busca coincidencia exacta en `tll_leads` por `partner_email` (distinto al email propio).
2. Si no existe, busca coincidencia difusa por mismo dominio con distancia **Levenshtein ≤ 2** (para corregir erratas menores).
3. Si tampoco existe, busca de forma **recíproca** (si la pareja invitó al usuario actual).
4. Si la pareja completó el quiz (`completed`, `captured` o tiene `primary_result`), marca `partner_test_completed = 1`, asigna su lenguaje real (`partner_language`) y bloquea la edición manual. Además vincula recíprocamente el perfil de la pareja.

---

## 8. Sistema de Correos Electrónicos (SMTP)

- Implementado con **PHPMailer** configurado desde el panel Admin: activar/desactivar SMTP, Host, Puerto (587/465/25), Cifrado (`tls`, `ssl`, `none`), Usuario, Contraseña, Email remitente y Nombre remitente.
- **3 Plantillas HTML responsive bilingües (EN/ES)**:
  1. `otp-email.php`: Código de 6 dígitos en caja destacada. *(Alinear texto visible de expiración a 15 minutos para coincidir con el backend, o ajustar ambos a 10 minutos).*
  2. `welcome-email.php`: Bienvenida tras pago con resultado primario, lista de beneficios, botón CTA con enlace directo `?t=TOKEN` y enlace en texto plano. Control anti-duplicado de 24 horas por email en `cache_store`.
  3. `partner-invite.php`: Invitación personalizada con nombre del invitador y CTA hacia el Quiz en el idioma correspondiente.

---

## 9. Panel de Administración Standalone (`/admin`)

Protegido mediante autenticación propia (`/admin/login`), sesión PHP segura (`HttpOnly`, `Secure`, `SameSite=Lax`), tokens CSRF en todos los formularios y protección contra fuerza bruta.

### Módulos del Panel

1. **Dashboard y Configuración (`/admin`)**:
   - **KPIs en tiempo real**: Leads capturados, Tasa de conversión global, Conversión Variante Corta (15 Qs) y Variante Larga (100 Qs).
   - **7 Pestañas de Configuración**:
     - *General & Quiz*: variante A/B (`split`, `quiz15`, `quiz100`), idioma por defecto (`en`, `es`).
     - *Estilos y Apariencia*: selector de tipografías (Google Fonts cargando solo las activas), tamaños responsive (Desktop / Tablet / Mobile), paleta completa de colores, bordes/radios, sombras, espaciados, estados de botones e inputs, con **vista previa en vivo** y botón de restablecimiento a valores por defecto.
     - *Estructura & Layout*: mostrar/ocultar header y footer sticky.
     - *Pasarelas de Pago & Webhooks*: modo activo (`paypal`, `stripe`, `both`), credenciales Test/Live de Stripe y Sandbox/Live de PayPal, botones **"Probar Conexión"** en vivo y guías de configuración integradas.
     - *Rutas y App*: URLs de los 5 pasos del funnel, URL del portal de miembros (`/app`), URL de API y secreto de Webhook PayPal.
     - *Servidor SMTP*: credenciales SMTP y herramienta de envío de correo de prueba con diagnóstico de error.
     - *Avanzado & DB*: Modo Desarrollador (`yes`/`no`) y herramienta **"Verificar y Reparar Base de Datos"** (comprueba existencia de tablas/columnas, `CHECK TABLE`, `REPAIR TABLE`, `OPTIMIZE TABLE` y conteo de filas).
2. **Preguntas del Quiz (`/admin/questions`)**:
   - CRUD completo separado por conjunto (`full` 100 preguntas / `short` 15 preguntas).
   - Formulario unificado para editar simultáneamente las versiones en **Inglés y Español** junto con los códigos de lenguaje (`W, Q, S, T, G`). Al guardar, invalida la caché de preguntas.
3. **Gestión de Leads y Correos Registrados (`/admin/leads`)**:
   - Tabla paginada con búsqueda, filtro y detalle individual del lead.
   - Crear/editar leads manualmente (incluyendo puntajes, fecha de expiración, `ignore_sync` y racha).
   - Acciones rápidas: **🔄 Sync** (sincroniza estado y fecha de expiración contra Stripe o PayPal; también se ejecuta auto-sync al cargar la vista), **Desbloquear Reto 24h**, **Eliminar** y **Exportar CSV**.
   - Sub-vista **Correos Registrados** (`tll_registered_emails`) para consultar o eliminar correos del bloqueo anti-trial.
4. **Retos Diarios (`/admin/tasks`)**:
   - CRUD bilingüe (EN/ES) organizado por las 4 categorías (`morning`, `hard_week`, `everyday`, `connection`). Invalida caché de tareas al guardar.
5. **Gestor de Guías (`/admin/guides`)**:
   - Interfaz interactiva con selectores de Idioma (`es`/`en`), Modo (`full`/`basic`) y Lenguaje del Amor (`w`/`q`/`s`/`t`/`g`), permitiendo agregar, editar (editor enriquecido) y reordenar contenido por semanas.
6. **Estadísticas del Quiz (`/admin/stats`)**:
   - Filtros por rango de fechas (7, 30, 90 días, todo), variante (`all`, `quiz100`, `quiz15`) e inclusión/exclusión de pruebas de administradores.
   - KPIs: Inicios totales, Completados, En progreso, Abandonados, Tasa de finalización y Tasa de abandono.
   - Tabla de **embudo pregunta por pregunta** destacando el **Top 5 de preguntas críticas de abandono**.
   - Botón para **purgar intentos de administradores** (`is_admin = 1`) y **exportación a CSV**.

---

## 10. Rendimiento, Seguridad y Despliegue en Hosting Compartido

### Seguridad
- **`.htaccess` en raíz**: forzar HTTPS, bloquear acceso directo a `config/`, `storage/`, `src/`, `templates/`, `.git`, `*.json` sensibles y deshabilitar listado de directorios (`Options -Indexes`).
- **Prepared Statements (PDO)** en el 100% de las consultas SQL.
- **Escape de salida (`htmlspecialchars`)** en todas las vistas HTML para prevenir XSS.
- **Protección CSRF** en todos los formularios del panel Admin y endpoints AJAX del funnel.
- **Hashing seguro**: `password_hash()` para admins, `hash_hmac('sha256', ...)` para OTPs, `hash_equals()` para firmas de webhooks y tokens.
- **Secrets fuera de Git**: `config/config.php` generado en instalación o con permisos `0600`.

### Rendimiento en Shared Hosting
- **CSS dinámico cacheado**: `StyleGenerator` compila las variables CSS a un archivo estático `storage/cache/custom-styles.css` (o lo sirve con ETag/Cache-Control) y solo se regenera cuando el admin guarda cambios.
- **Caché de preguntas y tareas**: lectura desde archivos JSON cacheados en `storage/cache/` para evitar consultas repetitivas a MySQL en picos de tráfico.
- **Cron Job en cPanel**:
  ```bash
  0 * * * * /usr/local/bin/php /home/USUARIO/love-language-app/cron/cleanup.php >/dev/null 2>&1
  ```
  Limpia `otp_code`/`otp_expiry` vencidos en `tll_leads` y entradas expiradas en `cache_store`.

### Despliegue Sencillo
1. Crear base de datos MySQL y usuario desde cPanel.
2. Subir el proyecto (vía ZIP en Administrador de Archivos o SFTP/Git) incluyendo la carpeta `vendor/` con PHPMailer ya empaquetado.
3. Configurar `config/config.php` con los datos de BD, `APP_URL` y `APP_KEY`.
4. Ejecutar `install.php` una sola vez para crear tablas, importar las 100 + 15 preguntas EN/ES, los retos diarios y crear el usuario administrador.
5. Eliminar `install.php` por seguridad.
6. Configurar el Cron Job horario en cPanel y las URLs de Webhooks en Stripe (`/api/v1/webhook/stripe`) y PayPal (`/api/v1/webhook/paypal?secret=...`).

---

## 11. Hoja de Ruta Sugerida de Implementación (Fases)

Cuando decidas comenzar la implementación, se recomienda avanzar en este orden:
1. **Fase 1 — Base & Instalador**: Estructura de carpetas, `.htaccess`, `Router`, `Database` (PDO), `Settings`, `Cache`, `I18n` (EN/ES completo) e `install.php` con migración y seeding de los JSONs.
2. **Fase 2 — Funnel Público**: Los 5 pasos (Quiz A/B + tracking, Processing, Landing Teaser, Checkout UI, Confirmation con Donut SVG) + `StyleGenerator` + migración de assets.
3. **Fase 3 — Pasarelas & Emails**: `StripeService`, `PayPalService`, Webhooks, sistema anti-trial, `Mailer` (PHPMailer) y las 3 plantillas de correo bilingües.
4. **Fase 4 — API REST de Miembros**: Endpoints `/api/v1/*` (OTP, verificación de token, racha, check-ins, cancelación, invitación y `PartnerSyncService`).
5. **Fase 5 — Panel de Administración**: Login admin, Dashboard + 7 pestañas de configuración, CRUDs (Preguntas, Leads, Retos, Guías) y Estadísticas de abandono + exportaciones CSV.

