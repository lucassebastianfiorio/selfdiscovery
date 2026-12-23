# Plan de Implementación Definitivo (v4 — Freemium + Administración Integral)

> **Estado:** Plan definitivo aprobado y listo para ejecución (sin decisiones pendientes; no se ha iniciado codificación de esta versión aún).  
> **Alcance:** Plataforma web standalone, multi-test, bilingüe (**EN / ES**), Mobile-First, con **modelo comercial Freemium (`SHORT` gratuito + `FULL` pago único con propiedad permanente y re-ejecuciones ilimitadas)** y **panel administrativo integral sin valores comerciales ni operativos hardcodeados**, construida con **PHP 8+ puro, MySQL/MariaDB (PDO), HTML5, CSS3 puro, Vanilla JS y SVG**, optimizada para **hosting compartido (cPanel / Apache / LAMP)**.

---

## 0. Principios Rectores y Contradicciones Resueltas

Se conservan todas las decisiones técnicas válidas (PHP puro, PDO, CSS puro Mobile-First, Stripe Checkout, MercadoPago Checkout Pro, pagos únicos, propiedad permanente de resultados, versionado inmutable, privacidad y hosting compartido) y se incorporan dos evoluciones clave:

1. **Modelo Freemium (`SHORT` gratuito vs `FULL` pago)**:
   - `test_variants` evoluciona a **`test_modalities`** (`modality_code`: `short`, `full`, extensible).
   - `SHORT` entrega un resultado gratuito útil y completo para su muestra (2–4 min); **nunca** calcula artificialmente un informe `FULL` ni genera transacciones ficticias.
   - `FULL` es una modalidad metodológicamente más profunda (8–15 min) con pago único y acceso permanente.
   - Se elimina el split aleatorio A/B 50/50 entre `SHORT` y `FULL`; el usuario elige su modalidad y el backend define cuál es la predeterminada (`is_default`).
2. **Administración 100% Dinámica (Cero Hardcoding)**:
   - Ningún precio, promoción, tiempo estimado, cantidad de preguntas, etiqueta comercial, texto de botón ni regla de disponibilidad vive hardcodeado en frontend o PHP.
   - **Separación estricta para evitar redundancia**:
     - **Configuración del Test** (`tests`, `test_translations`)
     - **Configuración de Modalidades y Disponibilidad** (`test_modalities`)
     - **Configuración Metodológica Versionada** (`test_versions`, `test_dimensions`, `test_questions`, `test_options`)
     - **Configuración Comercial Única (Precios, Promociones y Bundles)** (`products`, `product_items`, `price_history`)
     - **Compras y Derechos Independientes** (`orders`, `order_items`, `payments`, `user_entitlements`)
     - **Auditoría con Diffs** (`audit_logs` con valores anteriores y nuevos)

---

## 1. Mapa de Cambios: Tablas y Servicios Existentes vs. Nuevos

### 1.1. Tablas Existentes a Modificar
- **`test_variants` → evolucionada a `test_modalities`**: incorpora `modality_code`, `access_policy` (`free|paid`), `availability_status` (`draft|active|inactive|scheduled`), `available_from`, `available_until`, `is_default`, `sort_order`, `estimated_minutes_min/max`, `question_limit`, `scoring_algorithm`, `scoring_config_json`, `evaluated_dimensions_json`, `result_template`, `commercial_copy_json_en`, `commercial_copy_json_es` (nombre comercial, descripción, etiqueta/badge, texto de botón, lista de lo que incluye, mensaje de conversión).
- **`tests`**: elimina `ab_mode`; agrega `availability_status` (`draft|active|inactive|scheduled`), `available_from`, `available_until`.
- **`test_translations`**: agrega `comparison_json` (comparativa comercial EN/ES entre modalidades).
- **`test_questions`**: cambia `variant_id` → `modality_id` y agrega `is_enabled` TINYINT(1) DEFAULT 1 (permite habilitar/deshabilitar preguntas dentro de una modalidad en borrador).
- **`test_attempts` y `test_results`**: cambian `variant_id` → `modality_id`, agregan `modality_code`; `test_results` agrega `share_token` UNIQUE NULL (para compartir resultados gratuitos sin PII).
- **`products` (Fuente Única de Verdad de Precios y Promociones)**: agrega `promo_price_usd`, `promo_price_local`, `promo_starts_at`, `promo_ends_at`, `promo_active`, `availability_status` (`active|inactive|scheduled`). Así, el precio de una modalidad paga y de un bundle se administra en **un solo lugar** sin duplicación ni desincronización.
- **`product_items`**: agrega `modality_code` VARCHAR(30) NULL (permite que un producto individual o un bundle especifique exactamente qué **tests y modalidades** otorga, ej. `love-language` → `full`).
- **`orders`, `order_items` y `payments`** (Trazabilidad multimoneda sin conversiones aproximadas):
  - `order_items.product_snapshot_json` guarda la fotografía histórica completa del precio, moneda, modalidad y condiciones promocionales vigentes al momento de comprar (`promo_applied`, `base_price`, `promo_price`, `promo_ends_at`).
  - `payments` registra explícitamente: `original_amount` DECIMAL(10,2), `original_currency` VARCHAR(3), `charged_amount` DECIMAL(10,2), `charged_currency` VARCHAR(3), `refunded_amount` DECIMAL(10,2) DEFAULT 0.00, `transaction_at` DATETIME, `status` (`initiated|pending|approved|rejected|refunded`), `idempotency_key` y `raw_event_id`.
  - Extensible a cualquier moneda ISO 4217 (mínimo `ARS` y `USD` en V1). Los reembolsos se registran y descuentan exclusivamente de los ingresos de su misma moneda.
- **`user_entitlements`**: agrega `modality_code` VARCHAR(30) NULL y usa `entitlement_type = 'test_full_access'` (permanente, `expires_at = NULL`). **Asociado únicamente a `(user_id, test_id, modality_code)` — nunca a una ejecución (`attempt_id`) ni resultado específico.** Desactivar la venta de un producto o modalidad **nunca** revoca entitlements existentes ni borra resultados.
- **`analytics_events`**: reemplaza `variant_id` por `modality_id`, agrega `modality_code` y `promo_applied` TINYINT(1) DEFAULT 0 (para medir rendimiento de promociones).
- **`audit_logs`**: agrega `old_values_json` JSON NULL y `new_values_json` JSON NULL para registrar el diff exacto de cada cambio administrativo.

### 1.2. Nuevas Estructuras de Datos
- **`price_history`** (Historial inmutable de precios y promociones):
  - `id` BIGINT PK AI, `product_id` BIGINT FK → `products(id)` ON DELETE CASCADE, `actor_user_id` BIGINT NULL FK → `users(id)` ON DELETE SET NULL, `change_type` ENUM('base_price','promotion_created','promotion_updated','promotion_disabled'), `old_price_usd` DECIMAL(10,2) NULL, `new_price_usd` DECIMAL(10,2) NULL, `old_price_local` DECIMAL(10,2) NULL, `new_price_local` DECIMAL(10,2) NULL, `promo_snapshot_json` JSON NULL, `created_at` DATETIME.
  - *Índices:* `INDEX(product_id, created_at)`.

### 1.3. Servicios Existentes a Modificar vs. Servicios Nuevos
- **Servicios a modificar:** `Schema`, `Test`, `QuestionEngine`, `AnswerRepository`, `ScoringEngine`, `VersionManager`, `ResultPresenter`, `EntitlementService`, `BundlePricingService`, `OrderService`, `AnalyticsService`, `AuditService`, `EvaluationController`, `CheckoutController`, `PublicController`, `AdminController`.
- **Servicios nuevos:**
  1. **`PricingResolverService`** (`src/Commerce/PricingResolverService.php`): calcula en servidor el precio vigente real de cualquier producto o modalidad evaluando `promo_active`, `promo_starts_at <= NOW_UTC < promo_ends_at` y moneda (`USD` / local). Las promociones vencidas dejan de aplicarse **automáticamente en tiempo real** sin depender de cron. Devuelve `{base_price, active_price, is_promo, promo_ends_at, currency}`.
  2. **`AvailabilityService`** (`src/Engine/AvailabilityService.php`): evalúa centralizadamente si un test o modalidad es visible/iniciable para nuevos usuarios según `availability_status` (`draft|active|inactive|scheduled`) y ventana `available_from` / `available_until`, sin afectar jamás el acceso de usuarios que ya tienen `user_entitlements` o `test_results`.
  3. **`ShareCardService` + `ShareController`**: genera enlaces y tarjetas sociales no sensibles (`/share/{share_token}`) para resultados gratuitos `SHORT`.
  4. **`PermissionService`** (`src/Services/PermissionService.php`): desacopla la verificación de permisos (`can($user, $permission)`) de los roles. En V1 operan únicamente dos roles (`admin` con acceso administrativo total y `user` con acceso a tests, resultados, compras y perfil; **sin rol `editor` en V1**), pero toda ruta y acción valida capacidades granulares para incorporar roles intermedios en futuras versiones sin refactorizar controladores.

---

## 2. Reglas de Versionado: Cambios Comerciales vs. Cambios Metodológicos

Para equilibrar agilidad operativa con **inmutabilidad absoluta de resultados históricos**, los cambios administrativos se dividen en dos categorías claras:

| Categoría | Qué incluye | Requiere nueva versión (`draft`)? | Auditoría |
| :--- | :--- | :--- | :--- |
| **Cambios Comerciales y Operativos** | Precios base, promociones y fechas, textos comerciales (nombre, descripción, badge, botón, beneficios), estado de disponibilidad/programación, modalidad predeterminada, orden visual, SEO, bundles. | **No.** Se editan directamente sobre la configuración activa sin interrumpir el servicio ni tocar resultados históricos. | `audit_logs` (`old_values_json` → `new_values_json`) + `price_history` + invalidación automática de caché. |
| **Cambios Metodológicos** | Agregar/editar/deshabilitar preguntas, opciones, ponderaciones, dimensiones evaluadas, algoritmo de puntuación, reglas de interpretación o estructura de resultados. | **Sí (obligatorio).** Solo se editan sobre una versión `draft` (clonada con `VersionManager::cloneToDraft()`), pasan validación pre-publicación y al publicarse archivan la versión anterior. | `audit_logs` (`version_cloned`, `version_published`, `methodology_updated`) + `test_versions.published_at`. |

**Garantía de seguridad metodológica:** El administrador selecciona algoritmos únicamente desde el registro controlado (`ScoringEngine::availableAlgorithms()`) y ajusta parámetros estructurados (JSON validado por whitelist). **Nunca** se permite ejecutar ni inyectar código arbitrario desde el panel.

---

## 3. Dependencias con Pagos, Bundles, Entitlements, Intentos y Resultados

### 3.1. Separación Conceptual Estricta (Re-ejecución Permanente de `FULL`)
- **`Entitlement` (`user_entitlements`)**: derecho permanente de acceso vinculado a `(user_id, test_id, modality_code)`, independiente de las ejecuciones.
- **`Attempt` (`test_attempts`)**: cada ejecución individual del test, vinculada a la `test_version_id` y `modality_id` vigentes al momento de iniciar.
- **`Result` (`test_results`)**: resultado inmutable de una ejecución específica (`attempt_id` UNIQUE), con `interpretation_snapshot_json` congelado.

**Reglas operativas obligatorias:**
1. Una compra confirmada de `FULL` otorga un entitlement permanente (`expires_at = NULL`).
2. El usuario puede iniciar nuevas ejecuciones `FULL` en el futuro sin volver a pagar.
3. Cada ejecución genera un resultado independiente en `test_results`.
4. Se conserva el historial completo de ejecuciones y resultados en `/account`.
5. El usuario puede consultar todos sus resultados anteriores indefinidamente.
6. Ninguna ejecución nueva sobrescribe resultados previos.
7. Cambios futuros en preguntas, algoritmos o plantillas nunca modifican resultados históricos.
8. Al publicar una nueva `test_version`, las ejecuciones posteriores utilizan la nueva referencia metodológica, mientras los resultados anteriores conservan su versión e interpretación original.

### 3.2. Precios, Bundles, Multimoneda y Control de Acceso
1. **Precio único desde Backend (`PricingResolverService`)**:
   - El frontend **nunca** envía precios. En Checkout, el servidor recibe únicamente `product_slug` y `gateway`, resuelve el precio vigente (`PricingResolverService`), aplica deducción por propiedad previa (`BundlePricingService`) y envía el importe validado a **Stripe Checkout** (`USD`) o **MercadoPago Checkout Pro** (`ARS` u otra moneda local configurada).
2. **Integridad de Bundles con Modalidades**:
   - Un bundle selecciona uno o más pares `(test_id, modality_code)` en `product_items` (por ejemplo: *Love Language FULL* + *Personalidad FULL*).
   - `PricingResolverService` resuelve si el bundle tiene una promoción temporal activa.
   - `BundlePricingService` verifica `user_entitlements` del usuario para cada `(test_id, modality_code)` del paquete, deduce el crédito de los ya adquiridos y garantiza que **nunca se cobre dos veces el mismo entitlement**.
3. **Transacciones e Informes Económicos Separados por Moneda**:
   - Cada transacción persiste importe original, moneda original, importe efectivamente cobrado, moneda efectivamente cobrada, fecha (`transaction_at`), estado, reembolso y snapshot histórico.
   - **Nunca se mezclan monedas ni se aplican tipos de cambio estimados** para consolidar ingresos.
   - Modificar precios, desactivar una promoción o pasar una modalidad a `inactive` **nunca** modifica órdenes pasadas ni revoca el acceso de quienes ya compraron.
4. **Control de Acceso Triple en Backend**:
   - Al intentar iniciar `/tests/{slug}/start?mode=full`: `AvailabilityService` + `EntitlementService` verifican permiso en servidor (si no lo tiene, redirige al Checkout del producto asociado; si ya posee el entitlement permanente, permite iniciar una nueva ejecución `FULL` inmediatamente).
   - Al guardar/finalizar respuestas: se valida el permiso del `attempt` en servidor.
   - Al ver `/results/{token}`: se valida pertenencia (anti-IDOR), `X-Robots-Tag: noindex, nofollow`, y la profundidad de visualización se determina estrictamente por `result.modality_code` en BD.

---

## 4. Experiencia del Administrador: Ficha de Test con 8 Pestañas

Ruta unificada: `/admin/tests/{id}?tab={tab}` (Responsive / Mobile-First, CSS puro, sin librerías):

| # | Pestaña | Capacidades Administrables |
| :-: | :--- | :--- |
| **1** | **Información general** | Slug, estado de disponibilidad (`draft`, `active`, `inactive`, `scheduled` + fechas), destacado en portada, soporte de parejas (`supports_partner`), tema visual, orden en catálogo y selector de versión activa/borrador. |
| **2** | **Modalidades y planes** | Crear/editar/activar/desactivar modalidades (`SHORT`, `FULL` o nuevas futuras), definir `is_default`, `access_policy` (`free`/`paid`), disponibilidad y fechas programadas por modalidad, tiempo estimado (min–max), cantidad de preguntas, textos comerciales EN/ES (nombre, descripción, etiqueta, botón, beneficios, mensaje de conversión) y orden visual. |
| **3** | **Preguntas** | Gestión separada por modalidad (`SHORT` / `FULL`), agregar/editar/ordenar preguntas y opciones EN/ES, tipo de pregunta, obligatoriedad (`is_required`) y activar/desactivar (`is_enabled`). *(Bloqueado en versiones publicadas con botón 1-clic "Clonar a borrador").* |
| **4** | **Evaluación y puntuación** | Configuración metodológica por modalidad: selección de algoritmo registrado, dimensiones evaluadas, ponderaciones y reglas estructuradas JSON. *(Versionado obligatorio).* |
| **5** | **Resultados y contenidos** | Plantilla de presentación por modalidad, textos de resumen `SHORT`, informes profundos `FULL` (explicación, fortalezas, dificultades, recomendaciones) y contenidos complementarios (retos diarios / guías) en EN/ES. |
| **6** | **Precios y promociones** | Precio base USD y moneda local por cada modalidad paga, activar/desactivar promoción temporal con precio promo + fecha inicio/fin (visualización automática de precio anterior tachado y actual), enlace a bundles que incluyen el test e **historial de precios** (`price_history`). |
| **7** | **SEO y presentación** | `seo_title`, `seo_description`, `h1`, introducción, tabla comparativa `SHORT` vs `FULL`, FAQ, aviso no clínico y tests relacionados (cross-sell) en EN y ES. |
| **8** | **Estadísticas** | Resumen comercial del test y comparativa por modalidad filtrable por **período, test y moneda** (`ARS`, `USD` y futuras monedas, **siempre separadas sin conversiones automáticas**): ingresos brutos por moneda, reembolsos por moneda, ingresos netos por moneda, cantidad de ventas, ingresos por test, ingresos por cada 100 inicios (por moneda), inicios/finalizaciones, abandono por pregunta, conversión `SHORT → FULL`, rendimiento de promociones y exportación CSV. |

Además, las secciones globales del panel permanecen accesibles en la barra superior: **Dashboard Comercial Global**, **Tests**, **Bundles y Productos**, **Órdenes y Reembolsos**, **Entitlements**, **Analytics Global** y **Configuración & Auditoría** (con visor de diffs `old → new`).

---

## 5. Permisos Administrativos y Seguridad

- **Control de acceso (`PermissionService`)**:
  - Todas las rutas `/admin/*` exigen sesión autenticada con rol autorizado en servidor (nunca accesible a `role = 'user'`).
  - Toda acción `POST` valida token CSRF (`hash_equals`), tipos/whitelists de datos (precios `>= 0`, fechas UTC válidas, algoritmos registrados) y registra entrada en `audit_logs` con `actor_user_id`, `ip_hash`, `old_values_json`, `new_values_json` y timestamp UTC.
- **Historial completo de auditoría**:
  - Cambios de precios y promociones (`price_history` + `audit_logs`).
  - Publicaciones, archivados y clonados de versiones (`audit_logs`).
  - Cambios de disponibilidad, modalidades y metodología (`audit_logs`).
  - Concesiones/revocaciones manuales de entitlements y reembolsos (`audit_logs`).

---

## 6. Fases de Implementación Actualizadas (Etapas A a F)

Reorganizadas por dependencias reales sobre la base existente, integrando el modelo Freemium y el Panel Administrativo Integral en un solo flujo sin retrabajo:

### Etapa A — Evolución de BD, Disponibilidad y Motor Multi-Modalidad
- **Cambios:** Migración idempotente en `Schema.php` (`test_variants` → `test_modalities`, nuevas columnas en `tests`, `test_translations`, `test_questions`, `test_attempts`, `test_results`, `products`, `product_items`, `user_entitlements`, `analytics_events`, `audit_logs`, más nueva tabla `price_history`). Implementar `AvailabilityService` y adaptar `QuestionEngine`, `AnswerRepository`, `ScoringEngine`, `VersionManager` y `Test`.
- **Dependencias:** Base actual.
- **Criterios de aceptación:** `SHORT` (`free`) y `FULL` (`paid`) operan con preguntas, tiempos, disponibilidad y algoritmos independientes; resultados históricos no se alteran.

### Etapa B — Motor de Precios Dinámicos, Promociones, Bundles y Seguridad de Acceso
- **Cambios:** Implementar `PricingResolverService` (precios desde BD + promociones con vencimiento automático UTC), actualizar `BundlePricingService` (soporte de `modality_code` + crédito por compras previas), actualizar `OrderService` (snapshot de precio + promoción aplicada), y aplicar validación triple en `EntitlementService` + `EvaluationController` + `CheckoutController`.
- **Dependencias:** Etapa A.
- **Criterios de aceptación:** Cero precios en frontend; promociones vencidas dejan de aplicarse automáticamente; imposible acceder a `FULL` manipulando URL/parámetros; bundles no cobran entitlements duplicados.

### Etapa C — Experiencia Freemium (`SHORT` Gratuito, `FULL` Pago y Compartir)
- **Cambios:** Adaptar `ResultPresenter` por modalidad, crear `result-short.php` (resultado útil + bloque `full-upsell-block.php` con precio dinámico y anterior tachado si hay promo), actualizar `result-full.php`, crear `ShareCardService` + `ShareController` (`/share/{share_token}` sin PII) y agregar `X-Robots-Tag: noindex, nofollow` en resultados privados + `Disallow: /results/` en `robots.txt`.
- **Dependencias:** Etapa B.
- **Criterios de aceptación:** `SHORT` entrega resultado gratuito sin compra ni fricción; compartir no expone datos personales; resultados privados no son indexables.

### Etapa D — Landings SEO Freemium y Migración Completa de *The Love Language*
- **Cambios:** Actualizar `/tests/{slug}` y `/es/tests/{slug}` leyendo todos los textos comerciales, tiempos, badges, precios dinámicos y comparativa `SHORT` vs `FULL` desde BD; actualizar el seeder de *The Love Language* (`SHORT`: 15 Qs gratis, ~3 min; `FULL`: 100 Qs pago, ~12 min).
- **Dependencias:** Etapa C.
- **Criterios de aceptación:** Landings 100% administrables en EN y ES, sin textos ni precios hardcodeados, con `hreflang` y acceso directo a `SHORT` y `FULL`.

### Etapa E — Panel Administrativo Integral (Ficha de 8 Pestañas + Bundles + Auditoría)
- **Cambios:** Implementar `PermissionService`, rediseñar la ficha de cada test en `/admin/tests/{id}` con las **8 pestañas** (General, Modalidades y Planes, Preguntas, Evaluación y Puntuación, Resultados y Contenidos, Precios y Promociones con `price_history`, SEO y Presentación, Estadísticas), ampliar el gestor de Bundles para seleccionar `(test, modalidad)` + promociones temporales, y actualizar el visor de `audit_logs` con diffs `old → new`.
- **Dependencias:** Etapas A–D.
- **Criterios de aceptación:** El administrador puede crear/editar modalidades, cambiar precios/promociones, programar disponibilidad y crear nuevos tests completos sin tocar código; el sistema bloquea la publicación de configuraciones incompletas.

### Etapa F — Analítica Comercial Multimoneda y Auditoría Final de Seguridad/Rendimiento
- **Cambios:** Instrumentar todos los eventos Freemium (`modality_selected`, `short_started/completed`, `free_result_viewed`, `full_offer_viewed`, `full_started/completed`, `free_result_shared`, `promo_applied`), construir el Panel de Resumen Comercial filtrable por **período, test y moneda** (ingresos brutos, reembolsos, ingresos netos, cantidad de ventas, ingresos por test, ingresos por cada 100 inicios — todo separado por moneda sin mezclar `ARS`/`USD` —, conversión `SHORT → FULL`, rendimiento de promociones y CSV), y ejecutar la auditoría final de seguridad y rendimiento.
- **Dependencias:** Etapa E.
- **Criterios de aceptación:** Todas las métricas económicas son exactas por moneda, descontando reembolsos en la misma moneda, sin PII, exportables a CSV, con caché de disco optimizada y validaciones 100% en backend.

---

## 7. Decisiones Arquitectónicas Definitivas (Aprobadas)

| Área | Decisión Aprobada |
| :--- | :--- |
| **Roles en V1** | Únicamente `admin` (acceso total) y `user` (tests, resultados, compras, perfil). `PermissionService` desacoplado por capacidades para futuros roles granulares. Sin rol `editor` en V1. |
| **Re-ejecución de `FULL`** | `Entitlement` permanente asociado a `(user_id, test_id, modality_code)`. Permite re-ejecuciones ilimitadas de `FULL` sin pagar de nuevo; cada ejecución genera un `Attempt` y un `Result` independiente e inmutable, preservando todo el historial y respetando el versionado metodológico. |
| **Monedas y Métricas Económicas** | Separación estricta por moneda (`ARS`, `USD` y extensible ISO 4217), sin conversiones automáticas ni sumas entre monedas distintas. Transacciones guardan importe/moneda original, importe/moneda cobrado, reembolsos, fecha y snapshot histórico. Panel filtrable por período, test y moneda con ingresos brutos, reembolsos, ingresos netos, ventas, ingresos por test, ingresos por cada 100 inicios y conversión `SHORT → FULL`. |
