# MEJORA INTEGRAL DE EVALUACIONES Y MOTOR DINÁMICO DE INTERPRETACIONES — SELFDISCOVERY

**Fecha:** 2026-12-25  
**Alcance:** Aplicado de forma universal a **los 34 tests de la plataforma**, con conjunto editorial completo de referencia para `living-with-you` (*¿Qué tan difícil es convivir contigo?*).  
**Migración de base de datos:** `5.5.0` (idempotente, versionada, no destructiva).

---

## 1. Diagnóstico Inicial y Problemas Resueltos

1. **Puntuación anterior defectuosa:** `WeightedTraitStrategy` normalizaba incorrectamente opciones planas, provocando dimensiones estancadas; además faltaba soporte de ítems invertidos (`reverse`) en `DimensionPercentageStrategy` y `BipolarAxisStrategy` con opciones `single_choice` Likert 1–5.
2. **Informes estáticos:** tanto el resultado Free como el Full mostraban bloques fijos asociados solo a `primary_code`, sin analizar combinaciones entre dimensiones, niveles interpretativos (`Bajo`/`Moderado`/`Alto`), puntos de fricción estructurados, plan de 7 días ni manual personal.
3. **Riesgo de exposición de códigos internos:** sin una capa de presentación normalizada, podían mostrarse códigos técnicos como `OR`, `CO`, `ES`, `FL` si faltaba una etiqueta.
4. **Administración limitada:** no existían tablas versionadas para gestionar rangos, combinaciones ni actividades del plan de 7 días sin tocar PHP.

---

## 2. Dimensiones, Banco de Preguntas y Puntuación

- **`living-with-you`** (integrado desde [tests.md](file:///var/www/html/tests/tests.md) vía `TestsMarkdownSeeder` + `InterpretationSeeder`):
  - **Dimensiones:** `OR` (*Orden y limpieza / Tidiness & Order*), `CO` (*Comunicación doméstica / Household Communication*), `ES` (*Espacio y silencio / Space & Quiet*), `FL` (*Flexibilidad y adaptación / Flexibility & Adaptability*).
  - **Preguntas:** 12 ítems en versión corta (Free) y 20 ítems en versión larga (Full), escala Likert 1–5 bilingüe (*Nunca / Never* → *Casi siempre / Almost always*), con 5 ítems invertidos (`reverse: true`).
  - **Algoritmo:** `weighted_trait` (`min_scale: 1`, `max_scale: 5`), calculando cada dimensión de forma independiente en `0–100%` sin asumir comparaciones normativas ni diagnósticos clínicos.
- **Todos los demás tests (33 restantes):** cuentan con sus bancos completos ES/EN (32 desde `tests.md`, más `love-language` y `enneagram`), sus estrategias verificadas (`bipolar_axis`, `weighted_trait`, `archetype_rule`, `dimension_percentage`, `enneagram`) y el nuevo motor dinámico de informes.

---

## 3. Motor Dinámico de Interpretaciones (`InterpretationEngine`)

Implementado en [InterpretationEngine.php](file:///var/www/html/tests/src/Engine/InterpretationEngine.php):

- **Tablas versionadas (`Schema::upgradeToV55()`):**
  - `test_dimension_bands`: rangos `min_pct..max_pct` y nivel (`low`/`moderate`/`high`) por dimensión con títulos, interpretación, ejemplos cotidianos, fortalezas, fricciones y recomendaciones ES/EN.
  - `test_combination_rules`: reglas por pares de dimensiones (`dim_a`, `dim_b`, rangos y prioridad).
  - `test_profile_archetypes`: perfiles generales dinámicos con condiciones JSON (`dims`, `primary`, `max_spread`, `min_all`, `max_all`).
  - `test_action_items`: actividades contextuales del Plan de 7 Días disparadas por dimensión y nivel (`low`/`moderate`/`high`/`any`).
- **Fallback determinista universal:** para cualquier test que aún no tenga reglas personalizadas cargadas en esas tablas, el motor construye interpretaciones coherentes por nivel, combinaciones (principal + secundaria y principal + menor), fortalezas deduplicadas, puntos de fricción, guía práctica, plan de 7 días y manual personal sin contradicciones ni códigos internos expuestos.
- **Inmutabilidad histórica:**
  - `AnswerRepository::finalizeAttempt()` congela `rich_report_es` y `rich_report_en` dentro de `test_results.interpretation_snapshot_json`.
  - `VersionManager::cloneToDraft()` clona automáticamente las 4 tablas de reglas a la nueva versión borrador.
  - Los resultados históricos anteriores a `5.5.0` se presentan con fallback desde su `test_version_id` original sin sobrescribir la base de datos.

---

## 4. Estructura de los Nuevos Informes Free, Full y PDF

### Resultado Free ([result-short.php](file:///var/www/html/tests/templates/evaluation/result-short.php))
- Nombre dinámico del perfil y descripción personalizada.
- Dimensión predominante (porcentaje + nivel).
- 2–3 rasgos destacados.
- Vista rápida del mapa de dimensiones (barras + etiquetas textuales de nivel, accesible sin depender solo del color).
- 1 fortaleza principal y 1 posible punto de fricción.
- Oferta clara de desbloqueo Full (mantiene intacto Stripe, MercadoPago, transferencia bancaria y entitlements permanentes).

### Informe Full Permanente ([result-full.php](file:///var/www/html/tests/templates/evaluation/result-full.php))
- **A. Portada y Perfil General** (nombre del perfil, descripción, rasgos y gráfico SVG).
- **B. Mapa Completo de Dimensiones** + **Nota Metodológica** explícita (sin afirmaciones normativas ni clínicas).
- **C. Análisis Profundo por Dimensión** (ordenado por relevancia: predominante, complementaria, intermedias y menor intensidad; con ejemplos cotidianos y ajuste sugerido).
- **D. Cómo se Combinan tus Dimensiones** (interacciones por pares).
- **E. Tus Fortalezas Clave** (deduplicadas y respaldadas por puntajes).
- **F. Posibles Puntos de Fricción** (qué puede ocurrir, por qué según el perfil y cómo prevenirlo).
- **G. Guía Práctica para tu Día a Día**.
- **H. Tu Plan de Mejora de 7 Días** (7 actividades únicas con objetivo, tiempo estimado, qué observar y pregunta de reflexión).
- **I. Manual Personal** (*“Cómo convivir conmigo”* en `living-with-you`, o *“Mi guía personal”* en el resto de los tests), en primera persona, **privado por defecto**, con botón dedicado **«Imprimir solo este manual»** (`body.print-manual-only`) y reglas `@media print` con `break-inside: avoid` y `break-after: avoid`.

---

## 5. Administración desde el Panel (ES/EN)

En `/admin/tests/{id}?tab=results` ([test-sheet.php](file:///var/www/html/tests/templates/admin/test-sheet.php) + [AdminController.php](file:///var/www/html/tests/src/Controllers/AdminController.php)):
- Gestión completa de **Rangos por Dimensión**, **Combinaciones entre Dimensiones** y **Actividades del Plan de 7 Días** en ES/EN.
- **Solo editable en versiones `draft`** (clonar a borrador primero para preservar resultados históricos).
- Validaciones backend con CSRF y `PermissionService`:
  - Bloqueo de rangos superpuestos (`NOT (max_pct < ? OR min_pct > ?)`).
  - Validación de dimensiones existentes en la versión y `dim_a !== dim_b`.
  - Validación de títulos/objetivos obligatorios en ambos idiomas.
  - Registro en `AuditService`.

---

## 6. Archivos Creados y Modificados

- [Schema.php](file:///var/www/html/tests/src/Core/Schema.php) (`upgradeToV55`)
- [InterpretationEngine.php](file:///var/www/html/tests/src/Engine/InterpretationEngine.php) *(nuevo)*
- [InterpretationSeeder.php](file:///var/www/html/tests/src/Core/InterpretationSeeder.php) *(nuevo)*
- [VersionManager.php](file:///var/www/html/tests/src/Engine/VersionManager.php)
- [AnswerRepository.php](file:///var/www/html/tests/src/Engine/AnswerRepository.php)
- [ResultPresenter.php](file:///var/www/html/tests/src/Engine/ResultPresenter.php)
- [AdminController.php](file:///var/www/html/tests/src/Controllers/AdminController.php)
- [index.php](file:///var/www/html/tests/public/index.php) (`schema_version = 5.5.0` y rutas admin de reglas)
- [result-short.php](file:///var/www/html/tests/templates/evaluation/result-short.php)
- [result-full.php](file:///var/www/html/tests/templates/evaluation/result-full.php)
- [test-sheet.php](file:///var/www/html/tests/templates/admin/test-sheet.php)
- [evaluation.css](file:///var/www/html/tests/public/assets/css/evaluation.css)
- [core.js](file:///var/www/html/tests/public/assets/js/core.js)

---

## 7. Pruebas Ejecutadas y Limitaciones Metodológicas

### Verificaciones CLI ejecutadas
- **Sintaxis PHP (`php -l`):** 0 errores en los 11 archivos PHP/templates modificados.
- **Pruebas de los 8 perfiles requeridos en `living-with-you` (ES y EN):**
  1. Comunicación alta + Espacio alto → `independent-communicator`
  2. Orden alto + Flexibilidad baja → `structured-organizer`
  3. Adaptabilidad alta + Comunicación baja → `adaptable-harmonizer`
  4. Dimensiones equilibradas → `balanced-pragmatic`
  5. Puntuaciones bajas generales → `low-intensity-reflective`
  6. Dimensión claramente predominante (`OR`) → `dominant-focus`
  7. Respuestas neutrales (`50%`) → `balanced-pragmatic`
  8. Respuestas extremas (`100%`) → `independent-communicator`
- **Validaciones aprobadas (`ALL_8_PROFILES_AND_32_TESTS_RICH_REPORTS_VERIFIED_OK`):** cero códigos internos filtrados (`OR`/`CO`/`ES`/`FL`), 7 días únicos sin duplicados, 7 ítems en Manual Personal y generación exitosa en ES y EN para los 32 tests de `tests.md`.
- *Nota:* respetando tu regla global, no se ejecutaron pruebas automáticas de navegador ni subagents.

### Limitaciones metodológicas
- Esta plataforma y sus evaluaciones son **herramientas orientativas de autoconocimiento y reflexión personal**; no están validadas psicométricamente con muestras normativas empíricas ni constituyen diagnósticos médicos o psicológicos.
- `living-with-you` cuenta con reglas curadas específicas precargadas (`InterpretationSeeder`); los otros 33 tests utilizan el motor universal con síntesis por nivel y pueden enriquecerse progresivamente con bandas, combinaciones y actividades propias desde `/admin/tests/{id}?tab=results` sin modificar código PHP.

