<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Seeds curated, bilingual (neutral ES / EN) dynamic interpretation rules
 * (dimension bands, pairwise combinations, general profiles, and 7-day action items)
 * for flagship test 'living-with-you' (idempotent, version-safe).
 */
final class InterpretationSeeder
{
    public static function seedAll(PDO $pdo): void
    {
        self::seedLivingWithYou($pdo);
    }

    /**
     * Pure rule set getter so CLI unit tests can exercise the exact living-with-you rules without DB.
     */
    public static function livingWithYouRules(): array
    {
        $bands = [
            // OR — Orden y Limpieza
            [
                'dimension_code' => 'OR', 'min_pct' => 0, 'max_pct' => 33, 'level_code' => 'low',
                'title_es' => 'Relación relajada con el orden cotidiano',
                'title_en' => 'Relaxed Relationship with Everyday Tidiness',
                'summary_es' => 'El desorden visual ligero no suele generarte tensión inmediata. Priorizas la comodidad y la funcionalidad del momento por encima de mantener cada superficie impecable.',
                'summary_en' => 'Light visual clutter rarely triggers immediate stress for you. You prioritize comfort and ease in the moment over keeping every surface spotless.',
                'daily_examples_json_es' => ['Puedes dejar una taza o prenda a la vista hasta que decidas ordenar todo junto.', 'Te cuesta percibir urgencia en tareas domésticas pequeñas que a otras personas les saltan a la vista.'],
                'daily_examples_json_en' => ['You may leave a mug or jacket out until you decide to tidy up in one batch.', 'Small chores others notice immediately may not register as urgent to you.'],
                'strengths_json_es' => ['No generas presión ni microcontrol sobre pequeños detalles visuales del hogar.', 'Creas un ambiente distendido donde el espacio se siente habitable y sin rigidez.'],
                'strengths_json_en' => ['You avoid nitpicking or policing minor visual details around the home.', 'You help create a relaxed space that feels livable rather than rigid.'],
                'frictions_json_es' => ['Quienes necesitan orden visual para descansar pueden interpretar tu relajación como falta de consideración.'],
                'frictions_json_en' => ['People who need visual order to unwind may misread your relaxed standard as indifference.'],
                'recommendations_json_es' => ['Acuerda dos o tres zonas comunes “siempre despejadas” (como cocina o mesa) y mantén tu ritmo en tu espacio privado.'],
                'recommendations_json_en' => ['Agree on two or three shared “always-clear” zones (like the kitchen counter) while keeping your own rhythm in private areas.'],
            ],
            [
                'dimension_code' => 'OR', 'min_pct' => 34, 'max_pct' => 66, 'level_code' => 'moderate',
                'title_es' => 'Orden práctico y negociable',
                'title_en' => 'Practical, Negotiable Tidiness',
                'summary_es' => 'Aprecias los espacios comunes limpios y funcionales, pero toleras el desorden temporal cuando hay semanas ocupadas. Te resulta natural acordar estándares razonables.',
                'summary_en' => 'You appreciate clean, functional shared spaces while tolerating temporary clutter during busy weeks. Setting reasonable shared standards feels natural to you.',
                'daily_examples_json_es' => ['Recoges los espacios compartidos con regularidad sin obsesionarte con la perfección.', 'Puedes adaptarte tanto a convivientes más ordenados como a otros más relajados si hay reglas claras.'],
                'daily_examples_json_en' => ['You keep shared areas reasonably tidy without obsessing over perfection.', 'You can adapt to both neater and more relaxed housemates when expectations are clear.'],
                'strengths_json_es' => ['Equilibrio saludable entre cuidado del hogar y flexibilidad cotidiana.', 'Facilidad para proponer repartos de tareas realistas.'],
                'strengths_json_en' => ['Healthy balance between caring for the home and everyday flexibility.', 'Ease in proposing realistic chore agreements.'],
                'frictions_json_es' => ['Si el reparto de tareas queda sin definir, puedes terminar asumiendo más de lo que te corresponde sin darte cuenta.'],
                'frictions_json_en' => ['If chores are left undefined, you may quietly absorb more than your fair share.'],
                'recommendations_json_es' => ['Define rutinas simples por frecuencia (diarias vs. semanales) para evitar suposiciones.'],
                'recommendations_json_en' => ['Define simple routines by cadence (daily vs. weekly) to avoid silent assumptions.'],
            ],
            [
                'dimension_code' => 'OR', 'min_pct' => 67, 'max_pct' => 100, 'level_code' => 'high',
                'title_es' => 'Alta sensibilidad al orden y la limpieza',
                'title_en' => 'High Sensitivity to Order & Cleanliness',
                'summary_es' => 'El estado físico del entorno impacta directamente tu calma mental. Un espacio ordenado y limpio te permite descansar y concentrarte; el desorden acumulado en zonas comunes te genera desgaste rápido.',
                'summary_en' => 'The physical state of your home directly affects your mental calm. A clean, tidy space helps you relax and focus, whereas lingering clutter in shared zones drains you quickly.',
                'daily_examples_json_es' => ['Notas enseguida platos sin lavar, objetos fuera de lugar o superficies sin limpiar.', 'Prefieres resolver el orden en el momento antes de sentarte a descansar.'],
                'daily_examples_json_en' => ['You notice unwashed dishes, misplaced items, or messy counters right away.', 'You prefer resetting a room before sitting down to unwind.'],
                'strengths_json_es' => ['Aportas cuidado constante, higiene y organización visible a los espacios compartidos.', 'Previenes acumulaciones que complican la logística doméstica.'],
                'strengths_json_en' => ['You bring consistent care, hygiene, and visible organization to shared rooms.', 'You prevent buildup that complicates household logistics.'],
                'frictions_json_es' => ['Puedes frustrarte si esperas que los demás noten el desorden con la misma rapidez que tú.', 'El exceso de correcciones sobre el orden puede hacer que otros se sientan vigilados.'],
                'frictions_json_en' => ['Frustration can build if you expect others to spot clutter as quickly as you do.', 'Frequent reminders about tidiness can make others feel policed.'],
                'recommendations_json_es' => ['Distingue entre estándares no negociables (higiene en cocina/baño) y detalles secundarios negociables.', 'Acuerda horarios de cierre del día en lugar de pedir orden inmediato a cada minuto.'],
                'recommendations_json_en' => ['Separate non-negotiables (kitchen/bath hygiene) from negotiable visual details.', 'Agree on a nightly reset time instead of expecting instant tidying every minute.'],
            ],

            // CO — Comunicación Doméstica
            [
                'dimension_code' => 'CO', 'min_pct' => 0, 'max_pct' => 33, 'level_code' => 'low',
                'title_es' => 'Tendencia a postergar o evitar conversaciones incómodas',
                'title_en' => 'Tendency to Postpone Uncomfortable Conversations',
                'summary_es' => 'Cuando algo te molesta en la convivencia, tiendes a guardarlo para evitar tensión inmediata o esperando que el otro lo note por sí solo. Esto puede acumular desgaste silencioso.',
                'summary_en' => 'When something bothers you at home, you tend to hold it in to avoid immediate tension or hope the other person notices on their own. Over time this can create quiet buildup.',
                'daily_examples_json_es' => ['Aceptas cambios o hábitos que te incomodan y luego notas irritación acumulada.', 'Prefieres cambiar de tema o distanciarte antes que plantear una queja directa.'],
                'daily_examples_json_en' => ['You go along with habits that bother you and later feel lingering resentment.', 'You prefer stepping back or changing the subject rather than raising a direct request.'],
                'strengths_json_es' => ['Evitas discusiones impulsivas por detalles menores que se disipan solos.'],
                'strengths_json_en' => ['You avoid impulsive arguments over minor annoyances that pass quickly.'],
                'frictions_json_es' => ['Pequeñas incomodidades no expresadas pueden estallar de golpe días después.', 'Quienes conviven contigo pueden no saber qué necesitas hasta que el malestar ya es alto.'],
                'frictions_json_en' => ['Unspoken annoyances can surface abruptly days later.', 'Housemates may have no idea what you need until tension is already high.'],
                'recommendations_json_es' => ['Usa una fórmula breve y sin reproche: “Cuando pasa X, me ayudaría mucho si acordamos Y”.', 'Pacta una revisión semanal de 10 minutos para hablar de convivencia antes de que haya malestar.'],
                'recommendations_json_en' => ['Use a short, blame-free script: “When X happens, it would really help me if we agree on Y.”', 'Set a 10-minute weekly check-in to discuss household tweaks before tension builds.'],
            ],
            [
                'dimension_code' => 'CO', 'min_pct' => 34, 'max_pct' => 66, 'level_code' => 'moderate',
                'title_es' => 'Comunicación selectiva y prudente',
                'title_en' => 'Selective, Measured Communication',
                'summary_es' => 'Expresas lo importante cuando hace falta, eligiendo el momento adecuado. Sueles buscar un equilibrio entre cuidar el clima del hogar y defender tus acuerdos.',
                'summary_en' => 'You speak up on important topics when needed while picking a calm moment. You balance protecting household harmony with stating your boundaries.',
                'daily_examples_json_es' => ['Sueles esperar a estar tranquilo/a antes de conversar sobre un desacuerdo doméstico.', 'Escuchas el punto de vista ajeno antes de proponer un ajuste.'],
                'daily_examples_json_en' => ['You usually wait until you feel calm before bringing up a household disagreement.', 'You listen to the other perspective before suggesting an adjustment.'],
                'strengths_json_es' => ['Buen criterio para elegir el momento y el tono de las conversaciones.', 'Disposición genuina para negociar acuerdos intermedios.'],
                'strengths_json_en' => ['Good judgment around timing and tone during conversations.', 'Genuine willingness to negotiate middle-ground agreements.'],
                'frictions_json_es' => ['En semanas de mucho cansancio puedes dejar pasar temas importantes por falta de energía.'],
                'frictions_json_en' => ['During exhausting weeks you may let important topics slide due to low energy.'],
                'recommendations_json_es' => ['Cuando postergues una charla por cansancio, ponle día y hora para que no quede olvidada.'],
                'recommendations_json_en' => ['When postponing a conversation due to fatigue, set a specific time to revisit it.'],
            ],
            [
                'dimension_code' => 'CO', 'min_pct' => 67, 'max_pct' => 100, 'level_code' => 'high',
                'title_es' => 'Comunicación directa y orientación a acuerdos',
                'title_en' => 'Direct, Agreement-Oriented Communication',
                'summary_es' => 'Prefieres hablar las cosas a tiempo y con claridad antes de que se vuelvan un problema. Valorar el diálogo explícito te permite resolver desacuerdos con rapidez.',
                'summary_en' => 'You prefer addressing issues early and clearly before they grow into problems. Valuing explicit dialogue helps you resolve disagreements efficiently.',
                'daily_examples_json_es' => ['Propones soluciones concretas cuando surge un roce por horarios, gastos o tareas.', 'Agradeces cuando los demás te dicen directamente qué necesitan sin rodeos.'],
                'daily_examples_json_en' => ['You propose concrete solutions when friction arises around schedules, bills, or chores.', 'You appreciate when others tell you directly what they need without hinting.'],
                'strengths_json_es' => ['Previenes resentimientos ocultos al poner las expectativas sobre la mesa.', 'Facilitar acuerdos claros genera seguridad y previsibilidad en el hogar.'],
                'strengths_json_en' => ['You prevent hidden resentment by placing expectations openly on the table.', 'Creating clear agreements builds predictability and trust at home.'],
                'frictions_json_es' => ['Quienes necesitan más tiempo para procesar pueden sentirse presionados si buscas resolver todo al instante.'],
                'frictions_json_en' => ['People who need time to process may feel pressured if you push for an immediate resolution.'],
                'recommendations_json_es' => ['Pregunta antes de iniciar una charla profunda: “¿Es buen momento ahora o prefieres que lo hablemos esta noche?”.'],
                'recommendations_json_en' => ['Check timing before a deeper talk: “Is now a good moment, or would tonight work better?”'],
            ],

            // ES — Espacio y Silencio
            [
                'dimension_code' => 'ES', 'min_pct' => 0, 'max_pct' => 33, 'level_code' => 'low',
                'title_es' => 'Alta comodidad con la cercanía y el movimiento compartido',
                'title_en' => 'High Comfort with Shared Activity & Closeness',
                'summary_es' => 'Disfrutas de un hogar con vida, conversación espontánea y compañía frecuente. El ruido moderado o las visitas no suelen interrumpir tu bienestar.',
                'summary_en' => 'You enjoy a lively home with spontaneous conversation and frequent company. Everyday noise or guests rarely disrupt your sense of ease.',
                'daily_examples_json_es' => ['Te recarga charlar al llegar a casa o compartir comidas improvisadas.', 'Te resulta natural abrir el espacio a amigos o actividades grupales.'],
                'daily_examples_json_en' => ['Chatting right after getting home or sharing impromptu meals energizes you.', 'Hosting friends or shared activities feels natural to you.'],
                'strengths_json_es' => ['Aportas calidez, cercanía y energía acogedora a la vida cotidiana.'],
                'strengths_json_en' => ['You bring warmth, closeness, and welcoming energy to daily home life.'],
                'frictions_json_es' => ['Puedes subestimar cuánto silencio o tiempo a solas necesita alguien más sensible a los estímulos.'],
                'frictions_json_en' => ['You may underestimate how much quiet or alone time a more noise-sensitive housemate needs.'],
                'recommendations_json_es' => ['Consulta con anticipación antes de invitar visitas y respeta las señales de descanso de los demás.'],
                'recommendations_json_en' => ['Check in ahead of time before inviting guests and honor others’ quiet-time cues.'],
            ],
            [
                'dimension_code' => 'ES', 'min_pct' => 34, 'max_pct' => 66, 'level_code' => 'moderate',
                'title_es' => 'Equilibrio entre compañía y privacidad',
                'title_en' => 'Balanced Need for Company & Privacy',
                'summary_es' => 'Disfrutas tanto de compartir momentos en casa como de reservar ratos de tranquilidad. Tu necesidad de silencio varía según el nivel de cansancio del día.',
                'summary_en' => 'You enjoy both shared time at home and pockets of quiet privacy. Your need for silence shifts naturally depending on how demanding your day was.',
                'daily_examples_json_es' => ['Alternas fácilmente entre charlas compartidas y ratos individuales sin sentir tensión.'],
                'daily_examples_json_en' => ['You switch smoothly between shared conversation and solo downtime without tension.'],
                'strengths_json_es' => ['Facilidad para sintonizar con convivientes tanto sociables como reservados.'],
                'strengths_json_en' => ['Ease in relating to both sociable and more private housemates.'],
                'frictions_json_es' => ['En días de sobrecarga puedes necesitar silencio repentino sin haberlo avisado.'],
                'frictions_json_en' => ['On draining days you may suddenly crave quiet without having signaled it.'],
                'recommendations_json_es' => ['Usa una frase breve al llegar en días pesados: “Hoy necesito 30 minutos de silencio para recargar y luego charlamos”.'],
                'recommendations_json_en' => ['Use a quick cue on heavy days: “I need 30 quiet minutes to recharge, then I would love to catch up.”'],
            ],
            [
                'dimension_code' => 'ES', 'min_pct' => 67, 'max_pct' => 100, 'level_code' => 'high',
                'title_es' => 'Necesidad elevada de espacio personal y calma sonora',
                'title_en' => 'High Need for Personal Space & Quiet',
                'summary_es' => 'Tu bienestar cotidiano depende fuertemente de contar con silencio, previsibilidad y tiempo a solas sin interrupciones. Esta es una preferencia legítima de recarga, no un rechazo hacia los demás.',
                'summary_en' => 'Your daily well-being relies strongly on quiet, predictability, and uninterrupted alone time. This is a legitimate recharge preference, not a rejection of others.',
                'daily_examples_json_es' => ['Las visitas sin aviso, la música alta o las interrupciones constantes te agotan rápidamente.', 'Valoras tener un rincón propio o franjas horarias de silencio garantizado.'],
                'daily_examples_json_en' => ['Unannounced guests, loud audio, or frequent interruptions drain your energy quickly.', 'You deeply value a personal corner or guaranteed quiet hours.'],
                'strengths_json_es' => ['Sueles ser muy respetuoso/a de la privacidad, los horarios de descanso y el espacio ajeno.'],
                'strengths_json_en' => ['You tend to be deeply respectful of others’ privacy, rest hours, and personal space.'],
                'frictions_json_es' => ['Otros pueden interpretar tu necesidad de retiro como frialdad si no la explicas de antemano.'],
                'frictions_json_en' => ['Others may mistake your need to retreat for coldness if you do not explain it warmly upfront.'],
                'recommendations_json_es' => ['Explica en un momento de calma que tus pausas a solas te permiten volver más presente y de mejor humor.', 'Acuerda aviso previo para visitas y uso de auriculares en horarios de descanso.'],
                'recommendations_json_en' => ['Explain during a calm moment that solo recharge time helps you show up warmer and more present.', 'Agree on advance notice for guests and headphones during quiet hours.'],
            ],

            // FL — Flexibilidad y Adaptación
            [
                'dimension_code' => 'FL', 'min_pct' => 0, 'max_pct' => 33, 'level_code' => 'low',
                'title_es' => 'Alta preferencia por rutinas estables y previsibilidad',
                'title_en' => 'Strong Preference for Stable Routines & Predictability',
                'summary_es' => 'Te sientes mucho más tranquilo/a cuando las rutinas, horarios y acuerdos domésticos se mantienen estables. Los cambios de último minuto suelen generarte incomodidad o estrés.',
                'summary_en' => 'You feel significantly calmer when household routines, schedules, and agreements stay steady. Last-minute shifts tend to trigger discomfort or stress.',
                'daily_examples_json_es' => ['Prefieres saber con antelación cómo se organiza la semana y quién hace cada tarea.', 'Los imprevistos domésticos te descolocan más que el esfuerzo de la tarea en sí.'],
                'daily_examples_json_en' => ['You prefer knowing ahead of time how the week flows and who handles each task.', 'Household surprises unsettle you more than the effort of the task itself.'],
                'strengths_json_es' => ['Aportas constancia, previsibilidad y cumplimiento confiable a la vida compartida.'],
                'strengths_json_en' => ['You bring consistency, predictability, and reliable follow-through to shared life.'],
                'frictions_json_es' => ['La rigidez ante imprevistos reales puede tensar el clima cuando el otro necesita improvisar.'],
                'frictions_json_en' => ['Holding tightly to plans during genuine surprises can create tension when others need to improvise.'],
                'recommendations_json_es' => ['Acuerda un margen de “aviso anticipado” (ej. 24 horas para cambios no urgentes) y reserva pequeños espacios sin agenda.'],
                'recommendations_json_en' => ['Agree on an “advance notice” buffer (e.g., 24 hours for non-urgent shifts) and leave small unscheduled pockets.'],
            ],
            [
                'dimension_code' => 'FL', 'min_pct' => 34, 'max_pct' => 66, 'level_code' => 'moderate',
                'title_es' => 'Adaptabilidad equilibrada',
                'title_en' => 'Balanced Adaptability',
                'summary_es' => 'Valoras ciertos acuerdos básicos, pero puedes ajustar planes cuando surgen imprevistos sin perder la calma. Sueles distinguir entre cambios menores y compromisos importantes.',
                'summary_en' => 'You value core household agreements while staying calm when plans shift unexpectedly. You distinguish easily between minor tweaks and core commitments.',
                'daily_examples_json_es' => ['Reorganizas horarios o tareas con naturalidad si alguien tiene una semana complicada.'],
                'daily_examples_json_en' => ['You adjust schedules or chores smoothly when someone has a demanding week.'],
                'strengths_json_es' => ['Combinas confiabilidad con cintura para absorber imprevistos cotidianos.'],
                'strengths_json_en' => ['You combine reliability with composure when handling everyday surprises.'],
                'frictions_json_es' => ['Si siempre cedes primero, puedes terminar asumiendo cambios que no te convienen.'],
                'frictions_json_en' => ['If you always flex first, you may absorb adjustments that do not actually work for you.'],
                'recommendations_json_es' => ['Deja claros tus dos o tres límites no negociables para que tu flexibilidad no se vuelva desgaste.'],
                'recommendations_json_en' => ['Clarify your two or three non-negotiables so your flexibility stays sustainable.'],
            ],
            [
                'dimension_code' => 'FL', 'min_pct' => 67, 'max_pct' => 100, 'level_code' => 'high',
                'title_es' => 'Alta flexibilidad y fluidez ante cambios',
                'title_en' => 'High Flexibility & Ease with Change',
                'summary_es' => 'Te adaptas con mucha soltura a distintos ritmos, horarios y estilos de convivencia. Rara vez entras en conflicto por cambios de planes o diferencias de rutina.',
                'summary_en' => 'You adapt smoothly to different rhythms, schedules, and living styles. Shifting plans or differing routines rarely cause you stress.',
                'daily_examples_json_es' => ['Improvisas cenas, horarios o repartos sobre la marcha sin incomodarte.'],
                'daily_examples_json_en' => ['You improvise meals, timings, or routines on the fly without stress.'],
                'strengths_json_es' => ['Facilidad para convivir con perfiles muy distintos y amortiguar tensiones cotidianas.', 'Baja fricción ante cambios inesperados de agenda.'],
                'strengths_json_en' => ['Ease living alongside very different personalities and softening daily friction.', 'Low stress during unexpected schedule changes.'],
                'frictions_json_es' => ['Quienes necesitan estructura pueden sentir falta de previsibilidad si improvisas acuerdos importantes.', 'Puedes ceder demasiado tiempo antes de notar que un límite propio fue superado.'],
                'frictions_json_en' => ['Structure-oriented housemates may feel unsettled if key commitments stay improvised.', 'You may flex for too long before noticing a personal boundary was crossed.'],
                'recommendations_json_es' => ['Sostén pocos acuerdos clave de forma consistente y expresa también tus preferencias en lugar de decir siempre “como tú prefieras”.'],
                'recommendations_json_en' => ['Keep a few key commitments consistent and voice your own preferences instead of always defaulting to “whatever you prefer.”'],
            ],
        ];

        $combinations = [
            [
                'dim_a_code' => 'CO', 'min_a' => 65, 'max_a' => 100,
                'dim_b_code' => 'ES', 'min_b' => 65, 'max_b' => 100,
                'priority' => 1,
                'title_es' => 'Comunicación clara + alta necesidad de espacio personal',
                'title_en' => 'Clear Communication + High Need for Personal Space',
                'interpretation_es' => 'Sabes pedir lo que necesitas y al mismo tiempo valoras profundamente tu silencio y autonomía. Esta combinación suele funcionar muy bien porque puedes explicar tus límites con respeto en lugar de aislarte sin aviso.',
                'interpretation_en' => 'You communicate clearly while deeply valuing quiet and autonomy. This pairing works well because you can explain your boundaries warmly rather than withdrawing without context.',
                'strengths_json_es' => ['Capacidad para definir límites saludables de privacidad sin generar drama ni ambigüedad.'],
                'strengths_json_en' => ['Ability to set healthy privacy boundaries without drama or ambiguity.'],
                'frictions_json_es' => ['Si el otro asocia intimidad con pasar todo el tiempo juntos, tus pedidos claros de espacio pueden malinterpretarse al principio.'],
                'frictions_json_en' => ['If a housemate equates closeness with constant togetherness, clear requests for space may initially feel unfamiliar to them.'],
                'recommendations_json_es' => ['Combina tus límites de espacio con propuestas concretas de tiempo compartido de calidad.'],
                'recommendations_json_en' => ['Pair your quiet-time boundaries with concrete invitations for intentional shared time.'],
            ],
            [
                'dim_a_code' => 'OR', 'min_a' => 65, 'max_a' => 100,
                'dim_b_code' => 'FL', 'min_b' => 0, 'max_b' => 40,
                'priority' => 2,
                'title_es' => 'Orden elevado + preferencia por rutinas estables',
                'title_en' => 'High Tidiness + Low Flexibility for Sudden Shifts',
                'interpretation_es' => 'Tu calma en casa se apoya tanto en el orden físico como en la previsibilidad de las rutinas. Cuando ambas se alteran a la vez, la incomodidad puede escalar rápidamente.',
                'interpretation_en' => 'Your calm at home relies on both physical order and predictable routines. When both are disrupted at once, discomfort can escalate quickly.',
                'strengths_json_es' => ['Aportas una estructura muy confiable que mantiene el hogar organizado y predecible.'],
                'strengths_json_en' => ['You bring highly reliable structure that keeps the home organized and predictable.'],
                'frictions_json_es' => ['Alto riesgo de fricción con personas espontáneas o menos detallistas si no existen acuerdos claros desde el inicio.'],
                'frictions_json_en' => ['Higher risk of friction with spontaneous or less detail-focused housemates unless expectations are agreed upfront.'],
                'recommendations_json_es' => ['Define claramente tus 3 prioridades domésticas y suelta conscientemente el control sobre el resto.'],
                'recommendations_json_en' => ['Name your top 3 household priorities clearly and consciously let go of control over the rest.'],
            ],
            [
                'dim_a_code' => 'FL', 'min_a' => 65, 'max_a' => 100,
                'dim_b_code' => 'CO', 'min_b' => 0, 'max_b' => 40,
                'priority' => 3,
                'title_es' => 'Alta adaptabilidad + dificultad para expresar incomodidades',
                'title_en' => 'High Adaptability + Hesitation to Voice Discomfort',
                'interpretation_es' => 'Te resulta fácil ceder y adaptarte a los demás, pero tiendes a postergar el momento de marcar límites cuando algo realmente te molesta. Desde afuera pareces siempre conforme, aunque por dentro puedas ir acumulando cansancio.',
                'interpretation_en' => 'You adapt smoothly to others, yet tend to hold back when something genuinely bothers you. From the outside you may seem endlessly easygoing while quietly accumulating fatigue.',
                'strengths_json_es' => ['Generas una convivencia amable, sin conflictos frecuentes por detalles pequeños.'],
                'strengths_json_en' => ['You create an agreeable home atmosphere with very few petty conflicts.'],
                'frictions_json_es' => ['Riesgo de ceder sistemáticamente hasta sentir desgaste o desconexión silenciosa.'],
                'frictions_json_en' => ['Risk of over-accommodating until quiet burnout or withdrawal sets in.'],
                'recommendations_json_es' => ['Practica expresar una preferencia pequeña cada semana antes de que se vuelva una molestia grande.'],
                'recommendations_json_en' => ['Practice voicing one small preference each week before it turns into a larger frustration.'],
            ],
            [
                'dim_a_code' => 'ES', 'min_a' => 65, 'max_a' => 100,
                'dim_b_code' => 'CO', 'min_b' => 0, 'max_b' => 40,
                'priority' => 4,
                'title_es' => 'Alta necesidad de espacio + comunicación reservada',
                'title_en' => 'High Need for Space + Reserved Communication',
                'interpretation_es' => 'Cuando necesitas silencio o te incomoda el ruido, tiendes a retirarte en silencio antes que explicarlo. Quienes conviven contigo pueden pensar que estás enojado/a cuando en realidad solo necesitas recargar energía.',
                'interpretation_en' => 'When you need quiet or feel overstimulated, you tend to retreat silently rather than explain why. Housemates may assume you are upset when you simply need to recharge.',
                'strengths_json_es' => ['Respetas el espacio ajeno y evitas reacciones explosivas en momentos de saturación.'],
                'strengths_json_en' => ['You respect others’ space and avoid harsh reactions when overstimulated.'],
                'frictions_json_es' => ['Malentendidos frecuentes por silencios prolongados sin explicación previa.'],
                'frictions_json_en' => ['Frequent misunderstandings caused by unexplained quiet withdrawals.'],
                'recommendations_json_es' => ['Acuerda una frase corta de aviso (“necesito un rato de silencio para recargar”) para evitar lecturas erróneas.'],
                'recommendations_json_en' => ['Agree on a brief heads-up phrase (“I need a quiet hour to recharge”) to prevent misreadings.'],
            ],
            [
                'dim_a_code' => 'OR', 'min_a' => 65, 'max_a' => 100,
                'dim_b_code' => 'CO', 'min_b' => 65, 'max_b' => 100,
                'priority' => 5,
                'title_es' => 'Orden elevado + comunicación directa',
                'title_en' => 'High Tidiness + Direct Communication',
                'interpretation_es' => 'Tienes estándares claros sobre el orden y la facilidad para conversarlos abiertamente. Si cuidas el tono para que suene a propuesta compartida y no a exigencia, puedes construir una convivencia sumamente funcional.',
                'interpretation_en' => 'You hold clear tidiness standards and can talk about them openly. When framed as shared agreements rather than demands, this pairing builds a remarkably smooth household.',
                'strengths_json_es' => ['Capacidad para transformar expectativas de orden en acuerdos concretos y justos.'],
                'strengths_json_en' => ['Ability to turn tidiness expectations into concrete, fair agreements.'],
                'frictions_json_es' => ['Si el tono resulta demasiado exigente en momentos de cansancio, el otro puede ponerse a la defensiva.'],
                'frictions_json_en' => ['If delivery feels overly strict when tired, others may become defensive.'],
                'recommendations_json_es' => ['Acuerda los criterios en conjunto y reconoce explícitamente cuando el otro colabora.'],
                'recommendations_json_en' => ['Co-create household criteria together and explicitly acknowledge when others pitch in.'],
            ],
            [
                'dim_a_code' => 'OR', 'min_a' => 65, 'max_a' => 100,
                'dim_b_code' => 'ES', 'min_b' => 65, 'max_b' => 100,
                'priority' => 6,
                'title_es' => 'Entorno ordenado + calma sonora',
                'title_en' => 'Tidy Environment + Acoustic Calm',
                'interpretation_es' => 'Tu descanso depende en gran medida de que el hogar sea un refugio ordenado y tranquilo. Tanto el desorden visual como el exceso de ruido afectan tu nivel de energía.',
                'interpretation_en' => 'Your rest depends heavily on home feeling like an orderly, peaceful sanctuary. Both visual clutter and excess noise noticeably drain your energy.',
                'strengths_json_es' => ['Cuidas activamente que el hogar sea un espacio sereno, limpio y reparador.'],
                'strengths_json_en' => ['You actively nurture a serene, clean, restorative home environment.'],
                'frictions_json_es' => ['Convivir con perfiles muy ruidosos o desordenados requiere reglas claras de zonas y horarios desde el primer día.'],
                'frictions_json_en' => ['Living with louder or messier housemates requires clear zone and quiet-hour rules from day one.'],
                'recommendations_json_es' => ['Define acuerdos específicos para horarios nocturnos, visitas y uso de áreas comunes.'],
                'recommendations_json_en' => ['Set clear agreements for evening quiet hours, guests, and shared-space resets.'],
            ],
        ];

        $profiles = [
            [
                'slug' => 'independent-communicator', 'priority' => 1,
                'conditions_json' => ['dims' => ['CO' => ['min' => 65], 'ES' => ['min' => 65]]],
                'name_es' => 'Conviviente Independiente y Claro',
                'name_en' => 'Independent & Clear Housemate',
                'description_es' => 'Valoras profundamente tu espacio personal y la tranquilidad en casa, y cuentas con la claridad necesaria para conversarlo sin rodeos. Funcionas mejor con acuerdos explícitos y respeto mutuo por los tiempos a solas.',
                'description_en' => 'You deeply value personal space and calm at home, paired with the clarity to communicate it directly. You thrive with explicit agreements and mutual respect for solo recharge time.',
                'traits_json_es' => ['Comunicas límites de privacidad con claridad y respeto.', 'Necesitas calma y previsibilidad para recargar energía en casa.', 'Prefieres acuerdos directos antes que suposiciones implícitas.'],
                'traits_json_en' => ['You voice privacy boundaries clearly and respectfully.', 'You need quiet and predictability to recharge at home.', 'You prefer explicit agreements over unspoken assumptions.'],
                'needs_json_es' => ['Aviso previo ante visitas o cambios de rutina sonora.', 'Espacios de silencio sin que se interpreten como distancia afectiva.'],
                'needs_json_en' => ['Advance notice before guests or louder household activities.', 'Uninterrupted quiet time without it being misread as coldness.'],
                'friction_triggers_json_es' => ['Interrupciones constantes o visitas sin aviso.', 'Indirectas o expectativas que no se expresan claramente.'],
                'friction_triggers_json_en' => ['Frequent interruptions or unannounced guests.', 'Hints or unspoken expectations instead of direct dialogue.'],
            ],
            [
                'slug' => 'structured-organizer', 'priority' => 2,
                'conditions_json' => ['dims' => ['OR' => ['min' => 65], 'FL' => ['max' => 45]]],
                'name_es' => 'Conviviente Estructurado y Previsible',
                'name_en' => 'Structured & Predictable Housemate',
                'description_es' => 'El orden visual y las rutinas estables son la base de tu comodidad en casa. Aportas cuidado y constancia, y te sientes mejor cuando las responsabilidades compartidas están bien definidas.',
                'description_en' => 'Visual order and steady routines anchor your comfort at home. You bring care and reliability, thriving when shared responsibilities are clearly defined.',
                'traits_json_es' => ['Alta atención a la limpieza y al estado de los espacios comunes.', 'Preferencia clara por rutinas previsibles y acuerdos cumplidos.', 'Baja tolerancia al caos improvisado o a tareas postergadas.'],
                'traits_json_en' => ['High attention to cleanliness and shared-space upkeep.', 'Clear preference for predictable routines and kept commitments.', 'Low comfort with improvised chaos or postponed chores.'],
                'needs_json_es' => ['Reparto explícito y equitativo de tareas domésticas.', 'Aviso anticipado cuando haya cambios en la organización semanal.'],
                'needs_json_en' => ['Explicit, fair division of household chores.', 'Advance notice whenever weekly plans shift.'],
                'friction_triggers_json_es' => ['Desorden acumulado en cocina o espacios comunes.', 'Cambios bruscos de planes sin consulta previa.'],
                'friction_triggers_json_en' => ['Lingering clutter in the kitchen or shared rooms.', 'Abrupt plan changes without checking in first.'],
            ],
            [
                'slug' => 'adaptable-harmonizer', 'priority' => 3,
                'conditions_json' => ['dims' => ['FL' => ['min' => 65], 'CO' => ['max' => 45]]],
                'name_es' => 'Conviviente Adaptable y Conciliador',
                'name_en' => 'Adaptable & Conciliatory Housemate',
                'description_es' => 'Te resulta sencillo ajustarte a distintos estilos de convivencia y mantener un clima amable. Tu principal desafío es expresar a tiempo tus propias incomodidades antes de ceder en exceso.',
                'description_en' => 'You adjust easily to different living styles and keep the home atmosphere warm. Your main growth edge is voicing your own discomfort early before over-accommodating.',
                'traits_json_es' => ['Alta flexibilidad ante cambios de rutina o diferencias de hábitos.', 'Tendencia a evitar roces inmediatos cediendo primero.', 'Clima cotidiano relajado y poco conflictivo.'],
                'traits_json_en' => ['High flexibility around routine shifts or differing habits.', 'Tendency to avoid immediate friction by flexing first.', 'Relaxed, low-conflict everyday atmosphere.'],
                'needs_json_es' => ['Espacios seguros y sin prisa donde te sientas cómodo/a pidiendo ajustes.', 'Reciprocidad real para no ser siempre quien cede.'],
                'needs_json_en' => ['Calm, unhurried check-ins where voicing requests feels safe.', 'Genuine reciprocity so you are not always the one bending.'],
                'friction_triggers_json_es' => ['Sentir que tus concesiones se dan por sentadas.', 'Acumular pequeñas molestias sin haberlas conversado.'],
                'friction_triggers_json_en' => ['Feeling your flexibility is taken for granted.', 'Letting small frustrations pile up unspoken.'],
            ],
            [
                'slug' => 'balanced-pragmatic', 'priority' => 4,
                'conditions_json' => ['min_all' => 38, 'max_all' => 68, 'max_spread' => 22],
                'name_es' => 'Conviviente Equilibrado y Pragmático',
                'name_en' => 'Balanced & Pragmatic Housemate',
                'description_es' => 'Tus respuestas muestran un equilibrio notable entre orden, comunicación, espacio personal y flexibilidad. No operas desde extremos rígidos y puedes adaptarte a distintos acuerdos si hay claridad mutua.',
                'description_en' => 'Your responses reflect a steady balance across tidiness, communication, personal space, and flexibility. You avoid rigid extremes and adapt well when mutual agreements are clear.',
                'traits_json_es' => ['Buen balance entre estructura y espontaneidad.', 'Capacidad para leer el contexto y negociar soluciones prácticas.', 'Poca tendencia a conflictos extremos por hábitos domésticos.'],
                'traits_json_en' => ['Steady balance between structure and spontaneity.', 'Ability to read context and negotiate practical solutions.', 'Low tendency toward extreme conflicts over household habits.'],
                'needs_json_es' => ['Reglas básicas claras sin caer en microgestión.', 'Diálogo periódico para ajustar rutinas cuando cambia la carga laboral o personal.'],
                'needs_json_en' => ['Clear baseline agreements without micromanagement.', 'Periodic check-ins to adjust routines as life or work shifts.'],
                'friction_triggers_json_es' => ['Convivientes muy rígidos o totalmente desentendidos de los acuerdos mínimos.'],
                'friction_triggers_json_en' => ['Housemates who are either overly rigid or completely disengaged from basic agreements.'],
            ],
        ];

        $actions = [
            ['dimension_code' => 'OR', 'trigger_level' => 'high', 'priority' => 1, 'est_minutes' => 10,
             'goal_es' => 'Separar prioridades de orden de detalles secundarios', 'goal_en' => 'Separate Core Tidiness Standards from Minor Details',
             'activity_es' => 'Haz una lista de 3 aspectos de orden que sí son clave para tu calma y 3 detalles menores que puedes soltar esta semana.',
             'activity_en' => 'List 3 tidiness standards that truly matter for your peace of mind and 3 minor details you can consciously let go this week.',
             'explanation_es' => 'Priorizar evita el desgaste de intentar controlar todo a la vez y facilita acuerdos realistas.',
             'explanation_en' => 'Prioritizing prevents burnout from policing everything and makes agreements realistic.',
             'observe_es' => 'Qué tanto baja tu tensión cuando sueltas un detalle secundario.', 'observe_en' => 'How much tension drops when you let a minor detail slide.',
             'reflection_es' => '¿Cuáles de tus exigencias de orden son realmente esenciales y cuáles son solo hábito?', 'reflection_en' => 'Which tidiness rules are truly essential versus pure habit?'],

            ['dimension_code' => 'OR', 'trigger_level' => 'low', 'priority' => 1, 'est_minutes' => 10,
             'goal_es' => 'Crear un reseteo rápido de 5 minutos en zona común', 'goal_en' => 'Run a 5-Minute Shared-Zone Reset',
             'activity_es' => 'Elige una zona común (mesa o mesada de cocina) y déjala despejada antes de irte a dormir hoy.',
             'activity_en' => 'Pick one shared area (dining table or kitchen counter) and clear it for 5 minutes before bed tonight.',
             'explanation_es' => 'Un gesto breve y visible demuestra consideración hacia convivientes que valoran el orden visual.',
             'explanation_en' => 'A short, visible reset shows care for housemates who rely on visual order.',
             'observe_es' => 'Cuánto tiempo real te llevó frente a la pereza inicial.', 'observe_en' => 'How little time it actually took compared to initial resistance.',
             'reflection_es' => '¿Qué micro-hábito podrías mantener sin sentir que pierdes libertad?', 'reflection_en' => 'Which tiny habit could you keep without feeling restricted?'],

            ['dimension_code' => 'CO', 'trigger_level' => 'low', 'priority' => 1, 'est_minutes' => 5,
             'goal_es' => 'Expresar una preferencia pequeña con claridad', 'goal_en' => 'Voice One Small Preference Clearly',
             'activity_es' => 'Elige un detalle cotidiano que normalmente callas y dilo con tono amable y concreto: “Me ayudaría mucho si…”.',
             'activity_en' => 'Pick one everyday preference you usually hold back and say it kindly and concretely: “It would really help me if…”',
             'explanation_es' => 'Practicar límites en temas pequeños entrena la confianza para conversaciones más importantes.',
             'explanation_en' => 'Practicing boundaries on small topics builds confidence for bigger conversations.',
             'observe_es' => 'La reacción real de la otra persona frente a lo que temías imaginar.', 'observe_en' => 'The other person’s actual reaction compared to what you feared.',
             'reflection_es' => '¿Qué alivio sentiste al no guardar esa molestia?', 'reflection_en' => 'What relief did you notice from not holding that back?'],

            ['dimension_code' => 'CO', 'trigger_level' => 'high', 'priority' => 2, 'est_minutes' => 5,
             'goal_es' => 'Validar el momento antes de abrir una charla de acuerdos', 'goal_en' => 'Check Timing Before Opening an Agreement Talk',
             'activity_es' => 'Antes de plantear un ajuste doméstico hoy, pregunta primero si es un buen momento para conversarlo.',
             'activity_en' => 'Before raising a household tweak today, ask first whether it is a good moment to talk.',
             'explanation_es' => 'Cuidar el momento aumenta la receptividad y evita respuestas defensivas.',
             'explanation_en' => 'Respecting timing increases openness and prevents defensive reactions.',
             'observe_es' => 'Si el tono de la conversación fue más colaborativo.', 'observe_en' => 'Whether the conversation tone felt more collaborative.',
             'reflection_es' => '¿Cómo cambia una charla directa cuando ambas personas eligieron el momento?', 'reflection_en' => 'How does a direct talk shift when both people opt into the timing?'],

            ['dimension_code' => 'ES', 'trigger_level' => 'high', 'priority' => 1, 'est_minutes' => 5,
             'goal_es' => 'Comunicar tu necesidad de silencio con calidez', 'goal_en' => 'Communicate Quiet Time Warmly',
             'activity_es' => 'Avisa de forma amable cuándo necesitas un bloque de silencio hoy y propón un momento posterior para compartir.',
             'activity_en' => 'Give a warm heads-up when you need quiet time today and suggest a later moment to connect.',
             'explanation_es' => 'Explicar que el retiro es para recargar evita que se interprete como distancia emocional.',
             'explanation_en' => 'Framing quiet time as recharge prevents others from reading it as emotional distance.',
             'observe_es' => 'Cómo mejora tu disfrute del silencio cuando no hay culpa ni tensión.', 'observe_en' => 'How much more relaxing quiet time feels without unspoken tension.',
             'reflection_es' => '¿Qué señal simple podrían acordar para proteger los momentos de recarga?', 'reflection_en' => 'What simple cue could you agree on to protect recharge time?'],

            ['dimension_code' => 'ES', 'trigger_level' => 'low', 'priority' => 2, 'est_minutes' => 5,
             'goal_es' => 'Chequear el nivel de energía del otro antes de activar ruido o visitas', 'goal_en' => 'Check Others’ Energy Before Noise or Guests',
             'activity_es' => 'Hoy pregunta antes de poner música en voz alta o invitar a alguien si el momento le resulta cómodo a quien convive contigo.',
             'activity_en' => 'Today, check in before playing loud audio or inviting someone over to ensure it works for your housemate.',
             'explanation_es' => 'Un chequeo de 10 segundos previene desgastes sensoriales innecesarios.',
             'explanation_en' => 'A 10-second check-in prevents avoidable sensory fatigue.',
             'observe_es' => 'La disposición positiva que genera ser consultado de antemano.', 'observe_en' => 'The goodwill created simply by asking ahead.',
             'reflection_es' => '¿Qué acuerdos simples permiten disfrutar visitas sin invadir el descanso ajeno?', 'reflection_en' => 'What simple agreements allow hosting without disrupting rest?'],

            ['dimension_code' => 'FL', 'trigger_level' => 'low', 'priority' => 1, 'est_minutes' => 10,
             'goal_es' => 'Entrenar flexibilidad controlada en un cambio menor', 'goal_en' => 'Practice Controlled Flexibility on a Minor Shift',
             'activity_es' => 'Cuando aparezca un cambio pequeño en la rutina de hoy, respira 30 segundos y prueba adaptarte sin corregir el plan original.',
             'activity_en' => 'When a minor routine shift happens today, take 30 seconds to breathe and adapt without forcing the original plan.',
             'explanation_es' => 'Diferenciar imprevistos menores de compromisos reales reduce el estrés diario.',
             'explanation_en' => 'Separating minor surprises from real commitments lowers daily friction.',
             'observe_es' => 'Qué ocurrió realmente al soltar el plan exacto.', 'observe_en' => 'What actually happened when you loosened the exact plan.',
             'reflection_es' => '¿Qué cambios menores no valen el costo de tensar el clima del hogar?', 'reflection_en' => 'Which minor shifts are not worth household tension?'],

            ['dimension_code' => 'FL', 'trigger_level' => 'high', 'priority' => 2, 'est_minutes' => 10,
             'goal_es' => 'Sostener un acuerdo doméstico con previsibilidad', 'goal_en' => 'Keep One Household Commitment Predictable',
             'activity_es' => 'Elige una responsabilidad fija esta semana y cúmplela en el horario acordado sin improvisar cambios de último minuto.',
             'activity_en' => 'Pick one recurring household responsibility this week and complete it on the agreed schedule without last-minute improvisation.',
             'explanation_es' => 'La constancia en unos pocos acuerdos clave brinda tranquilidad a perfiles más estructurados.',
             'explanation_en' => 'Consistency on a few core commitments reassures more structure-oriented housemates.',
             'observe_es' => 'Cómo responde el entorno cuando un acuerdo se cumple de forma previsible.', 'observe_en' => 'How others respond when an agreement runs predictably.',
             'reflection_es' => '¿Qué 2 acuerdos fijos te resulta fácil sostener sin perder frescura?', 'reflection_en' => 'Which 2 fixed commitments are easy for you to honor steadily?'],

            ['dimension_code' => null, 'trigger_level' => 'any', 'priority' => 5, 'est_minutes' => 10,
             'goal_es' => 'Realizar un chequeo semanal sin reproches', 'goal_en' => 'Hold a 10-Minute Blame-Free Weekly Check-In',
             'activity_es' => 'Propón una conversación breve de 10 minutos con dos preguntas: qué funcionó bien esta semana y qué pequeño ajuste ayudaría la próxima.',
             'activity_en' => 'Propose a 10-minute chat with two prompts: what worked well this week and what one small tweak would help next week.',
             'explanation_es' => 'Hablar de convivencia en frío evita que los desacuerdos estallen en momentos de cansancio.',
             'explanation_en' => 'Reviewing household habits calmly prevents disagreements from exploding when tired.',
             'observe_es' => 'Qué tema se resolvió más rápido al hablarlo sin urgencia.', 'observe_en' => 'Which topic resolved faster when discussed calmly.',
             'reflection_es' => '¿Qué día de la semana sería ideal para mantener este chequeo?', 'reflection_en' => 'Which day of the week would work best for this brief check-in?'],

            ['dimension_code' => null, 'trigger_level' => 'any', 'priority' => 6, 'est_minutes' => 10,
             'goal_es' => 'Revisar y compartir voluntariamente tu Manual Personal', 'goal_en' => 'Review Your Personal Living Guide',
             'activity_es' => 'Lee tu sección “Cómo convivir conmigo”, ajusta mentalmente lo que mejor te represente y decide si quieres compartir un punto con quien convives.',
             'activity_en' => 'Read your “How to Live With Me” section, refine what resonates most, and decide if you want to share one takeaway with your housemate.',
             'explanation_es' => 'Hacer visibles tus necesidades reales ahorra meses de prueba y error en la convivencia.',
             'explanation_en' => 'Making your real needs visible saves months of trial and error at home.',
             'observe_es' => 'Qué punto te sorprendió reconocer sobre tu propia forma de convivir.', 'observe_en' => 'Which insight surprised you most about your own living style.',
             'reflection_es' => '¿Qué frase de tu manual te gustaría que conociera alguien con quien convives?', 'reflection_en' => 'Which single line from your guide would you most want a housemate to know?'],
        ];

        return [
            'bands'        => $bands,
            'combinations' => $combinations,
            'profiles'     => $profiles,
            'actions'      => $actions,
        ];
    }

    private static function seedLivingWithYou(PDO $pdo): void
    {
        $row = $pdo->query("SELECT id, active_version_id FROM tests WHERE slug = 'living-with-you' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        if (!$row || empty($row['active_version_id'])) {
            return;
        }
        $vid = (int)$row['active_version_id'];

        $existingBands = (int)$pdo->query("SELECT COUNT(*) FROM test_dimension_bands WHERE test_version_id = {$vid}")->fetchColumn();
        if ($existingBands > 0) {
            return;
        }

        $rules = self::livingWithYouRules();

        $stBand = $pdo->prepare(
            'INSERT INTO test_dimension_bands (test_version_id, dimension_code, min_pct, max_pct, level_code, title_es, title_en, summary_es, summary_en, daily_examples_json_es, daily_examples_json_en, strengths_json_es, strengths_json_en, frictions_json_es, frictions_json_en, recommendations_json_es, recommendations_json_en, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($rules['bands'] as $idx => $b) {
            $stBand->execute([
                $vid, $b['dimension_code'], $b['min_pct'], $b['max_pct'], $b['level_code'],
                $b['title_es'], $b['title_en'], $b['summary_es'], $b['summary_en'],
                json_encode($b['daily_examples_json_es'], JSON_UNESCAPED_UNICODE),
                json_encode($b['daily_examples_json_en'], JSON_UNESCAPED_UNICODE),
                json_encode($b['strengths_json_es'], JSON_UNESCAPED_UNICODE),
                json_encode($b['strengths_json_en'], JSON_UNESCAPED_UNICODE),
                json_encode($b['frictions_json_es'], JSON_UNESCAPED_UNICODE),
                json_encode($b['frictions_json_en'], JSON_UNESCAPED_UNICODE),
                json_encode($b['recommendations_json_es'], JSON_UNESCAPED_UNICODE),
                json_encode($b['recommendations_json_en'], JSON_UNESCAPED_UNICODE),
                $idx + 1,
            ]);
        }

        $stComb = $pdo->prepare(
            'INSERT INTO test_combination_rules (test_version_id, dim_a_code, min_a, max_a, dim_b_code, min_b, max_b, priority, title_es, title_en, interpretation_es, interpretation_en, strengths_json_es, strengths_json_en, frictions_json_es, frictions_json_en, recommendations_json_es, recommendations_json_en)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($rules['combinations'] as $c) {
            $stComb->execute([
                $vid, $c['dim_a_code'], $c['min_a'], $c['max_a'], $c['dim_b_code'], $c['min_b'], $c['max_b'], $c['priority'],
                $c['title_es'], $c['title_en'], $c['interpretation_es'], $c['interpretation_en'],
                json_encode($c['strengths_json_es'], JSON_UNESCAPED_UNICODE),
                json_encode($c['strengths_json_en'], JSON_UNESCAPED_UNICODE),
                json_encode($c['frictions_json_es'], JSON_UNESCAPED_UNICODE),
                json_encode($c['frictions_json_en'], JSON_UNESCAPED_UNICODE),
                json_encode($c['recommendations_json_es'], JSON_UNESCAPED_UNICODE),
                json_encode($c['recommendations_json_en'], JSON_UNESCAPED_UNICODE),
            ]);
        }

        $stProf = $pdo->prepare(
            'INSERT INTO test_profile_archetypes (test_version_id, slug, priority, conditions_json, name_es, name_en, description_es, description_en, traits_json_es, traits_json_en, needs_json_es, needs_json_en, friction_triggers_json_es, friction_triggers_json_en)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($rules['profiles'] as $p) {
            $stProf->execute([
                $vid, $p['slug'], $p['priority'],
                json_encode($p['conditions_json'], JSON_UNESCAPED_UNICODE),
                $p['name_es'], $p['name_en'], $p['description_es'], $p['description_en'],
                json_encode($p['traits_json_es'], JSON_UNESCAPED_UNICODE),
                json_encode($p['traits_json_en'], JSON_UNESCAPED_UNICODE),
                json_encode($p['needs_json_es'], JSON_UNESCAPED_UNICODE),
                json_encode($p['needs_json_en'], JSON_UNESCAPED_UNICODE),
                json_encode($p['friction_triggers_json_es'], JSON_UNESCAPED_UNICODE),
                json_encode($p['friction_triggers_json_en'], JSON_UNESCAPED_UNICODE),
            ]);
        }

        $stAct = $pdo->prepare(
            'INSERT INTO test_action_items (test_version_id, dimension_code, trigger_level, day_number, priority, est_minutes, goal_es, goal_en, activity_es, activity_en, explanation_es, explanation_en, observe_es, observe_en, reflection_es, reflection_en)
             VALUES (?, ?, ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($rules['actions'] as $a) {
            $stAct->execute([
                $vid, $a['dimension_code'], $a['trigger_level'], $a['priority'], $a['est_minutes'],
                $a['goal_es'], $a['goal_en'], $a['activity_es'], $a['activity_en'],
                $a['explanation_es'], $a['explanation_en'], $a['observe_es'], $a['observe_en'],
                $a['reflection_es'], $a['reflection_en'],
            ]);
        }
    }
}

