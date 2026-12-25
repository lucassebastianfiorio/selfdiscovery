# Listado de Tests Cargados — SelfDiscovery

**Fecha:** 2026-12-25  
**Migración:** `5.4.0` (`TestsMarkdownSeeder` + `EnneagramSeeder` + `Schema::seedLoveLanguage`)  
**Total de evaluaciones integradas:** 34 (**34 publicadas (`active`)**, con versiones corta y larga ES/EN, escalas Likert/elección y producto individual USD + ARS)

---

## 1. Personalidad y autoconocimiento (8)

| # | Slug | Nombre (ES) | Estado | Algoritmo | Ítems (Corta / Larga) | Inversos | Notas |
|---|---|---|---|---|---|---|---|
| 1 | `16-personalities` | 16 Personalidades (Perfil de 4 Dimensiones) | **Publicado (`active`)** | `bipolar_axis` | 12 / 32 | 15 | 4 ejes + 16 tipos, soporta pareja |
| 2 | `enneagram` | Eneagrama de Personalidad | **Publicado (`active`)** | `enneagram` | 27 / 54 | 0 | 9 eneatipos + ala dominante |
| 3 | `big-five` | Big Five (Cinco Grandes Rasgos) | **Publicado (`active`)** | `weighted_trait` | 15 / 35 | 10 | 5 rasgos (O, C, E, A, N) |
| 4 | `emotional-intelligence` | Inteligencia Emocional | **Publicado (`active`)** | `weighted_trait` | 12 / 28 | 8 | 4 subescalas (SA, SR, EM, SS) |
| 5 | `introversion-extraversion` | Introversión o Extroversión | **Publicado (`active`)** | `bipolar_axis` | 10 / 24 | 11 | Eje bipolar EX/IN |
| 6 | `self-esteem` | Autoestima y Valoración Personal | **Publicado (`active`)** | `weighted_trait` | 10 / 24 | 10 | 4 subescalas (SW, SC, BD, CR) |
| 7 | `personal-strengths` | Fortalezas Personales | **Publicado (`active`)** | `dimension_percentage` | 12 / 28 | 0 | 4 dominios (EX, AN, RE, CR) |
| 8 | `highly-sensitive-person` | Persona Altamente Sensible (PAS) | **Publicado (`active`)** | `weighted_trait` | 12 / 28 | 0 | Marco DOES (DP, OE, ER, SS) |

---

## 2. Amor y relaciones (8)

| # | Slug | Nombre (ES) | Estado | Algoritmo | Ítems (Corta / Larga) | Inversos | Notas |
|---|---|---|---|---|---|---|---|
| 9 | `love-language` | 5 Lenguajes del Amor | **Publicado (`active`)** | `dimension_percentage` | 15 / 100 | 0 | 5 lenguajes, soporta pareja |
| 10 | `attachment-style` | Estilos de Apego | **Publicado (`active`)** | `archetype_rule` | 12 / 28 | 8 | AX/AV → SECURE, ANXIOUS, AVOIDANT, DISORGANIZED; pareja |
| 11 | `couple-compatibility` | Compatibilidad de Pareja | **Publicado (`active`)** | `weighted_trait` | 12 / 28 | 8 | 4 subescalas, soporta pareja |
| 12 | `love-personality` | Personalidad en el Amor | **Publicado (`active`)** | `dimension_percentage` | 12 / 28 | 0 | 4 estilos, soporta pareja |
| 13 | `relationship-jealousy` | Celos en la Pareja | **Publicado (`active`)** | `weighted_trait` | 12 / 28 | 8 | 4 subescalas |
| 14 | `emotional-dependency` | Dependencia Emocional | **Publicado (`active`)** | `weighted_trait` | 12 / 24 | 8 | Aviso no clínico |
| 15 | `toxic-relationships-red-flags` | Relaciones Tóxicas y Red Flags | **Publicado (`active`)** | `weighted_trait` | 12 / 24 | 0 | 4 subescalas |
| 16 | `sexual-compatibility` | Compatibilidad Sexual (+18) | **Publicado (`active`)** | `weighted_trait` | 12 / 24 | 8 | Control +18 (POST+CSRF), soporta pareja |

---

## 3. Trabajo y vocación (6)

| # | Slug | Nombre (ES) | Estado | Algoritmo | Ítems (Corta / Larga) | Inversos | Notas |
|---|---|---|---|---|---|---|---|
| 17 | `vocational-test` | Test Vocacional | **Publicado (`active`)** | `dimension_percentage` | 12 / 24 | 0 | 6 áreas RIASEC |
| 18 | `career-orientation` | Orientación Profesional | **Publicado (`active`)** | `weighted_trait` | 12 / 24 | 0 | 6 anclas de carrera |
| 19 | `disc-profile` | Perfil Conductual DISC | **Publicado (`active`)** | `dimension_percentage` | 12 / 24 | 0 | 4 estilos (D, I, S, C) |
| 20 | `professional-strengths` | Fortalezas Profesionales | **Publicado (`active`)** | `dimension_percentage` | 12 / 24 | 0 | 4 dominios |
| 21 | `leadership-style` | Estilos de Liderazgo | **Publicado (`active`)** | `dimension_percentage` | 12 / 24 | 0 | 4 estilos |
| 22 | `skills-and-competencies` | Habilidades y Competencias | **Publicado (`active`)** | `weighted_trait` | 12 / 24 | 0 | 4 competencias |

---

## 4. Psicología y bienestar (6)

| # | Slug | Nombre (ES) | Estado | Algoritmo | Ítems (Corta / Larga) | Inversos | Notas |
|---|---|---|---|---|---|---|---|
| 23 | `stress-assessment` | Nivel y Fuentes de Estrés | **Publicado (`active`)** | `weighted_trait` | 12 / 24 | 2 | Aviso no clínico |
| 24 | `anxiety-check` | Cuestionario Orientativo de Ansiedad | **Publicado (`active`)** | `weighted_trait` | 12 / 24 | 2 | Aviso no clínico |
| 25 | `burnout-check` | Señales de Burnout Laboral | **Publicado (`active`)** | `weighted_trait` | 12 / 24 | 6 | Aviso no clínico |
| 26 | `emotional-management` | Gestión Emocional | **Publicado (`active`)** | `weighted_trait` | 12 / 24 | 6 | 4 estrategias |
| 27 | `communication-styles` | Estilos de Comunicación | **Publicado (`active`)** | `dimension_percentage` | 12 / 24 | 0 | 4 estilos, soporta pareja |
| 28 | `defense-mechanisms` | Mecanismos de Defensa | **Publicado (`active`)** | `dimension_percentage` | 12 / 24 | 0 | 4 mecanismos |

---

## 5. Entretenimiento y viralidad (6)

| # | Slug | Nombre (ES) | Estado | Algoritmo | Ítems (Corta / Larga) | Inversos | Notas |
|---|---|---|---|---|---|---|---|
| 29 | `fictional-character` | ¿Qué personaje de ficción eres? | **Publicado (`active`)** | `weighted_trait` | 12 / 20 | 0 | 4 ejes narrativos |
| 30 | `mental-age` | ¿Qué edad mental tienes? | **Publicado (`active`)** | `dimension_percentage` | 10 / 20 | 4 | 4 ejes |
| 31 | `types-of-intelligence` | Tipos de Inteligencia | **Publicado (`active`)** | `dimension_percentage` | 16 / 24 | 0 | 8 inteligencias |
| 32 | `personality-archetype` | Arquetipo de Personalidad | **Publicado (`active`)** | `weighted_trait` | 12 / 24 | 0 | 6 arquetipos |
| 33 | `living-with-you` | ¿Qué tan difícil es convivir contigo? | **Publicado (`active`)** | `weighted_trait` | 12 / 20 | 5 | 4 subescalas, soporta pareja |
| 34 | `red-and-green-flags` | Banderas Rojas y Verdes | **Publicado (`active`)** | `dimension_percentage` | 12 / 24 | 0 | GF vs. RF, soporta pareja |
