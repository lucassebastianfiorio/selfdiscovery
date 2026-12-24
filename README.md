# SelfDiscovery Tests

Plataforma web **standalone, multi-test y bilingüe (ES / EN)** para evaluaciones de autoconocimiento, personalidad, relaciones, trabajo y bienestar, construida con **PHP puro, MySQL/MariaDB (PDO), CSS3 puro y Vanilla JavaScript**, compatible con hosting compartido (cPanel / Apache / LAMP).

## Características principales

- **Catálogo multi-test dinámico:** 34 evaluaciones organizadas en 5 categorías (*Personalidad y autoconocimiento*, *Amor y relaciones*, *Trabajo y vocación*, *Psicología y bienestar*, *Entretenimiento y viralidad*), totalmente administrables desde el panel sin modificar código.
- **Motor universal de evaluación y versionado:** Preguntas, opciones, dimensiones, ponderaciones, reglas de puntuación e interpretaciones versionadas para preservar la integridad de resultados históricos.
- **Modelo comercial Freemium y pagos únicos:**
  - Modalidad gratuita con resultado inmediato y modalidad completa con acceso permanente (sin caducidad).
  - Persistencia de intentos para usuarios invitados: permite completar el test, registrarse/iniciar sesión y desbloquear el informe completo sin volver a responder preguntas.
  - Precios en **USD y ARS**, promociones con fechas, bundles con descuento automático de productos ya adquiridos y sistema de `entitlements` independiente.
- **Pasarelas de pago:**
  - **Stripe Checkout** (pagos únicos + webhooks idempotentes).
  - **MercadoPago Checkout Pro** (pagos únicos + webhooks idempotentes).
  - **Transferencia bancaria** con carga segura de comprobantes fuera del directorio público, revisión administrativa y activación automática del acceso al aprobar.
- **Panel de administración completo (ES / EN):**
  - Gestión de tests, modalidades, preguntas, resultados, productos, bundles, derechos de acceso (entitlements), usuarios, órdenes y transferencias.
  - Notificaciones en vivo para el administrador y sondeo de activación automática para el usuario tras el pago.
  - Analíticas comerciales separadas por moneda y exportación CSV.
  - Auditoría de cambios administrativos y acciones sensibles.
- **Diseño y experiencia:**
  - Sistema visual Glassmorphism con soporte para **modo claro, oscuro y del sistema** (WCAG 2.2 AA).
  - Informes con gráficos SVG nativos y estilos de impresión optimizados para exportación en PDF.
  - Indicador visual de tests ya completados por el usuario.

## Stack tecnológico

- **Backend:** PHP 8.1+ (sin frameworks), PDO, sesiones seguras, protección CSRF/XSS/SQLi/IDOR y rate limiting.
- **Base de datos:** MySQL 8+ / MariaDB 10.4+ (`utf8mb4`).
- **Frontend:** HTML5, CSS3 puro (Design Tokens), Vanilla JS, gráficos SVG.
- **Servidor:** Apache con `mod_rewrite` (`.htaccess`).

## Estructura del proyecto

```text
├── config/
│   └── config.example.php      # Plantilla de configuración (config.php está ignorado en Git)
├── content/                    # Semillas y contenidos iniciales
├── cron/                       # Tareas programadas (limpieza / mantenimiento)
├── public/                     # Punto de entrada público y assets (CSS, JS, imágenes)
├── src/                        # Núcleo MVC, servicios, repositorios, controladores y pasarelas
├── storage/                    # Logs, caché y comprobantes privados (ignorado en Git)
├── templates/                  # Vistas públicas, usuario y panel administrativo
├── .htaccess                   # Reglas de enrutamiento y seguridad Apache
├── index.php                   # Front controller
└── install_private.php         # Instalador privado / migraciones iniciales
```

## Instalación

1. **Clonar el repositorio:**
   ```bash
   git clone git@github.com:lucassebastianfiorio/selfdiscovery.git
   cd selfdiscovery
   ```

2. **Configurar el entorno:**
   Copiar `config/config.example.php` a `config/config.php` y completar los datos de conexión a MySQL, la URL base y una clave secreta aleatoria de 64 caracteres hexadecimales (`app.key`):
   ```bash
   cp config/config.example.php config/config.php
   ```

3. **Permisos de almacenamiento:**
   Asegurarse de que el usuario del servidor web (ej. `www-data`) tenga permisos de escritura en `storage/` (`storage/logs`, `storage/cache`, `storage/private`).

4. **Base de datos y migraciones:**
   Crear la base de datos en MySQL/MariaDB y ejecutar las migraciones/instalador inicial.

5. **Apache:**
   Verificar que `mod_rewrite` y `AllowOverride All` estén habilitados para que `.htaccess` enrute las peticiones correctamente.

## Ramas

- `main`: rama estable de producción.
- `develop`: rama de integración y desarrollo activo.

