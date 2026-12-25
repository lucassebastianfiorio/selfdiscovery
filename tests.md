1. 16-personalities — 16 Personalidades (Perfil de 4 Dimensiones) / 16 Personality Types (4-Dimension Profile)
   Estado actual: Borrador (draft)
   Algoritmo: archetype_rule (compatible con bipolar_axis)
   Soporte de pareja: Sí
   Escala de respuestas (ES / EN): Likert 1–5: 1 Totalmente en desacuerdo / Strongly disagree | 2 En desacuerdo / Disagree | 3 Neutral / Neutral | 4 De acuerdo / Agree | 5 Totalmente de acuerdo / Strongly agree
   Ejes / Dimensiones:
   EI: Extroversión (E, peso +) vs. Introversión (I, peso -)
   SN: Sensación (S, peso +) vs. Intuición (N, peso -)
   TF: Pensamiento (T, peso +) vs. Sentimiento (F, peso -)
   JP: Juicio (J, peso +) vs. Percepción (P, peso -)
   Test corto (12 ítems — 3 por eje)
   EI (+): En reuniones sociales largas suelo recargar energía en lugar de agotarme. | In long social gatherings I usually recharge energy rather than drain it.
   EI (-): Prefiero conversaciones uno a uno o tiempo a solas antes que eventos grupales. | I prefer one-on-one talks or alone time over group events.
   EI (+): Suelo hablar en voz alta para ordenar mis ideas mientras pienso. | I tend to think out loud to organize my ideas.
   SN (+): Confío más en hechos comprobables y experiencia directa que en teorías abstractas. | I trust verifiable facts and direct experience more than abstract theories.
   SN (-): Me atraen más los patrones futuros, metáforas y posibilidades que los detalles inmediatos. | I am drawn more to future patterns, metaphors, and possibilities than immediate details.
   SN (+): Al seguir instrucciones prefiero pasos concretos y ejemplos prácticos. | When following instructions I prefer concrete steps and practical examples.
   TF (+): Al tomar decisiones priorizo la coherencia lógica por encima del impacto emocional. | When making decisions I prioritize logical consistency over emotional impact.
   TF (-): Me importa más cómo una decisión afecta a las personas que si es estrictamente objetiva. | I care more about how a decision affects people than whether it is strictly objective.
   TF (+): Ante un debate prefiero señalar fallas de argumento aunque suene directo. | In a debate I prefer pointing out flaws in logic even if it sounds blunt.
   JP (+): Me siento más tranquilo con planes cerrados, listas y fechas límite claras. | I feel calmer with set plans, checklists, and clear deadlines.
   JP (-): Prefiero mantener mis opciones abiertas y adaptarme sobre la marcha. | I prefer keeping my options open and adapting on the fly.
   JP (+): Termino las tareas con antelación para evitar cierres apresurados. | I finish tasks early to avoid last-minute rushes.
   Test largo (32 ítems — 8 por eje; incluye los 12 del corto + 20 adicionales)
   EI (+): Tomo la iniciativa para presentarme en entornos desconocidos. | I take the initiative to introduce myself in unfamiliar settings.
   EI (-): Después de una jornada laboral intensa necesito silencio absoluto para desconectar. | After a busy workday I need complete silence to unwind.
   EI (+): Me resulta fácil colaborar en lluvias de ideas en tiempo real. | I find it easy to collaborate in real-time brainstorming sessions.
   EI (-): Observo primero y participo solo cuando tengo algo meditado que aportar. | I observe first and speak only when I have a thought-out contribution.
   SN (+): Presto atención inmediata a cambios sutiles en el entorno físico. | I immediately notice subtle changes in my physical environment.
   SN (-): Suelo cuestionar cómo funcionan las cosas a nivel sistémico más allá de su uso actual. | I tend to question how things work systemically beyond their current use.
   SN (+): Valoro más la tradición y lo que ya demostró funcionar. | I value tradition and what has already proven to work.
   SN (-): Disfruto imaginar escenarios alternativos aunque nunca ocurran. | I enjoy imagining alternative scenarios even if they never happen.
   TF (+): Separo el desempeño de una tarea del vínculo personal con quien la hizo. | I separate task performance from my personal bond with the person who did it.
   TF (-): Suelo percibir el clima emocional de un grupo antes de que se diga algo. | I usually sense a group's emotional climate before anything is said.
   TF (+): Ante un conflicto busco primero el criterio justo y verificable. | In a conflict I look first for the fair, verifiable standard.
   TF (-): Me cuesta dar una crítica dura si sé que lastimará la autoestima del otro. | I struggle to give harsh criticism if I know it will hurt someone's self-esteem.
   JP (+): Me incomoda dejar proyectos abiertos sin un cierre definido. | It bothers me to leave projects open without a defined closure.
   JP (-): Suelo cambiar de enfoque si aparece una oportunidad mejor a mitad del camino. | I tend to shift focus if a better opportunity appears halfway through.
   JP (+): Organizo mi semana con anticipación para reducir fricciones diarias. | I organize my week in advance to reduce daily friction.
   JP (-): Trabajo mejor bajo presión creativa que bajo rutinas rígidas. | I work better under creative pressure than under rigid routines.
   EI (-): En redes o chats prefiero responder con calma antes que mantener hilos continuos. | In chats or messages I prefer replying calmly rather than keeping continuous threads.
   SN (+): Recuerdo con facilidad datos exactos, fechas o detalles de una conversación. | I easily recall exact facts, dates, or details from a conversation.
   TF (-): Priorizo armonía y empatía cuando dos reglas entran en tensión. | I prioritize harmony and empathy when two rules collide.
   JP (-): Disfruto improvisar viajes o planes sin itinerario fijo. | I enjoy improvising trips or plans without a fixed itinerary.
   Criterios de evaluación (16-personalities)
   Cálculo por eje: Convertir respuesta 1..5 a puntaje centrado [-2, +2] (valor - 3). Multiplicar por +1 (polo A) o -1 (polo B).
   Porcentaje de preferencia: 50 + (suma_eje / (n_items_eje _ 2)) _ 50 (redondeado a entero).
   Código resultante: Concatenar E/I, S/N, T/F, J/P (ej. INTJ, ENFP). Si suma_eje == 0, desempatar por el ítem ancla del test largo o marcar eje X (ambiguo) en modo diagnóstico.
   Modo pareja: Comparar similitud por eje (100 - |pct_A - pct_B|) y complementaridad en EI y JP.
   Aviso: Orientativo/tipológico; no es diagnóstico clínico ni medición psicométrica certificada.

2. big-five — Big Five (Cinco Grandes Rasgos) / Big Five Personality Traits
   Estado actual: Borrador (draft)
   Algoritmo: weighted_trait
   Soporte de pareja: Opcional (comparación de perfiles por rasgo)
   Escala de respuestas (ES / EN): Likert 1–5: 1 Totalmente en desacuerdo / Strongly disagree | 2 En desacuerdo / Disagree | 3 Neutral / Neutral | 4 De acuerdo / Agree | 5 Totalmente de acuerdo / Strongly agree
   Dimensiones / Rasgos: O (Apertura a la experiencia), C (Responsabilidad / Conciencia), E (Extraversión), A (Amabilidad), N (Neuroticismo / Estabilidad emocional)
   Test corto (15 ítems — 3 por rasgo, con ítems inversos inv)
   O (+): Disfruto explorar ideas poco convencionales, arte o conceptos abstractos. | I enjoy exploring unconventional ideas, art, or abstract concepts.
   O (-, inv): Prefiero lo familiar y me incomodan los cambios conceptuales bruscos. | I prefer the familiar and feel uneasy with abrupt conceptual shifts.
   O (+): Suelo conectar temas que a simple vista no tienen relación. | I tend to link topics that seem unrelated at first glance.
   C (+): Cumplo con mis compromisos y cronogramas sin necesitar recordatorios. | I meet commitments and schedules without needing reminders.
   C (-, inv): Dejo tareas importantes para último momento con frecuencia. | I often leave important tasks for the last minute.
   C (+): Mantengo mis archivos, espacios o procesos ordenados para operar mejor. | I keep my files, spaces, or workflows organized to operate better.
   E (+): Me siento cómodo iniciando conversaciones en grupos nuevos. | I feel comfortable starting conversations in new groups.
   E (-, inv): Prefiero un entorno tranquilo y de bajo estímulo social. | I prefer a quiet environment with low social stimulation.
   E (+): Transmito energía y entusiasmo cuando lidero una dinámica. | I project energy and enthusiasm when leading a group dynamic.
   A (+): Busco soluciones justas y considero el impacto en los demás antes de responder. | I look for fair solutions and consider the impact on others before replying.
   A (-, inv): Tiendo a ser escéptico o duro al juzgar las intenciones de otros. | I tend to be skeptical or harsh when judging others' intentions.
   A (+): Colaboro de buena gana cuando un compañero necesita respaldo. | I gladly collaborate when a teammate needs support.
   N (+): Suelo preocuparme por escenarios negativos incluso cuando todo va bien. | I tend to worry about negative scenarios even when things go well.
   N (-, inv): Mantengo la calma y el criterio estable bajo presión repentina. | I keep calm and steady judgment under sudden pressure.
   N (+): Los cambios de humor o frustraciones me afectan más de lo que quisiera. | Mood shifts or frustrations affect me more than I would like.
   Test largo (35 ítems — 7 por rasgo; incluye los 15 del corto + 20 adicionales)
   O (+): Me interesa aprender disciplinas fuera de mi rubro habitual. | I am interested in learning disciplines outside my usual field.
   O (-, inv): Valoro más repetir métodos probados que experimentar formatos nuevos. | I value repeating proven methods more than experimenting with new formats.
   O (+): Suelo cuestionar supuestos culturales o técnicos establecidos. | I tend to question established cultural or technical assumptions.
   O (+): Me emociona viajar o sumergirme en culturas distintas a la mía. | Traveling or immersing myself in cultures different from mine excites me.
   C (+): Defino criterios de calidad claros antes de dar un proyecto por terminado. | I set clear quality criteria before calling a project done.
   C (-, inv): Pierdo el hilo de mis pendientes cuando se acumulan varios frentes. | I lose track of my tasks when several fronts pile up.
   C (+): Sigo los pasos acordados incluso si nadie está supervisando. | I follow agreed steps even when nobody is supervising.
   C (+): Planifico contingencias para reducir errores operativos. | I plan contingencies to reduce operational errors.
   E (+): Tomo la palabra con naturalidad en reuniones o presentaciones. | I speak up naturally in meetings or presentations.
   E (-, inv): Me agota sostener charlas largas con desconocidos. | Long conversations with strangers drain me.
   E (+): Prefiero trabajar acompañado o en intercambio constante que en aislamiento. | I prefer working alongside others or in constant exchange rather than in isolation.
   E (+): Suelo celebrar logros de forma visible y compartida. | I tend to celebrate wins visibly and together.
   A (+): Perdono con relativa facilidad cuando hay una disculpa sincera. | I forgive relatively easily when there is a sincere apology.
   A (-, inv): Priorizo ganar una discusión antes que conservar la cordialidad. | I prioritize winning an argument over keeping cordiality.
   A (+): Escucho sin interrumpir incluso cuando no comparto el punto de vista. | I listen without interrupting even when I disagree.
   A (+): Evito aprovecharme de la desinformación o apuro de otra persona. | I avoid taking advantage of another person's lack of info or rush.
   N (+): Me cuesta desconectar mentalmente de un conflicto tras terminarlo. | I struggle to mentally detach from a conflict after it ends.
   N (-, inv): Rara vez me siento desbordado por imprevistos cotidianos. | I rarely feel overwhelmed by everyday surprises.
   N (+): Ante críticas ambiguas tiendo a interpretar lo peor. | Faced with vague criticism I tend to assume the worst.
   N (+): Siento tensión física (insomnio, nudo, cansancio) en semanas exigentes. | I feel physical tension (insomnia, tightness, fatigue) in demanding weeks.
   Criterios de evaluación (big-five)
   Inversión de ítems: Para ítems marcados inv, transformar score_inv = 6 - valor (1↔5, 2↔4, 3↔3).
   Puntaje por rasgo: Promedio o suma normalizada 0–100 por dimensión (O, C, E, A, N).
   Bandas orientativas: 0–33 Bajo / Low | 34–66 Intermedio / Moderate | 67–100 Alto / High.
   Lectura combinada: Cruzar C y N para resiliencia operativa; E y A para dinámica relacional; O para tolerancia al cambio.
   Aviso: Modelo descriptivo de referencia; no sustituye evaluación psicológica profesional.

3. emotional-intelligence — Inteligencia Emocional / Emotional Intelligence Assessment
   Estado actual: Borrador (draft)
   Algoritmo: weighted_trait
   Soporte de pareja: Opcional (comparación de empatía y autorregulación)
   Escala de respuestas (ES / EN): Likert 1–5: 1 Nunca / Never | 2 Rara vez / Rarely | 3 A veces / Sometimes | 4 A menudo / Often | 5 Casi siempre / Almost always
   Dimensiones / Subescalas: SA (Autoconciencia emocional / Self-Awareness), SR (Autorregulación / Self-Regulation), EM (Empatía / Empathy), SS (Habilidades sociales / Social Skills)
   Test corto (12 ítems — 3 por dimensión, con ítems inversos inv)
   SA (+): Puedo identificar con precisión qué emoción estoy sintiendo en el momento en que ocurre. | I can accurately name the emotion I am feeling as it happens.
   SA (-, inv): Me doy cuenta de que estaba enojado o estresado solo cuando ya exploté o me agoté. | I realize I was angry or stressed only after I already snapped or burned out.
   SA (+): Reconozco qué disparadores concretos alteran mi ánimo o mi paciencia. | I recognize which specific triggers shift my mood or patience.
   SR (+): Logro pausar antes de responder cuando recibo una crítica o provocación. | I can pause before replying when I get criticism or pushback.
   SR (-, inv): Me cuesta retomar el foco cuando algo me frustra durante el día. | I struggle to regain focus when frustration hits during the day.
   SR (+): Tengo recursos sanos para bajar la tensión sin descargarla en terceros. | I have healthy ways to lower tension without taking it out on others.
   EM (+): Capto cambios sutiles en el tono de voz o lenguaje corporal de otras personas. | I pick up subtle shifts in tone of voice or body language in others.
   EM (-, inv): Me cuesta entender por qué alguien reacciona mal ante algo que a mí me parece menor. | I struggle to see why someone reacts strongly to something that seems minor to me.
   EM (+): Puedo validar la perspectiva de otra persona aunque no comparta su postura. | I can validate another person's perspective even when I disagree.
   SS (+): Expreso límites y desacuerdos con firmeza sin recurrir al ataque ni al silencio pasivo. | I state boundaries and disagreements firmly without attacking or shutting down.
   SS (-, inv): Evito conversaciones necesarias por temor a incomodar o generar tensión. | I avoid necessary conversations out of fear of awkwardness or tension.
   SS (+): Ayudo a destrabar malentendidos entre personas o equipos con claridad. | I help clear up misunderstandings between people or teams with clarity.
   Test largo (28 ítems — 7 por dimensión; incluye los 12 del corto + 16 adicionales)
   SA (+): Distingo entre cansancio físico, hambre, ansiedad y tristeza antes de actuar. | I tell physical fatigue, hunger, anxiety, and sadness apart before acting.
   SA (+): Sé en qué contextos tiendo a ser más defensivo o inseguro. | I know which contexts make me more defensive or insecure.
   SA (-, inv): Suelo minimizar mis propias emociones porque "no vale la pena detenerse". | I tend to brush off my own emotions because they aren't worth pausing for.
   SA (+): Relaciono mis decisiones recientes con el estado emocional en que las tomé. | I connect my recent decisions to the emotional state I was in.
   SR (+): Mantengo un criterio razonable incluso cuando un plan se cae de imprevisto. | I keep sound judgment even when a plan collapses unexpectedly.
   SR (-, inv): Reacciono con impulsividad en chats o correos cuando estoy irritable. | I react impulsively in chats or emails when I am irritable.
   SR (+): Acepto frustraciones de corto plazo sin abandonar objetivos de fondo. | I accept short-term frustrations without dropping core goals.
   SR (+): Puedo pedir un respiro explícito antes de seguir discutiendo un tema sensible. | I can ask for an explicit break before continuing a sensitive discussion.
   EM (+): Escucho para comprender antes de preparar mi réplica o consejo. | I listen to understand before drafting my reply or advice.
   EM (+): Noto cuando alguien sonríe o dice "todo bien" pero está atravesando un mal momento. | I notice when someone smiles or says "I'm fine" while going through a hard time.
   EM (-, inv): Me impacienta cuando otros necesitan más tiempo para procesar una pérdida. | I get impatient when others need more time to process a loss.
   EM (+): Ajusto mi forma de comunicarme según la sensibilidad del interlocutor. | I adjust how I communicate to fit the other person's sensitivity.
   SS (+): Pido retroalimentación concreta y la recibo sin tomarla como ataque personal. | I ask for specific feedback and take it without treating it as a personal attack.
   SS (+): Puedo reparar un vínculo tras un error reconociendo mi parte sin excusas vacías. | I can repair a bond after a mistake by owning my part without empty excuses.
   SS (-, inv): Cuando hay conflicto en un grupo tiendo a polarizar o tomar bandos rápido. | In group conflict I tend to polarize or pick sides quickly.
   SS (+): Negocio acuerdos donde ambas partes conservan dignidad y margen de maniobra. | I negotiate agreements where both sides keep dignity and room to maneuver.
   Criterios de evaluación (emotional-intelligence)
   Inversión de ítems: En ítems inv, calcular score_inv = 6 - valor (1↔5, 2↔4, 3↔3).
   Puntaje por subescala: Normalizar cada dimensión (SA, SR, EM, SS) a 0–100 ((suma - min) / (max - min) \* 100).
   Índice global EQ: Promedio simple de las 4 subescalas (o ponderado si se prioriza un dominio en el perfil del producto).
   Bandas orientativas: 0–39 En desarrollo / Developing | 40–69 Funcional / Functional | 70–100 Alta / High.
   Lectura práctica: Si SA es alta pero SR es baja, priorizar micro-pausas y regulación somática; si EM es alta pero SS es baja, trabajar asertividad y límites.
   Aviso: Autoevaluación orientativa; no reemplaza evaluación clínica ni psicometría laboral certificada.

4. introversion-extraversion — Introversión o Extroversión / Introversion vs. Extraversion
   Estado actual: Borrador (draft)
   Algoritmo: dimension_percentage
   Soporte de pareja: Opcional (comparación de ritmo social y recarga energética)
   Escala de respuestas (ES / EN): Likert 1–5: 1 Totalmente en desacuerdo / Strongly disagree | 2 En desacuerdo / Disagree | 3 Neutral / Neutral | 4 De acuerdo / Agree | 5 Totalmente de acuerdo / Strongly agree
   Dimensiones / Ejes: EX (Extroversión / Extraversion), IN (Introversión / Introversion) — medidos en un eje bipolar normalizado 0–100 (0 = Introversión marcada, 50 = Ambiversión, 100 = Extroversión marcada)
   Test corto (10 ítems — 5 pro-extraversión, 5 pro-introversión con inv)
   EX (+): Recupero energía cuando comparto tiempo con otras personas tras una semana pesada. | I regain energy by spending time with others after a heavy week.
   EX (+): Suelo romper el hielo con facilidad en reuniones donde no conozco a casi nadie. | I usually break the ice easily at gatherings where I barely know anyone.
   IN (-, inv): Necesito un margen de soledad antes de una llamada o reunión importante para centrarme. | I need some alone time before an important call or meeting to center myself.
   EX (+): Prefiero resolver dudas hablando en voz alta o en chat rápido que pensándolo sola/o. | I prefer solving questions by talking out loud or in quick chat rather than alone.
   IN (-, inv): Después de dos o tres horas de socialización intensa siento agotamiento mental. | After two or three hours of intense socializing I feel mentally drained.
   EX (+): Disfruto ser el puente que conecta a personas de distintos círculos. | I enjoy being the bridge that connects people from different circles.
   IN (-, inv): Me siento más cómodo en charlas profundas de a dos que en mesas grandes. | I feel more comfortable in deep one-on-one talks than at big tables.
   EX (+): Me motiva trabajar en espacios compartidos con movimiento y conversación. | Shared spaces with movement and conversation motivate me.
   IN (-, inv): Cuando algo me preocupa tiendo a procesarlo por dentro antes de comentarlo. | When something worries me I tend to process it inside before mentioning it.
   EX (+): Rara vez dudo en aceptar invitaciones espontáneas de último minuto. | I rarely hesitate to accept last-minute spontaneous invites.
   Test largo (24 ítems — incluye los 10 del corto + 14 adicionales)
   EX (+): Tomo la iniciativa para saludar o iniciar temas en grupos nuevos. | I take the initiative to greet or start topics in new groups.
   IN (-, inv): Reviso mis mensajes con calma y prefiero no responder al instante si estoy cansado. | I review messages calmly and prefer not to reply right away when tired.
   EX (+): Las celebraciones o eventos amplios me resultan estimulantes más que invasivos. | Large parties or events feel stimulating rather than intrusive to me.
   IN (-, inv): Si un viaje incluye demasiadas actividades grupales, busco huecos para aislarme. | If a trip has too many group activities, I look for pockets to isolate myself.
   EX (+): Suelo aclarar mis ideas mientras las explico en voz alta. | I tend to clarify my ideas while explaining them out loud.
   IN (-, inv): Prefiero leer documentación o apuntes en silencio antes de debatir. | I prefer reading docs or notes quietly before debating.
   EX (+): Me resulta natural pedir contactos o referencias en frío. | Asking for contacts or referrals cold feels natural to me.
   IN (-, inv): El ruido constante de fondo reduce mi capacidad de concentración. | Constant background noise lowers my ability to concentrate.
   EX (+): Me aburre pasar un fin de semana entero sin planes sociales. | Spending a whole weekend with zero social plans bores me.
   IN (-, inv): Escucho más de lo que hablo en la mayoría de las conversaciones. | I listen more than I talk in most conversations.
   EX (+): Suelo animar el clima cuando una reunión se vuelve fría o silenciosa. | I usually lift the room's energy when a meeting gets cold or quiet.
   IN (-, inv): Necesito avisar o bajar el ritmo tras días de atención al público o videollamadas. | I need to step back or slow down after days of client calls or video meetings.
   EX (+): Disfruto las dinámicas de equipo en vivo más que el trabajo asincrónico solitario. | I enjoy live team dynamics more than solitary async work.
   IN (-, inv): Valoro mucho los rituales cotidianos tranquilos (lectura, café, caminata sola). | I deeply value quiet daily rituals (reading, coffee, solo walks).
   Criterios de evaluación (introversion-extraversion)
   Inversión de ítems: Para ítems marcados inv, calcular score_inv = 6 - valor (1↔5, 2↔4, 3↔3).
   Porcentaje de dimensión: Calcular pct_extraversion = ((suma - min) / (max - min)) \* 100 y pct_introversion = 100 - pct_extraversion.
   Clasificación orientativa:
   0–35% Extroversión: Perfil introvertido marcado / Strong introvert
   36–64% Extroversión: Perfil ambivertido / Ambivert (equilibrio situacional)
   65–100% Extroversión: Perfil extrovertido marcado / Strong extravert
   Lectura en pareja: Observar la distancia en puntos porcentuales (|pct_A - pct_B|); diferencias > 30 puntos suelen requerir acuerdos explícitos sobre tiempos a solas y vida social.
   Aviso: Escala descriptiva de preferencia; no es diagnóstico clínico.

5. self-esteem — Autoestima y Valoración Personal / Self-Esteem & Self-Worth
   Estado actual: Borrador (draft)
   Algoritmo: weighted_trait
   Soporte de pareja: Opcional (lectura de seguridad relacional y reciprocidad)
   Escala de respuestas (ES / EN): Likert 1–5: 1 Totalmente en desacuerdo / Strongly disagree | 2 En desacuerdo / Disagree | 3 Neutral / Neutral | 4 De acuerdo / Agree | 5 Totalmente de acuerdo / Strongly agree
   Dimensiones / Subescalas: SW (Valoración propia base / Core Self-Worth), SC (Autoeficacia percibida / Perceived Competence), BD (Sostén de límites / Boundary Resilience), CR (Sensibilidad a la comparación / Comparison Reactivity)
   Test corto (10 ítems — incluye ítems inversos inv)
   SW (+): Siento que tengo valor como persona incluso cuando cometo un error o fallo. | I feel I have value as a person even when I make a mistake or fail.
   SW (-, inv): A veces pienso que no soy realmente buena o bueno en nada importante. | Sometimes I think I am not really good at anything meaningful.
   SC (+): Confío en mi capacidad para resolver problemas nuevos con esfuerzo y criterio. | I trust my ability to solve new problems with effort and judgment.
   BD (+): Puedo decir "no" sin sentirme culpable por decepcionar a alguien. | I can say "no" without feeling guilty for letting someone down.
   CR (-, inv): Mi ánimo cae rápido cuando veo los logros de otras personas en redes o trabajo. | My mood drops fast when I see others' achievements at work or on social media.
   SW (+): Trato mis propios tropiezos con un tono similar al que usaría con un amigo. | I treat my own stumbles with a tone similar to what I would use with a friend.
   SC (-, inv): Suelo dudar de mis decisiones apenas alguien muestra escepticismo. | I tend to doubt my decisions as soon as someone shows skepticism.
   BD (+): Acepto elogios sinceros sin minimizarlos ni desviarlos de inmediato. | I accept sincere compliments without minimizing or deflecting them right away.
   CR (-, inv): Necesito aprobación externa constante para sentir que hice un buen trabajo. | I need constant external approval to feel I did a good job.
   SW (+): Me siento cómodo ocupando espacio y opinando en grupos. | I feel comfortable taking up space and sharing my view in groups.
   Test largo (24 ítems — incluye los 10 del corto + 14 adicionales)
   SW (+): Reconozco mis cualidades sin depender de compararme con nadie. | I recognize my qualities without relying on comparing myself to anyone.
   SW (-, inv): En días malos siento que soy una carga para quienes me rodean. | On bad days I feel like a burden to the people around me.
   SC (+): Aprendo de una crítica constructiva sin sentir que destruye mi identidad. | I learn from constructive criticism without feeling it ruins my identity.
   SC (+): Sostengo mis metas aun cuando el avance inicial es lento. | I stick to my goals even when early progress is slow.
   SC (-, inv): Con frecuencia siento que "en cualquier momento van a notar que no sé tanto". | I often feel that sooner or later people will notice I don't know enough.
   BD (+): Sostengo acuerdos saludables aunque impliquen incomodidad temporal. | I keep healthy agreements even when they bring temporary discomfort.
   BD (-, inv): Suelo ceder en mis necesidades para evitar que se enojen conmigo. | I usually give up my needs to keep others from getting upset with me.
   BD (+): Puedo pedir ayuda concreta sin sentir que eso me vuelve inferior. | I can ask for concrete help without feeling it makes me lesser.
   CR (+): Valoro mi propio ritmo vital por encima de los hitos esperados a mi edad. | I value my own life pace above expected milestones for my age.
   CR (-, inv): Mido mi valía personal según cuánto me eligen o me responden. | I measure my personal worth by how often I am chosen or answered.
   SW (+): Tolero no gustarle a todo el mundo sin perder mi eje. | I tolerate not being liked by everyone without losing my footing.
   SC (-, inv): Cuando algo sale mal asumo casi siempre que es por falta de capacidad mía. | When something goes wrong I almost always assume it's my lack of ability.
   BD (+): Defiendo mi tiempo de descanso como parte legítima de mi rutina. | I defend my rest time as a legitimate part of my routine.
   CR (-, inv): Me cuesta celebrar un logro propio si alguien cercano está atravesando algo duro. | I struggle to celebrate my own win if someone close is going through a hard time.
   Criterios de evaluación (self-esteem)
   Inversión de ítems: En ítems inv, calcular score_inv = 6 - valor (1↔5, 2↔4, 3↔3).
   Puntaje global: Normalizar la suma total a 0–100 ((suma - min) / (max - min) \* 100) y reportar en paralelo las subescalas SW, SC, BD y CR (invirtiendo CR al mostrar "estabilidad frente a la comparación").
   Bandas orientativas: 0–34 Frágil / Low | 35–69 Situacional / Moderate | 70–100 Sólida / High.
   Lectura diferencial: Un SC alto con SW bajo sugiere autoestima contingente al rendimiento; un SW alto con BD bajo sugiere entrenar límites asertivos.
   Aviso: Cuestionario orientativo de autoconocimiento; no es evaluación clínica ni diagnóstico de salud mental.

6. personal-strengths — Fortalezas Personales / Personal Strengths Finder
   Estado actual: Borrador (draft)
   Algoritmo: dimension_percentage
   Soporte de pareja: Opcional (complementariedad de fortalezas)
   Escala de respuestas (ES / EN): Likert 1–5: 1 Nunca me define / Never describes me | 2 Rara vez / Rarely | 3 A veces / Sometimes | 4 A menudo / Often | 5 Siempre me define / Always describes me
   Dimensiones / Dominios: EX (Ejecución / Execution), AN (Análisis y Estrategia / Analytical & Strategic), RE (Vínculo y Empatía / Relational & Empathy), CR (Creatividad y Adaptación / Creative & Adaptive)
   Test corto (12 ítems — 3 por dominio)
   EX (+): Cuando un proyecto se estanca, soy quien ordena el siguiente paso concreto y lo cierra. | When a project stalls, I am the one who sets the next concrete step and closes it.
   EX (+): Sostengo la constancia diaria incluso cuando el entusiasmo inicial ya pasó. | I keep daily consistency even after initial enthusiasm fades.
   EX (+): Prefiero entregar algo funcional a tiempo antes que perseguir un borrador eterno. | I prefer shipping something working on time over chasing an endless draft.
   AN (+): Detecto patrones, causas raíz o inconsistencias que otros pasan por alto. | I spot patterns, root causes, or inconsistencies that others overlook.
   AN (+): Armo escenarios y riesgos antes de comprometer recursos importantes. | I map scenarios and risks before committing major resources.
   AN (+): Me resulta natural simplificar problemas complejos en criterios claros. | Simplifying complex problems into clear criteria feels natural to me.
   RE (+): Genero confianza rápida y hago que las personas se sientan escuchadas. | I build trust quickly and make people feel heard.
   RE (+): Integro posturas distintas dentro de un grupo para evitar rupturas innecesarias. | I bring different views together in a group to avoid needless rifts.
   RE (+): Suelo notar cuándo alguien necesita respaldo antes de que lo pida. | I usually notice when someone needs backup before they ask.
   CR (+): Propongo alternativas originales cuando las soluciones estándar no alcanzan. | I propose original alternatives when standard solutions fall short.
   CR (+): Me adapto rápido si cambian las herramientas, el contexto o las reglas. | I adapt fast when tools, context, or rules change.
   CR (+): Disfruto experimentar y combinar ideas de distintos ámbitos. | I enjoy experimenting and blending ideas across domains.
   Test largo (28 ítems — 7 por dominio; incluye los 12 del corto + 16 adicionales)
   EX (+): Cumplo acuerdos operativos con previsibilidad y bajo margen de improvisación descuidada. | I meet operational agreements with predictability and low careless improvisation.
   EX (+): Convierto ideas sueltas en listas accionables con responsables y fechas. | I turn loose ideas into actionable lists with owners and dates.
   EX (+): Mantengo el ritmo de trabajo en contextos exigentes sin perder el hilo. | I hold work momentum in demanding contexts without losing track.
   EX (+): Asumo la responsabilidad por el resultado final sin culpar al entorno. | I own the final outcome without blaming the environment.
   AN (+): Contrasto datos y supuestos antes de validar una decisión relevante. | I cross-check data and assumptions before validating a key decision.
   AN (+): Estructuro comparativas objetivas para elegir entre opciones técnicas o vitales. | I build objective comparisons to choose among technical or life options.
   AN (+): Anticipo cuellos de botella antes de que afecten al resto del proceso. | I foresee bottlenecks before they hit the rest of the workflow.
   AN (+): Me gusta entender el "porqué" profundo de un sistema y no solo su superficie. | I like understanding a system's deep "why," not just its surface.
   RE (+): Sostengo vínculos a largo plazo mediante presencia real y seguimiento. | I sustain long-term relationships through real presence and follow-through.
   RE (+): Traduzco tensiones emocionales en conversaciones honestas y constructivas. | I translate emotional tension into honest, constructive talks.
   RE (+): Celebro y visibilizo los aportes de los demás con genuina generosidad. | I celebrate and highlight others' contributions with genuine generosity.
   RE (+): Leo bien el clima interpersonal para saber cuándo intervenir y cuándo ceder. | I read interpersonal dynamics well to know when to step in or step back.
   CR (+): Encuentro atajos ingeniosos frente a limitaciones de presupuesto o tiempo. | I find clever workarounds under tight budget or time limits.
   CR (+): Reinterpreto problemas viejos desde ángulos frescos y no obvios. | I reframe old problems from fresh, non-obvious angles.
   CR (+): Tolero la ambigüedad inicial de un proyecto sin paralizarme. | I tolerate early project ambiguity without freezing.
   CR (+): Conecto estéticas, narrativas o formatos distintos para generar algo memorable. | I connect aesthetics, narratives, or formats to create something memorable.
   Criterios de evaluación (personal-strengths)
   Cálculo por dominio: Sumar puntajes 1–5 de cada dominio (EX, AN, RE, CR) y normalizar a porcentaje 0–100 ((suma - min) / (max - min) \* 100).
   Top de fortalezas: Ordenar los 4 dominios de mayor a menor; destacar el Top 1 como fortaleza dominante y el Top 2 como apoyo secundario.
   Umbral de equilibrio: Si la diferencia entre el 1.º y el 4.º es <= 15 puntos porcentuales, reportar Perfil versátil / Generalista; si supera 30 puntos, reportar Especialización marcada.
   Aviso: Orientación de fortalezas autopercibidas; no mide desempeño real ni aptitud clínica.

7. highly-sensitive-person — Persona Altamente Sensible (PAS) / Highly Sensitive Person (HSP)
   Estado actual: Borrador (draft)
   Algoritmo: weighted_trait
   Soporte de pareja: Opcional (lectura de sobrecarga sensorial y ritmo de recuperación)
   Escala de respuestas (ES / EN): Likert 1–5: 1 Nada / Not at all | 2 Poco / Slightly | 3 Moderado / Moderately | 4 Bastante / Strongly | 5 Extremo / Extremely
   Dimensiones / Subescalas (marco DOES): DP (Profundidad de procesamiento / Depth of Processing), OE (Sobreestimulación / Overstimulation), ER (Reactividad emocional y empatía / Emotional Reactivity & Empathy), SS (Sensibilidad sensorial sutil / Sensing the Subtle)
   Test corto (12 ítems — 3 por subescala)
   DP (+): Reflexiono durante mucho tiempo sobre conversaciones, decisiones o vivencias antes de cerrarlas. | I reflect deeply on conversations, decisions, or experiences long after they happen.
   OE (+): Me saturo rápido cuando coinciden ruido, luces fuertes, prisa y varias demandas a la vez. | I get overwhelmed quickly when noise, harsh lights, rush, and multiple demands stack up.
   ER (+): Me conmueve con facilidad una película, una historia o el malestar de alguien cercano. | A movie, story, or someone else's distress moves me easily.
   SS (+): Percibo cambios sutiles en el ambiente, en el tono de voz o en el estado de ánimo de una sala. | I notice subtle shifts in a room's atmosphere, tone of voice, or mood.
   DP (+): Tiendo a notar matices y consecuencias a largo plazo que otros pasan por alto. | I tend to catch nuances and long-term consequences others miss.
   OE (+): Necesito retirarme a un espacio tranquilo o a oscuras cuando el día me exige demasiado. | I need to retreat to a quiet or dim space when the day demands too much.
   ER (+): La crítica dura o el conflicto abierto me afectan físicamente durante horas. | Harsh criticism or open conflict affects me physically for hours.
   SS (+): Me molestan con facilidad etiquetas de ropa, olores intensos, texturas o temperaturas extremas. | Clothing tags, strong odors, textures, or extreme temperatures bother me easily.
   DP (+): Prefiero procesar experiencias internas antes de opinar o actuar. | I prefer processing inner experiences before speaking or acting.
   OE (+): Cuando tengo demasiados pendientes seguidos se me bloquea la claridad mental. | Too many back-to-back tasks block my mental clarity.
   ER (+): Absorbo con rapidez el estrés de las personas con las que convivo o trabajo. | I quickly absorb the stress of people I live or work with.
   SS (+): Captar pequeños detalles estéticos o sonoros forma parte habitual de mi atención. | Catching small visual or sound details is a normal part of my attention.
   Test largo (28 ítems — 7 por subescala; incluye los 12 del corto + 16 adicionales)
   DP (+): Suelo buscar sentido simbólico o estructural detrás de situaciones cotidianas. | I often look for symbolic or structural meaning behind everyday situations.
   DP (+): Me cuesta tomar decisiones rápidas si siento que me falta contexto. | I struggle to make fast decisions if I feel context is missing.
   DP (+): Recuerdo detalles emocionales y ambientales de etapas pasadas con nitidez. | I recall emotional and sensory details from past stages vividly.
   OE (+): Las jornadas con múltiples reuniones o compras seguidas me dejan exhausto. | Days packed with back-to-back meetings or errands leave me exhausted.
   OE (+): Me cuesta conciliar el sueño después de un día emocionalmente cargado. | I have trouble falling asleep after an emotionally heavy day.
   OE (+): Siento urgencia por bajar estímulos (silencio, pantalla apagada, soledad) para recuperarme. | I feel an urge to cut stimuli (silence, off screens, solitude) to recover.
   ER (+): Me duele profundamente ver injusticia o maltrato hacia personas o animales. | Seeing injustice or mistreatment toward people or animals hurts me deeply.
   ER (+): Ante un elogio genuino o un gesto amable puedo emocionarme más de lo esperado. | Genuine praise or kindness can move me more than I expect.
   ER (+): Me cuesta "desconectar" cuando sé que alguien de mi entorno está sufriendo. | I struggle to detach when I know someone around me is suffering.
   SS (+): Noto enseguida cuando un objeto cambió de lugar o un detalle está desalineado. | I immediately notice when an object moved or a detail is misaligned.
   SS (+): Soy sensible a la cafeína, el alcohol, los fármacos o la falta de descanso. | I am sensitive to caffeine, alcohol, medication, or lack of rest.
   SS (+): Las transiciones bruscas de temperatura o iluminación me generan incomodidad inmediata. | Abrupt shifts in temperature or lighting cause immediate discomfort.
   DP (+): Analizo cómo mis actos impactarán en el equilibrio del grupo a mediano plazo. | I analyze how my actions will affect group balance over time.
   OE (+): El caos simultáneo en casa y en el trabajo reduce drásticamente mi paciencia. | Simultaneous chaos at home and work sharply cuts my patience.
   ER (+): Suelo anticipar el dolor ajeno al dar una mala noticia o poner un límite. | I usually anticipate others' pain when sharing bad news or setting a boundary.
   SS (+): Distingo matices finos de sabor, aroma, música o textura con facilidad. | I easily tell fine nuances of taste, aroma, music, or texture apart.
   Criterios de evaluación (highly-sensitive-person)
   Puntaje global: Normalizar la suma de respuestas 1–5 a 0–100 ((suma - min) / (max - min) \* 100), con pesos opcionales por subescala (DP, OE, ER, SS).
   Bandas orientativas: 0–39 Sensibilidad baja/moderada | 40–64 Sensibilidad intermedia | 65–100 Rasgo PAS marcado (orientativo).
   Lectura por subescala: Distinguir si predomina la sobrecarga sensorial (OE/SS) o la reactividad vincular (ER/DP) para definir estrategias de descarga y límites.
   Aviso: Cuestionario orientativo de rasgo; no constituye diagnóstico clínico ni trastorno médico.

8. attachment-style — Estilos de Apego / Attachment Styles
   Estado actual: Borrador (draft)
   Algoritmo: archetype_rule
   Soporte de pareja: Sí (comparación de ansiedades y evitaciones en el vínculo)
   Escala de respuestas (ES / EN): Likert 1–5: 1 Totalmente en desacuerdo / Strongly disagree | 2 En desacuerdo / Disagree | 3 Neutral / Neutral | 4 De acuerdo / Agree | 5 Totalmente de acuerdo / Strongly agree
   Dimensiones / Subescalas: AX (Ansiedad vincular / Attachment Anxiety), AV (Evitación vincular / Attachment Avoidance) — mapeadas a 4 arquetipos: SECURE (Seguro), ANXIOUS (Ansioso-preocupado), AVOIDANT (Evitativo-despectivo), DISORGANIZED (Desorganizado / Temeroso-evitativo)
   Test corto (12 ítems — 6 AX, 6 AV, con ítems inversos inv)
   AX (+): Me preocupa con frecuencia que mi pareja deje de quererme o se aleje sin avisar. | I often worry that my partner will stop loving me or pull away without warning.
   AX (+): Necesito señales claras de cercanía o respuesta rápida cuando hay tensión en la relación. | I need clear signs of closeness or quick replies when there is tension in the relationship.
   AX (-, inv): Confío en el vínculo aun cuando pasamos días ocupados y con menos contacto. | I trust the bond even when we have busy days and less contact.
   AX (+): Si noto un cambio frío en el tono del otro, suelo repasarlo en mi cabeza una y otra vez. | If I notice a cold shift in someone's tone, I tend to replay it over and over.
   AX (+): Me cuesta sentirme tranquilo/a si siento que no ocupo un lugar prioritario. | I struggle to feel calm if I feel I am not a priority.
   AX (-, inv): Acepto la distancia temporal sin interpretarla como rechazo personal. | I accept temporary distance without reading it as personal rejection.
   AV (+): Me resulta difícil depender emocionalmente de otra persona o pedirle contención real. | I find it hard to depend emotionally on another person or ask for real support.
   AV (+): Cuando un vínculo se vuelve muy demandante siento impulso de cerrar filas o alejarme. | When a bond gets very demanding I feel an urge to shut down or pull away.
   AV (-, inv): Me siento cómodo/a compartiendo miedos, dudas y vulnerabilidades con mi pareja. | I feel comfortable sharing fears, doubts, and vulnerabilities with my partner.
   AV (+): Prefiero resolver mis crisis a solas antes que procesarlas en compañía. | I prefer handling crises alone rather than processing them together.
   AV (+): La intimidad profunda a veces me hace sentir invadido/a o con pérdida de libertad. | Deep intimacy sometimes makes me feel crowded or like I am losing freedom.
   AV (-, inv): Disfruto tanto de mi autonomía como de la interdependencia sana en pareja. | I enjoy both my autonomy and healthy interdependence in a relationship.
   Test largo (28 ítems — 14 AX, 14 AV; incluye los 12 del corto + 16 adicionales)
   AX (+): Reviso chats, silencios o pequeños gestos buscando señales de desapego. | I check chats, silences, or small cues looking for signs of detachment.
   AX (+): Suelo necesitar reaseguro repetido para creer que todo está bien entre nosotros. | I often need repeated reassurance to believe things are okay between us.
   AX (-, inv): Tolero desacuerdos puntuales sin temer que el vínculo esté en riesgo. | I tolerate occasional disagreements without fearing the relationship is at risk.
   AX (+): En discusiones me cuesta esperar a que baje la intensidad antes de buscar cierre. | In arguments I struggle to wait for intensity to drop before seeking closure.
   AX (+): A veces me acomodo o cedo en exceso para no provocar abandono. | Sometimes I over-accommodate or give in so I won't be abandoned.
   AX (-, inv): Siento que mi valor afectivo no depende de la disponibilidad inmediata del otro. | I feel my emotional worth doesn't depend on the other person's immediate availability.
   AX (+): Los finales o pausas ambiguas me desorganizan más que un límite claro. | Ambiguous endings or pauses unsettle me more than a clear boundary.
   AV (+): Minimizo mis necesidades afectivas diciendo que "no pasa nada" o "puedo sola/o". | I downplay my emotional needs by saying it's fine or I can handle it alone.
   AV (+): Me incomoda cuando me piden hablar de sentimientos de forma sostenida. | It makes me uneasy when asked to talk about feelings at length.
   AV (-, inv): Puedo pedir cercanía concreta cuando estoy cansado/a o triste. | I can ask for concrete closeness when I am tired or sad.
   AV (+): Mantengo una distancia interna de seguridad incluso dentro de relaciones estables. | I keep an internal safety buffer even inside steady relationships.
   AV (+): Cuando alguien se acerca demasiado rápido, suelo enfriar el interés. | When someone gets close too fast, I tend to cool down my interest.
   AV (-, inv): Confío en que la intimidad bien construida no anula mi identidad. | I trust that well-built intimacy does not erase my identity.
   AV (+): Ante conflictos graves prefiero desconectar o cambiar de tema antes que confrontar. | In serious conflicts I prefer checking out or changing the subject rather than confronting.
   AV (+): Me cuesta imaginar que alguien sostenga mi vulnerabilidad sin decepcionarme. | I struggle to picture someone holding my vulnerability without letting me down.
   AX (+): Deseo fusión y presencia constante, pero a veces me reprocho exigir demasiado. | I crave merger and constant presence, yet sometimes blame myself for asking too much.
   Criterios de evaluación (attachment-style)
   Inversión de ítems: En ítems inv, calcular score_inv = 6 - valor (1↔5, 2↔4, 3↔3).
   Puntajes por eje: Normalizar AX y AV a 0–100 ((suma - min) / (max - min) \* 100).
   Regla de arquetipo (umbral = 50):
   AX < 50 y AV < 50: Seguro (SECURE)
   AX >= 50 y AV < 50: Ansioso-preocupado (ANXIOUS)
   AX < 50 y AV >= 50: Evitativo-despectivo (AVOIDANT)
   AX >= 50 y AV >= 50: Desorganizado / Temeroso-evitativo (DISORGANIZED)
   Modo pareja: Cruzar AX y AV de ambos miembros para detectar bucles frecuentes (ej. perseguidor-distanciador cuando AX_A alto y AV_B alto).
   Aviso: Lectura orientativa de patrones vinculares; no sustituye psicoterapia ni diagnóstico clínico.

9. couple-compatibility — Compatibilidad de Pareja / Couple Compatibility
   Estado actual: Borrador (draft)
   Algoritmo: weighted_trait
   Soporte de pareja: Sí (núcleo del test: comparación A vs. B + índice conjunto)
   Escala de respuestas (ES / EN): Likert 1–5: 1 Totalmente en desacuerdo / Strongly disagree | 2 En desacuerdo / Disagree | 3 Neutral / Neutral | 4 De acuerdo / Agree | 5 Totalmente de acuerdo / Strongly agree
   Dimensiones / Subescalas: CM (Comunicación y reparación / Communication & Repair), VL (Valores y proyecto vital / Values & Life Vision), IN (Intimidad y afecto / Intimacy & Affection), RU (Rutina, finanzas y logística / Routine, Money & Logistics)
   Test corto (12 ítems — 3 por dimensión, con ítems inversos inv)
   CM (+): Podemos hablar de temas incómodos o errores sin descalificarnos ni cortar el diálogo. | We can talk about uncomfortable topics or mistakes without attacking or shutting down.
   CM (-, inv): Cuando discutimos, el conflicto suele escalar o quedar abierto durante días sin cierre. | When we argue, conflict usually escalates or stays open for days without closure.
   CM (+): Ambos aceptamos pausas acordadas cuando sube la intensidad emocional. | We both accept agreed breaks when emotional intensity rises.
   VL (+): Compartimos una visión compatible sobre qué lugar ocupan la familia, el trabajo y el crecimiento. | We share a compatible view of the place family, work, and growth hold.
   VL (-, inv): Tenemos diferencias de fondo sobre ética o proyectos futuros que evitamos conversar. | We have core differences on ethics or future plans that we avoid discussing.
   VL (+): Respetamos la autonomía y las metas individuales de cada uno dentro del proyecto común. | We respect each other's autonomy and individual goals inside our shared path.
   IN (+): Sentimos sintonía en la frecuencia y calidad del afecto cotidiano. | We feel aligned on the frequency and quality of everyday affection.
   IN (-, inv): Uno de los dos suele sentir desconexión afectiva o falta de deseo con frecuencia. | One of us often feels emotional disconnection or low desire.
   IN (+): Existe confianza para expresar necesidades emocionales y físicas sin vergüenza. | There is trust to share emotional and physical needs without shame.
   RU (+): Tenemos criterios razonablemente alineados sobre ahorro, gasto y transparencia económica. | We have reasonably aligned standards on saving, spending, and money transparency.
   RU (-, inv): El reparto de tareas domésticas y carga mental genera resentimiento recurrente. | Splitting chores and mental load creates recurring resentment.
   RU (+): Logramos coordinar tiempos de descanso, ocio y vida social sin fricción crónica. | We coordinate rest, leisure, and social life without chronic friction.
   Test largo (28 ítems — 7 por dimensión; incluye los 12 del corto + 16 adicionales)
   CM (+): Reconstruimos acuerdos después de un malentendido con hechos, no solo con promesas. | We rebuild agreements after a misunderstanding with actions, not just promises.
   CM (+): Escuchamos para entender la postura del otro antes de defender la propia. | We listen to grasp the other's stance before defending our own.
   CM (-, inv): Recurrimos al sarcasmo, la ironía o el silencio punitivo cuando estamos dolidos. | We use sarcasm, irony, or silent treatment when hurt.
   CM (+): Pedir disculpas genuinas resulta viable para ambos sin humillación. | Giving a genuine apology feels doable for both without humiliation.
   VL (+): Coincidimos en cómo abordar cambios grandes (mudanzas, empleos, crisis). | We align on how to handle big shifts (moves, jobs, crises).
   VL (+): La relación admite evolución sin exigir que ambos piensen igual en todo. | The relationship allows growth without requiring identical views on everything.
   VL (-, inv): Nuestras prioridades de largo plazo van en direcciones opuestas. | Our long-term priorities pull in opposite directions.
   VL (+): Sentimos orgullo compartido por el vínculo que estamos construyendo. | We feel shared pride in the bond we are building.
   IN (+): Mantenemos gestos pequeños de ternura y humor en medio de la rutina. | We keep small gestures of tenderness and humor amid routine.
   IN (+): Nos sentimos emocionalmente seguros al mostrar cansancio, miedo o duda. | We feel emotionally safe showing fatigue, fear, or doubt.
   IN (-, inv): La distancia afectiva se volvió el modo habitual de evitar roces. | Emotional distance has become our default way to avoid friction.
   IN (+): Encontramos formas de reconectar tras períodos de estrés o separación. | We find ways to reconnect after stretches of stress or distance.
   RU (+): Tenemos claridad sobre qué gastos se comparten y cuáles son individuales. | We are clear on which expenses are shared and which are individual.
   RU (+): Revisamos la organización del hogar o agenda cuando algo deja de funcionar. | We review home setup or schedules when something stops working.
   RU (-, inv): Las decisiones prácticas cotidianas se postergan hasta generar crisis. | Practical daily decisions get put off until they spark a crisis.
   RU (+): Respetamos los ritmos de sueño, orden y privacidad de cada persona. | We respect each person's sleep, tidiness, and privacy rhythms.
   Criterios de evaluación (couple-compatibility)
   Inversión de ítems: En ítems inv, calcular score_inv = 6 - valor (1↔5, 2↔4, 3↔3).
   Puntaje individual por dimensión: Normalizar CM, VL, IN y RU a 0–100 para Persona A y Persona B.
   Índice de pareja (modo dual): Para cada dimensión d, calcular compat_d = ((score_A_d + score_B_d) / 2) _ (1 - 0.25 _ (|score_A_d - score_B_d| / 100)) (penaliza asimetrías marcadas sin anular promedios altos). Índice global = promedio ponderado de CM (0.30), VL (0.30), IN (0.20) y RU (0.20).
   Bandas orientativas: 0–44 Fricción alta / Asincronía | 45–69 Compatibilidad moderada (requiere acuerdos) | 70–100 Alta sintonía operativa y vincular.
   Modo individual: Si se responde sin pareja, reportar Nivel de alineación percibida y señalar qué dimensión requiere validación mutua.
   Aviso: Herramienta orientativa de diálogo y reflexión; no reemplaza terapia de pareja ni diagnóstico clínico.

10. love-personality — Personalidad en el Amor / Personality in Love
    Estado actual: Borrador (draft)
    Algoritmo: dimension_percentage
    Soporte de pareja: Sí (comparación de estilos afectivos y ritmo de entrega)
    Escala de respuestas (ES / EN): Likert 1–5: 1 Totalmente en desacuerdo / Strongly disagree | 2 En desacuerdo / Disagree | 3 Neutral / Neutral | 4 De acuerdo / Agree | 5 Totalmente de acuerdo / Strongly agree
    Dimensiones / Estilos: DE (Devoción y Fusión / Devoted & All-In), AU (Autonomía y Espacio / Autonomous & Grounded), JU (Juego y Chispa / Playful & Spontaneous), CO (Compañerismo y Construcción / Builder & Companion)
    Test corto (12 ítems — 3 por dimensión)
    DE (+): Cuando amo de verdad, me entrego con intensidad y pongo el vínculo muy arriba en mi agenda. | When I truly love, I go all in and put the bond high on my priority list.
    DE (+): Necesito sentir una conexión emocional profunda y constante para que la relación se sienta viva. | I need deep, ongoing emotional connection for a relationship to feel alive.
    DE (+): Disfruto los rituales de cercanía total, complicidad y memoria compartida. | I enjoy rituals of full closeness, complicity, and shared memory.
    AU (+): Incluso estando enamorado/a, necesito conservar mis espacios, proyectos y soledad sin culpa. | Even in love, I need my own spaces, projects, and solitude without guilt.
    AU (+): Valoro el respeto por la identidad individual por encima de la fusión romántica. | I value respect for individual identity over romantic merger.
    AU (+): Me enamora más una relación de dos ejes sólidos que depender uno del otro. | I am drawn more to a partnership of two solid axes than mutual dependency.
    JU (+): Mantengo el romance con humor, sorpresas, salidas espontáneas y ligereza cotidiana. | I keep romance alive with humor, surprises, spontaneous outings, and everyday lightness.
    JU (+): Me cuesta sostener vínculos que se vuelven demasiado rígidos o solemnes. | I struggle to sustain relationships that become too rigid or solemn.
    JU (+): Busco novedad y descubrimiento mutuo para no caer en la inercia. | I look for novelty and mutual discovery so we don't fall into inertia.
    CO (+): Demuestro amor construyendo estabilidad: resolviendo trámites, cuidando rutinas y proyectando a largo plazo. | I show love by building stability: handling logistics, tending routines, and planning long term.
    CO (+): La lealtad probada en el día a día pesa más para mí que las grandes declaraciones. | Day-to-day proven loyalty matters more to me than grand declarations.
    CO (+): Me da seguridad sentir que somos un equipo práctico frente a los desafíos reales. | Feeling like a practical team against real challenges gives me security.
    Test largo (28 ítems — 7 por dimensión; incluye los 12 del corto + 16 adicionales)
    DE (+): Suelo idealizar o sentir una magnetización muy fuerte en las primeras etapas. | I tend to idealize or feel strong magnetism in early stages.
    DE (+): Me duele más la frialdad o la distancia emocional que una discusión franca. | Coldness or emotional distance hurts me more than an honest argument.
    DE (+): Quiero compartir mis miedos y sueños más íntimos sin filtros. | I want to share my deepest fears and dreams with zero filters.
    DE (+): A veces me cuesta soltar o bajar la intensidad cuando el vínculo cambia. | Sometimes I struggle to let go or lower intensity when the bond shifts.
    AU (+): Necesito tiempo para procesar mis emociones antes de abrirme por completo. | I need time to process my emotions before opening up completely.
    AU (+): Me genera rechazo el control, los celos posesivos o la invasión de mi rutina. | Control, possessive jealousy, or invasions of my routine turn me off.
    AU (+): Creo que amar bien también implica saber estar solo/a sin vacío. | I believe loving well also means knowing how to be alone without emptiness.
    AU (+): Prefiero acuerdos claros y maduros antes que promesas dramáticas. | I prefer clear, mature agreements over dramatic promises.
    JU (+): Uso la ironía o el juego para descomprimir momentos tensos en pareja. | I use banter or play to release tension as a couple.
    JU (+): Me atraen las parejas curiosas, abiertas a probar planes o lugares nuevos. | I am drawn to curious partners open to trying new plans or places.
    JU (+): Siento que el afecto necesita chispa y deseo, no solo deber. | I feel affection needs spark and desire, not just duty.
    JU (+): Celebro los pequeños detalles inesperados más que las fechas protocolares. | I celebrate small unexpected touches more than formal dates.
    CO (+): Me importa cómo resolvemos el hogar, la economía y los cuidados mutuos. | How we handle home, finances, and mutual care matters to me.
    CO (+): Siento afecto profundo cuando alguien se ocupa de un problema mío sin que se lo ruegue. | I feel deep affection when someone handles a problem of mine without begging.
    CO (+): Valoro la coherencia entre lo que se dice en calma y lo que se hace bajo estrés. | I value consistency between what is said calmly and what is done under stress.
    CO (+): Imagino el amor como una obra sostenida en el tiempo, con revisiones honestas. | I picture love as a long-built craft with honest check-ins.
    Criterios de evaluación (love-personality)
    Cálculo por dimensión: Sumar puntajes 1–5 en DE, AU, JU y CO, y normalizar cada una a 0–100 ((suma - min) / (max - min) \* 100).
    Perfil dominante: Identificar el estilo principal (Top 1) y el secundario (Top 2). Si la brecha entre ambos es <= 8 puntos, reportar perfil híbrido (ej. Devoto-Constructor).
    Modo pareja: Comparar DE vs. AU para anticipar necesidades de fusión vs. espacio, y JU vs. CO para equilibrar chispa y estabilidad.
    Aviso: Tipología orientativa de estilos afectivos; no reemplaza terapia ni evaluación clínica.

11. relationship-jealousy — Celos en la Pareja / Relationship Jealousy
    Estado actual: Borrador (draft)
    Algoritmo: weighted_trait
    Soporte de pareja: Opcional (comparación de detonantes y respuesta a la incertidumbre)
    Escala de respuestas (ES / EN): Likert 1–5: 1 Nunca / Never | 2 Rara vez / Rarely | 3 A veces / Sometimes | 4 A menudo / Often | 5 Casi siempre / Almost always
    Dimensiones / Subescalas: CG (Celos cognitivos / Cognitive Jealousy), EM (Reactividad emocional / Emotional Jealousy), CO (Conductas de control o verificación / Checking & Control), RE (Regulación y confianza / Trust & Regulation)
    Test corto (12 ítems — 3 por dimensión, con ítems inversos inv)
    CG (+): Imagino con frecuencia que mi pareja podría sentirse atraída por otra persona o dejarme. | I often picture my partner feeling drawn to someone else or leaving me.
    CG (-, inv): Cuando surgen dudas sobre el vínculo, las contrasto con hechos antes de asumir infidelidad. | When doubts arise about the bond, I check facts before assuming infidelity.
    CG (+): Me cuesta creer que una amistad cercana de mi pareja sea solo platónica. | I find it hard to believe a close friend of my partner is strictly platonic.
    EM (+): Siento un nudo o malestar intenso cuando mi pareja elogia el físico o el ingenio de alguien más. | I feel a tight knot or sharp discomfort when my partner praises someone else's looks or wit.
    EM (+): Me duele ver que mi pareja dedica entusiasmo o tiempo libre a grupos donde yo no estoy. | It hurts to see my partner give enthusiasm or free time to groups I am not part of.
    EM (-, inv): Puedo sentir incomodidad puntual por celos sin que eso me desborde ni me haga actuar mal. | I can feel brief jealousy without it overwhelming me or making me act out.
    CO (+): Reviso horarios, conexiones, redes o detalles de conversaciones para calmar la incertidumbre. | I check timestamps, online status, social media, or chat details to calm uncertainty.
    CO (+): Hago preguntas reiteradas o pruebas indirectas para confirmar dónde estuvo mi pareja. | I ask repeated questions or run indirect tests to confirm where my partner was.
    CO (-, inv): Respeto la privacidad digital y personal de mi pareja incluso cuando tengo inseguridad. | I respect my partner's digital and personal privacy even when I feel insecure.
    RE (+): Cuando siento celos, puedo pedir un diálogo claro sobre límites y acuerdos sin acusar. | When I feel jealous, I can ask for a clear talk on boundaries and agreements without accusing.
    RE (-, inv): Necesito que mi pareja corte vínculos o cambie hábitos para que yo recupere la calma. | I need my partner to cut ties or change habits for me to feel calm again.
    RE (+): Asumo la diferencia entre sentir celos como señal interna y tener derecho a controlar al otro. | I own the gap between feeling jealousy as an inner cue and having a right to control someone.
    Test largo (28 ítems — 7 por dimensión; incluye los 12 del corto + 16 adicionales)
    CG (+): Interpreto demoras en responder mensajes como señal de ocultamiento o pérdida de interés. | I read delayed replies as signs of hiding something or losing interest.
    CG (+): Tiendo a comparar mi atractivo o rol con exparejas o personas del entorno actual. | I tend to compare my appeal or role against exes or people around us.
    CG (-, inv): Confío en que los acuerdos explícitos sostienen la relación más que la vigilancia. | I trust explicit agreements to hold the relationship more than monitoring.
    CG (+): Si mi pareja viaja o sale sola/o, me cuesta sostener una expectativa neutra. | If my partner travels or goes out alone, I struggle to hold a neutral expectation.
    EM (+): Me genera rabia o tristeza desproporcionada ver cercanía afectiva entre mi pareja y terceros. | Seeing warm closeness between my partner and others triggers disproportionate anger or sadness.
    EM (+): Siento amenaza cuando mi pareja recibe atención profesional o social muy visible. | I feel threatened when my partner gets very visible social or professional attention.
    EM (-, inv): Tolero que mi pareja tenga admiradores o cumplidos sin sentir rebajada mi posición. | I tolerate my partner getting compliments without feeling my place is shrunk.
    EM (+): En discusiones por celos suelo mezclar heridas viejas con el episodio presente. | In jealousy arguments I tend to mix old wounds with the current event.
    CO (+): Busco pistas en fotos, ubicaciones, historial o terceros para confirmar sospechas. | I look for clues in photos, locations, history, or mutual friends to confirm hunches.
    CO (+): Pido reportes frecuentes de dónde está o con quién está para bajar mi ansiedad. | I ask for frequent updates on where they are or who they are with to lower anxiety.
    CO (-, inv): Si algo me inquieta, lo planteo de frente en vez de investigar a escondidas. | If something bothers me, I bring it up directly instead of digging behind their back.
    CO (+): Siento alivio momentáneo al controlar, pero luego crece la desconfianza o la culpa. | Controlling brings brief relief, yet distrust or guilt grows right after.
    RE (+): Puedo identificar si el celo nace de una falta real de transparencia o de mi propia historia. | I can tell if jealousy comes from real low transparency or from my own history.
    RE (+): Acepto negociar límites razonables (por ejemplo, en redes o exparejas) sin caer en el castigo. | I accept negotiating fair boundaries (on social media or exes) without punishing.
    RE (-, inv): Cuando me siento inseguro/a, recurro al sarcasmo, el hielo o los reproches encubiertos. | When I feel insecure, I turn to sarcasm, coldness, or veiled digs.
    RE (+): Puedo pedir reaseguro concreto sin exigir pruebas invasivas ni renuncia de autonomía. | I can ask for concrete reassurance without demanding invasive proof or lost autonomy.
    Criterios de evaluación (relationship-jealousy)
    Inversión de ítems: En ítems inv, calcular score_inv = 6 - valor (1↔5, 2↔4, 3↔3).
    Puntajes por subescala: Normalizar CG, EM, CO y RE a 0–100 ((suma - min) / (max - min) \* 100).
    Índice global de celos: Promedio ponderado de CG (0.30), EM (0.30) y CO (0.40), ajustado por RE (lectura complementaria de capacidad de reparación; no se resta de forma punitiva en el score base).
    Bandas orientativas: 0–34 Baja reactividad / Margen amplio | 35–64 Moderada / Sensible a contextos o incertidumbre | 65–100 Alta / Riesgo de escalada y control.
    Modo pareja: Cruzar CO del miembro que cela con el nivel de transparencia percibida del otro; priorizar acuerdos claros antes que vigilancia.
    Aviso: Cuestionario orientativo de dinámicas vinculares; no reemplaza terapia individual ni de pareja.

12. emotional-dependency — Dependencia Emocional / Emotional Dependency
    Estado actual: Borrador (draft)
    Algoritmo: weighted_trait
    Soporte de pareja: Opcional (lectura de asimetría en el sostén emocional)
    Escala de respuestas (ES / EN): Likert 1–5: 1 Nunca / Never | 2 Rara vez / Rarely | 3 A veces / Sometimes | 4 A menudo / Often | 5 Casi siempre / Almost always
    Dimensiones / Subescalas: AS (Ansiedad de separación / Separation Anxiety), SU (Sumisión y anulación / Self-Erasure), ID (Búsqueda de idealización / Idealization), AU (Autonomía afectiva / Affective Autonomy)
    Test corto (12 ítems — 3 por dimensión, con ítems inversos inv)
    AS (+): Siento angustia o vacío intenso cuando paso un día sin contacto de mi pareja o referente. | I feel intense distress or emptiness when I go a day without contact from my partner or anchor.
    AS (-, inv): Puedo sostener mi ánimo estable aunque la otra persona esté ocupada o ausente. | I can keep my mood steady even when the other person is busy or away.
    AS (+): La idea de una ruptura me genera pánico de no poder seguir adelante. | The thought of a breakup sparks panic that I could not keep going.
    SU (+): Postergo mis proyectos, amistades o descanso para adaptarme a lo que el otro espera. | I put off my projects, friends, or rest to fit what the other person expects.
    SU (-, inv): Defiendo mis opiniones y tiempos aunque eso genere distancia temporal. | I defend my opinions and time even when it creates temporary distance.
    SU (+): Acepto tratos que no me gustan con tal de no perder el vínculo. | I accept treatment I dislike just to avoid losing the bond.
    ID (+): Siento que la otra persona es casi imprescindible para que mi vida tenga sentido. | I feel the other person is nearly essential for my life to make sense.
    ID (+): Minimizo defectos graves de quien quiero para sostener la imagen del vínculo. | I downplay serious flaws in someone I love to keep the bond's image intact.
    ID (-, inv): Puedo ver con realismo tanto las luces como los límites de quien me importa. | I can realistically see both the strengths and limits of someone who matters to me.
    AU (+): Mantengo intereses, redes y decisiones propias dentro de una relación. | I keep my own interests, networks, and decisions inside a relationship.
    AU (-, inv): Me cuesta tomar decisiones cotidianas sin consultar o pedir permiso emocional. | I struggle to make everyday decisions without checking or asking emotional permission.
    AU (+): Disfruto la compañía sin sentir que me disuelvo en el otro. | I enjoy company without feeling I dissolve into the other person.
    Test largo (24 ítems — incluye los 12 del corto + 12 adicionales)
    AS (+): Necesito confirmar varias veces al día que el vínculo sigue firme. | I need to confirm several times a day that the bond is still firm.
    AS (+): Me cuesta tolerar silencios o desacuerdos sin intentar resolverlos de inmediato. | I struggle to tolerate silences or disagreements without fixing them right away.
    AS (-, inv): Tolero el duelo o la incertidumbre sin buscar reemplazo urgente. | I tolerate grief or uncertainty without seeking an urgent replacement.
    SU (+): Siento culpa si disfruto algo que mi pareja no comparte. | I feel guilty if I enjoy something my partner does not share.
    SU (+): Oculto malestares para no cargar o incomodar a quien quiero. | I hide discomfort so I won't burden or unsettle someone I love.
    SU (-, inv): Expreso límites claros antes de acumular resentimiento. | I state clear boundaries before resentment piles up.
    ID (+): Tiendo a poner al otro en un pedestal al inicio de la relación. | I tend to put the other person on a pedestal early in a relationship.
    ID (+): Creo que nadie más volverá a entenderme igual. | I believe no one else will ever understand me the same way.
    ID (-, inv): Reconozco que un vínculo sano requiere reciprocidad, no devoción unilateral. | I recognize a healthy bond requires reciprocity, not one-sided devotion.
    AU (+): Puedo pedir ayuda sin renunciar a mi criterio final. | I can ask for help without giving up my final judgment.
    AU (-, inv): Cuando termino un vínculo me cuesta reconstruir mi identidad cotidiana. | When a relationship ends I struggle to rebuild my daily identity.
    AU (+): Sostengo mi autoestima con independencia del estado del vínculo. | I sustain my self-esteem independently of the relationship's state.
    Criterios de evaluación (emotional-dependency)
    Inversión de ítems: En ítems inv, calcular score_inv = 6 - valor (1↔5, 2↔4, 3↔3).
    Puntajes por subescala: Normalizar AS, SU, ID y AU a 0–100.
    Índice de dependencia: Promedio ponderado de AS (0.35), SU (0.35) y ID (0.30), contrastado con AU (autonomía afectiva).
    Bandas orientativas: 0–34 Baja / Interdependencia equilibrada | 35–64 Moderada / Sensible a asimetrías | 65–100 Alta / Riesgo de anulación vincular.
    Aviso no clínico: Cuestionario orientativo; no es diagnóstico psicológico ni sustituye acompañamiento profesional.
13. toxic-relationships-red-flags — Relaciones Tóxicas y Red Flags / Toxic Relationships & Red Flags
    Estado actual: Borrador (draft)
    Algoritmo: weighted_trait
    Soporte de pareja: No recomendado como evaluación conjunta punitiva (uso individual de reflexión)
    Escala de respuestas (ES / EN): Likert 1–5: 1 Nunca / Never | 2 Rara vez / Rarely | 3 A veces / Sometimes | 4 A menudo / Often | 5 Casi siempre / Almost always
    Dimensiones / Subescalas: CT (Control y aislamiento / Control & Isolation), MN (Manipulación y culpa / Manipulation & Guilt), IR (Irrespeto y escalada / Disrespect & Escalation), PR (Desprotección de límites / Boundary Erosion)
    Test corto (12 ítems — 3 por dimensión)
    CT (+): Se cuestiona o vigila con quién hablo, qué visto, dónde estoy o cómo uso mi dinero. | Who I talk to, what I wear, where I am, or how I spend money is questioned or tracked.
    CT (+): Me alejan de amistades, familia o actividades que antes me daban apoyo. | I am pulled away from friends, family, or activities that used to support me.
    CT (+): Hay exigencias de disponibilidad inmediata bajo amenaza de enojo o castigo. | Immediate availability is demanded under threat of anger or punishment.
    MN (+): Cuando señalo algo que me dolió, termino pidiendo disculpas o dudando de mi memoria. | When I point out something that hurt me, I end up apologizing or doubting my memory.
    MN (+): Se usa la culpa, el victimismo o el chantaje para forzar decisiones. | Guilt, victimhood, or emotional blackmail is used to force decisions.
    MN (+): Las promesas de cambio aparecen solo cuando hay riesgo de ruptura. | Promises to change appear only when a breakup feels near.
    IR (+): Ocurren burlas, descalificaciones, gritos o humillaciones en privado o en público. | Mockery, put-downs, yelling, or humiliation happen in private or public.
    IR (+): Se emplea el silencio punitivo prolongado como castigo tras un desacuerdo. | Prolonged silent treatment is used as punishment after a disagreement.
    IR (+): Mis límites explícitos se ignoran o se presentan como "exageraciones". | My explicit boundaries are ignored or framed as overreactions.
    PR (+): Siento miedo, tensión constante o hipervigilancia antes de iniciar ciertos temas. | I feel fear, constant tension, or hypervigilance before bringing up certain topics.
    PR (+): Justifico conductas dañinas con excusas como "así es su carácter" o "es por amor". | I excuse harmful behavior with lines like "that's just how they are" or "it's out of love."
    PR (+): Mi bienestar físico, laboral o emocional empeoró de forma sostenida en el vínculo. | My physical, work, or emotional well-being has steadily worsened in the bond.
    Test largo (24 ítems — incluye los 12 del corto + 12 adicionales)
    CT (+): Se revisan dispositivos, cuentas o ubicaciones sin consentimiento real. | Devices, accounts, or locations are checked without real consent.
    CT (+): Se castiga mi independencia económica o profesional. | My financial or career independence is penalized.
    CT (+): Cualquier desacuerdo se interpreta como deslealtad o traición. | Any disagreement is read as disloyalty or betrayal.
    MN (+): Se alterna afecto desbordante con frialdad abrupta para mantenerme pendiente. | Overwhelming affection alternates with abrupt coldness to keep me hooked.
    MN (+): Se minimizan mis hechos con frases como "nunca dije eso" o "estás loca/o". | My facts are dismissed with lines like "I never said that" or "you're imagining things."
    MN (+): Se usan secretos o vulnerabilidades compartidas en mi contra durante peleas. | Shared secrets or vulnerabilities are used against me during fights.
    IR (+): Hay faltas de respeto hacia mis valores, cuerpo o espacios de descanso. | There is disrespect toward my values, body, or rest spaces.
    IR (+): Los acuerdos se rompen de forma reiterada sin reparación real. | Agreements are broken repeatedly without real repair.
    IR (+): La resolución de conflictos depende de quién impone más volumen o desgaste. | Conflict resolution depends on who imposes more volume or exhaustion.
    PR (+): Dejé de contar lo que pasa en la relación por vergüenza o temor a juicio. | I stopped sharing what happens in the relationship out of shame or fear of judgment.
    PR (+): Me cuesta reconocer qué conductas son aceptables dentro de una pareja. | I struggle to tell which behaviors are acceptable in a relationship.
    PR (+): Siento agotamiento crónico y pérdida de criterio propio tras las discusiones. | I feel chronic exhaustion and loss of my own judgment after arguments.
    Criterios de evaluación (toxic-relationships-red-flags)
    Puntaje por subescala: Normalizar CT, MN, IR y PR a 0–100.
    Índice global de alertas: Promedio simple de las 4 dimensiones; además, activar alerta crítica si cualquier ítem de CT o IR supera 4 de forma reiterada.
    Bandas orientativas: 0–29 Señales bajas / Margen saludable | 30–59 Alertas moderadas (revisar acuerdos y límites) | 60–100 Patrón de alto desgaste / Riesgo vincular.
    Nota de seguridad: Si existe coacción, violencia física o amenaza, priorizar redes de apoyo y líneas locales de ayuda antes que cuestionarios.
14. sexual-compatibility — Compatibilidad Sexual (+18) / Sexual Compatibility (18+)
    Estado actual: Borrador (draft)
    Algoritmo: weighted_trait
    Soporte de pareja: Sí (control de edad +18 obligatorio y consentimiento explícito)
    Escala de respuestas (ES / EN): Likert 1–5: 1 Totalmente en desacuerdo / Strongly disagree | 2 En desacuerdo / Disagree | 3 Neutral / Neutral | 4 De acuerdo / Agree | 5 Totalmente de acuerdo / Strongly agree
    Dimensiones / Subescalas: FR (Frecuencia y ritmo / Frequency & Pace), CM (Comunicación y consentimiento / Communication & Consent), EX (Exploración y fantasías / Exploration & Novelty), CN (Conexión afectiva y cuidado / Emotional & Aftercare Connection)
    Test corto (12 ítems — 3 por dimensión, con ítems inversos inv)
    FR (+): Sentimos una frecuencia de encuentros íntimos cercana a lo que ambos deseamos. | We feel a frequency of intimate encounters close to what both of us want.
    FR (-, inv): La diferencia de deseo sexual genera frustración o presión recurrente. | Differences in sexual desire create recurring frustration or pressure.
    FR (+): Respetamos momentos de menor libido sin convertirlos en rechazo personal. | We respect lower-libido stretches without turning them into personal rejection.
    CM (+): Podemos hablar de preferencias, límites y malestares sexuales sin vergüenza. | We can talk about sexual preferences, limits, and discomfort without shame.
    CM (+): El consentimiento es explícito, reversible y cómodo para ambas partes. | Consent is explicit, reversible, and comfortable for both sides.
    CM (-, inv): Evitamos conversar sobre lo que funciona o no en la intimidad. | We avoid talking about what works or doesn't in intimacy.
    EX (+): Compartimos apertura razonable para probar variaciones, juegos o ritmos nuevos. | We share reasonable openness to try variations, play, or new paces.
    EX (-, inv): Hay rigidez o juicio marcado ante intereses o fantasías distintas. | There is rigidity or strong judgment toward different interests or fantasies.
    EX (+): Buscamos novedad sin forzar prácticas que incomoden al otro. | We seek novelty without forcing practices that make the other uneasy.
    CN (+): El afecto antes y después del encuentro (cierre, ternura, charla) es importante para ambos. | Affection before and after intimacy (aftercare, tenderness, talk) matters to both.
    CN (+): La intimidad física refuerza la confianza en lugar de reemplazar el diálogo. | Physical intimacy reinforces trust rather than replacing dialogue.
    CN (-, inv): Después de intimar suele aparecer distancia fría o desconexión no deseada. | After intimacy, cold distance or unwanted disconnection often appears.
    Test largo (24 ítems — incluye los 12 del corto + 12 adicionales)
    FR (+): Coincidimos en qué momentos del día o semana favorecen más el encuentro. | We align on which times of day or week favor intimacy most.
    FR (+): Negociamos alternativas de cercanía cuando el cansancio limita el sexo pleno. | We negotiate closeness alternatives when fatigue limits full sex.
    FR (-, inv): Uno de los dos usa la intimidad como moneda de cambio o castigo. | One of us uses intimacy as leverage or punishment.
    CM (+): Pedimos y aceptamos pausas o cambios de rumbo durante el encuentro con naturalidad. | We ask for and accept pauses or shifts mid-encounter naturally.
    CM (+): La retroalimentación se da con cuidado y no como evaluación de rendimiento. | Feedback is given with care, not as a performance review.
    CM (-, inv): Persisten malentendidos sobre límites que creíamos ya acordados. | Misunderstandings persist around limits we thought were already agreed.
    EX (+): Distinguimos entre fantasías exploratorias y conductas que deseamos llevar a la práctica. | We tell exploratory fantasies apart from acts we actually want to try.
    EX (+): Mantenemos curiosidad mutua sin perder el respeto por los "no" firmes. | We keep mutual curiosity while respecting firm "no"s.
    EX (-, inv): La rutina sexual se volvió monótona y ninguno propone cambios constructivos. | Sexual routine has turned monotonous and neither offers constructive shifts.
    CN (+): Cuidamos la privacidad, seguridad y salud sexual de forma compartida. | We care for privacy, safety, and sexual health together.
    CN (+): El humor y la complicidad conviven con la vulnerabilidad física. | Humor and playfulness coexist with physical vulnerability.
    CN (-, inv): Sentimos presión por cumplir un guion externo en vez de escuchar el cuerpo. | We feel pressure to follow an outside script instead of listening to our bodies.
    Criterios de evaluación (sexual-compatibility)
    Requisito previo: Verificación +18 y opt-in explícito de privacidad antes de guardar respuestas.
    Inversión de ítems: En ítems inv, calcular score_inv = 6 - valor.
    Puntajes por dimensión: Normalizar FR, CM, EX y CN a 0–100.
    Índice de compatibilidad: Promedio ponderado de CM (0.35), CN (0.25), FR (0.20) y EX (0.20), con penalización por asimetría en CM (el consentimiento y el diálogo pesan más que la coincidencia en novedades).
    Bandas orientativas: 0–44 Brecha marcada (requiere conversación guiada) | 45–69 Base adaptable | 70–100 Alta sintonía íntima.
15. vocational-test — Test Vocacional / Vocational Test
    Estado actual: Borrador (draft)
    Algoritmo: dimension_percentage
    Soporte de pareja: No
    Escala de respuestas (ES / EN): Likert 1–5: 1 Nada me atrae / Not appealing | 2 Poco / Slightly | 3 Neutral / Neutral | 4 Bastante / Quite appealing | 5 Me atrae mucho / Very appealing
    Dimensiones / Campos (modelo RIASEC adaptado): R (Realista / Técnico-práctico), I (Investigador / Analítico-científico), A (Artístico / Creativo-expresivo), S (Social / Cuidado y docencia), E (Emprendedor / Gestión y liderazgo), C (Convencional / Orden y datos)
    Test corto (12 ítems — 2 por dimensión)
    R (+): Diagnosticar, reparar o construir objetos, equipos o sistemas físicos. | Diagnosing, repairing, or building physical objects, gear, or systems.
    R (+): Trabajar al aire libre, en taller o con herramientas concretas. | Working outdoors, in a workshop, or with concrete tools.
    I (+): Investigar cómo funciona un fenómeno hasta encontrar su causa raíz. | Investigating how a phenomenon works until finding its root cause.
    I (+): Analizar datos, modelos o experimentos antes de opinar. | Analyzing data, models, or experiments before forming an opinion.
    A (+): Diseñar piezas visuales, narrativas, música o experiencias originales. | Designing visual pieces, narratives, music, or original experiences.
    A (+): Tener libertad estética y margen creativo sin plantillas rígidas. | Having aesthetic freedom and creative room without rigid templates.
    S (+): Acompañar, enseñar, orientar o facilitar procesos en otras personas. | Guiding, teaching, mentoring, or facilitating growth in other people.
    S (+): Participar en proyectos comunitarios, de salud o de apoyo humano. | Joining community, health, or human-support projects.
    E (+): Impulsar iniciativas, negociar acuerdos, vender ideas o coordinar equipos. | Launching initiatives, negotiating deals, pitching ideas, or leading teams.
    E (+): Asumir riesgo comercial o estratégico para abrir nuevos mercados. | Taking commercial or strategic risk to open new markets.
    C (+): Organizar bases de datos, presupuestos, normativas o cronogramas precisos. | Organizing databases, budgets, rules, or precise schedules.
    C (+): Auditar procesos para asegurar trazabilidad, exactitud y cero errores. | Auditing workflows to ensure traceability, accuracy, and zero errors.
    Test largo (24 ítems — incluye los 12 del corto + 12 adicionales)
    R (+): Operar maquinaria, redes o entornos de infraestructura crítica. | Operating machinery, networks, or critical infrastructure environments.
    R (+): Ver un resultado tangible y verificable al final de la jornada. | Seeing a tangible, verifiable result at the end of the day.
    I (+): Leer documentación técnica, papers o informes extensos con interés. | Reading technical docs, papers, or long reports with genuine interest.
    I (+): Formular hipótesis y comprobarlas con método riguroso. | Framing hypotheses and testing them with a rigorous method.
    A (+): Reinterpretar identidades de marca, estilos o lenguajes expresivos. | Reinterpreting brand identities, styles, or expressive languages.
    A (+): Preferir entornos poco burocratizados donde prima la singularidad. | Preferring low-bureaucracy settings where uniqueness leads.
    S (+): Escuchar demandas complejas y traducirlas en apoyo concreto. | Listening to complex needs and turning them into concrete support.
    S (+): Mediar en conflictos grupales para restaurar el vínculo. | Mediating group conflicts to restore trust.
    E (+): Tomar decisiones ejecutivas bajo presión de metas y recursos. | Making executive decisions under goal and resource pressure.
    E (+): Armar alianzas estratégicas y detectar oportunidades de negocio. | Building strategic alliances and spotting business opportunities.
    C (+): Diseñar sistemas de archivo, control interno o facturación confiables. | Designing reliable filing, internal-control, or billing systems.
    C (+): Detectar discrepancias numéricas o legales antes de publicar. | Catching numerical or legal discrepancies before publishing.
    Criterios de evaluación (vocational-test)
    Cálculo por dimensión: Normalizar R, I, A, S, E y C a 0–100.
    Código vocacional: Tomar las 3 letras más altas en orden descendente (ej. IRC, SEC), mostrando el porcentaje de cada una.
    Bandas orientativas: 0–39 Interés bajo | 40–69 Interés moderado | 70–100 Afinidad alta.
16. career-orientation — Orientación Profesional / Career Orientation
    Estado actual: Borrador (draft)
    Algoritmo: weighted_trait
    Soporte de pareja: No
    Escala de respuestas (ES / EN): Likert 1–5: 1 Nada prioritario / Not a priority | 2 Poco / Low | 3 Moderado / Moderate | 4 Alto / High | 5 Crítico / Critical
    Dimensiones / Anclas: TF (Competencia técnica / Technical Mastery), GM (Gestión y dirección / General Management), AU (Autonomía e independencia / Autonomy), SE (Seguridad y estabilidad / Security), EM (Emprendimiento y creación / Entrepreneurship), PU (Propósito e impacto / Purpose)
    Test corto (12 ítems — 2 por ancla)
    TF (+): Prefiero crecer profundizando en mi especialidad antes que asumir tareas gerenciales. | I prefer growing by deepening my craft rather than taking management duties.
    TF (+): Me motiva ser la referencia técnica a la que recurren cuando algo falla. | Being the go-to technical reference when something breaks motivates me.
    GM (+): Me atrae coordinar presupuestos, áreas y resultados de un equipo completo. | Coordinating budgets, departments, and outcomes for a full team appeals to me.
    GM (+): Disfruto alinear estrategia de negocio con ejecución operativa. | I enjoy aligning business strategy with day-to-day execution.
    AU (+): Valoro elegir mis horarios, clientes y métodos por encima de un ascenso jerárquico. | I value picking my hours, clients, and methods over a rank promotion.
    AU (+): Me frustra depender de aprobaciones lentas para avanzar en mi trabajo. | Slow approvals frustrate me when I am trying to move work forward.
    SE (+): Priorizo ingresos previsibles, contrato estable y cobertura a largo plazo. | I prioritize predictable income, stable contracts, and long-term coverage.
    SE (+): Evito cambios laborales si implican perder antigüedad o red de contención. | I avoid job moves that mean losing tenure or safety nets.
    EM (+): Me entusiasma construir algo propio desde cero aunque el ingreso inicial sea variable. | Building something of my own from scratch excites me even with uneven early pay.
    EM (+): Tolero la incertidumbre si puedo capturar valor directo de lo que creo. | I tolerate uncertainty if I can capture direct value from what I build.
    PU (+): Necesito que mi trabajo tenga impacto social, educativo o ambiental verificable. | I need my work to have verifiable social, educational, or environmental impact.
    PU (+): Pierdo motivación rápido si el producto solo optimiza métricas sin sentido. | I lose drive fast if the product only chases metrics without meaning.
    Test largo (24 ítems — incluye los 12 del corto + 12 adicionales)
    TF (+): Invierto tiempo libre en aprender arquitecturas, herramientas o métodos nuevos. | I invest free time learning new architectures, tools, or methods.
    TF (+): Mido mi éxito profesional por la calidad intrínseca de lo que entrego. | I measure career success by the intrinsic quality of what I ship.
    GM (+): Me resulta energizante evaluar desempeño y destrabar cuellos de botella de terceros. | Evaluating performance and unblocking others' bottlenecks energizes me.
    GM (+): Quiero incidir en la rentabilidad y el rumbo global de la organización. | I want to shape profitability and overall organizational direction.
    AU (+): Prefiero consultoría o proyectos acotados antes que pertenecer a una estructura rígida. | I prefer consulting or scoped projects over rigid corporate structures.
    AU (+): Sostengo mejor la calidad cuando controlo el alcance de mi agenda. | I hold quality better when I control my schedule's scope.
    SE (+): Planifico carrera pensando en jubilación, beneficios y bajo riesgo de rotación. | I plan my career around retirement, benefits, and low turnover risk.
    SE (+): Valoro procesos maduros y roles bien definidos. | I value mature processes and well-defined roles.
    EM (+): Veo problemas operativos como oportunidades para lanzar un servicio o producto. | I see operational problems as chances to launch a service or product.
    EM (+): Me atrae combinar múltiples disciplinas para crear ofertas diferenciales. | Combining disciplines to create differentiated offers appeals to me.
    PU (+): Aceptaría menor margen económico si el proyecto resuelve una necesidad real. | I would accept thinner margins if the project solves a real need.
    PU (+): Busco coherencia ética entre la empresa para la que trabajo y mis valores. | I look for ethical fit between my employer and my values.
    Criterios de evaluación (career-orientation)
    Cálculo por ancla: Normalizar TF, GM, AU, SE, EM y PU a 0–100.
    Anclas principales: Destacar las 2 anclas con mayor puntaje como motor de decisión laboral y señalar posibles tensiones (ej. AU alta vs. SE alta).
17. disc-profile — Perfil Conductual DISC / DISC Behavioral Profile
    Estado actual: Borrador (draft)
    Algoritmo: dimension_percentage
    Soporte de pareja: Opcional (dinámica de comunicación y toma de decisiones)
    Escala de respuestas (ES / EN): Likert 1–5: 1 Nunca / Never | 2 Rara vez / Rarely | 3 A veces / Sometimes | 4 A menudo / Often | 5 Casi siempre / Almost always
    Dimensiones / Factores: D (Dominancia / Dominance), I (Influencia / Influence), S (Estabilidad / Steadiness), C (Cumplimiento / Conscientiousness)
    Test corto (12 ítems — 3 por factor)
    D (+): Asumo el mando rápido y decido sin esperar consenso largo cuando hay urgencia. | I take charge fast and decide without long consensus when urgency hits.
    D (+): Prefiero metas agresivas y retos directos antes que tareas de bajo riesgo. | I prefer bold targets and direct challenges over low-risk tasks.
    D (+): Digo lo que pienso sin rodeos incluso si incomoda al interlocutor. | I say what I think plainly even if it makes the other person uneasy.
    I (+): Convenzo, motivo y genero entusiasmo en reuniones o presentaciones. | I persuade, motivate, and build energy in meetings or pitches.
    I (+): Construyo red de contactos con facilidad y disfruto la interacción visible. | I build networks easily and enjoy visible interaction.
    I (+): Suelo aportar optimismo y narrativa cuando el equipo se desanima. | I usually bring optimism and story when the team loses steam.
    S (+): Sostengo ritmos constantes, confiables y pacientes a lo largo del tiempo. | I hold steady, reliable, patient rhythms over time.
    S (+): Priorizo la armonía del equipo y evito cambios bruscos innecesarios. | I prioritize team harmony and avoid needless abrupt shifts.
    S (+): Escucho con calma y respaldo a compañeros en su rutina diaria. | I listen calmly and back teammates in their daily routine.
    C (+): Reviso datos, reglas, contratos y bordes técnicos antes de aprobar. | I check data, rules, contracts, and edge cases before approving.
    C (+): Prefiero precisión verificable y documentación clara antes que improvisar. | I prefer verifiable accuracy and clear docs over improvising.
    C (+): Siento incomodidad cuando se saltan estándares por apuro. | I feel uneasy when standards are skipped for speed.
    Test largo (24 ítems — incluye los 12 del corto + 12 adicionales)
    D (+): Me impacienta la indecisión crónica o las reuniones sin cierre. | Chronic indecision or meetings without closure make me impatient.
    D (+): Mido el avance por resultados concretos y control del rumbo. | I measure progress by concrete outcomes and steering control.
    D (+): Enfrento obstáculos de frente en vez de rodearlos. | I confront obstacles head-on instead of working around them.
    I (+): Me adapto con soltura a conversaciones improvisadas o cambios de agenda. | I adapt smoothly to improvised talks or schedule shifts.
    I (+): Valoro el reconocimiento público y el intercambio social fluido. | I value public recognition and fluid social exchange.
    I (+): Prefiero colaborar en grupo que trabajar encerrado/a en silencio. | I prefer group collaboration over working quietly alone.
    S (+): Soy un punto de apoyo previsible cuando otros atraviesan crisis. | I am a predictable anchor when others hit a crisis.
    S (+): Cumplo compromisos de largo plazo sin buscar protagonismo. | I keep long-term commitments without chasing the spotlight.
    S (+): Necesito transiciones avisadas para rendir al máximo. | I need signaled transitions to perform at my best.
    C (+): Detecto inconsistencias lógicas o errores mínimos con rapidez. | I catch logical gaps or tiny errors quickly.
    C (+): Estructura y calidad pesan más para mí que velocidad sin control. | Structure and quality outweigh speed without guardrails for me.
    C (+): Suelo formular preguntas de precisión antes de comprometerme. | I usually ask precision questions before committing.
    Criterios de evaluación (disc-profile)
    Cálculo por factor: Normalizar D, I, S y C a 0–100.
    Perfil primario y secundario: Identificar Top 1 y Top 2 (ej. DC, IS, CS).
    Lectura operativa: Cruzar D/I (ritmo/iniciativa) con S/C (precisión/contención) para asignar roles y estilo de feedback.
18. professional-strengths — Fortalezas Profesionales / Professional Strengths
    Estado actual: Borrador (draft)
    Algoritmo: dimension_percentage
    Soporte de pareja: No
    Escala de respuestas (ES / EN): Likert 1–5: 1 Nunca / Never | 2 Rara vez / Rarely | 3 A veces / Sometimes | 4 A menudo / Often | 5 Casi siempre / Almost always
    Dimensiones / Competencias: PR (Resolución técnica / Problem Solving), OP (Confiabilidad operativa / Operational Reliability), CO (Comunicación y traducción / Stakeholder Translation), IN (Mejora e innovación / Continuous Improvement)
    Test corto (12 ítems — 3 por competencia)
    PR (+): Aíslo rápido la causa raíz de fallos complejos o incidentes críticos. | I quickly isolate the root cause of complex bugs or critical incidents.
    PR (+): Diseño soluciones pragmáticas ajustadas a restricciones reales. | I design pragmatic solutions tailored to real constraints.
    PR (+): Anticipo efectos secundarios antes de aplicar cambios en producción. | I anticipate side effects before shipping changes to production.
    OP (+): Entrego lo comprometido en tiempo y forma con seguimiento proactivo. | I deliver commitments on time with proactive follow-up.
    OP (+): Mantengo entornos, respaldos y documentación en orden. | I keep environments, backups, and documentation in order.
    OP (+): Sostengo calidad estable aun en semanas de alta carga. | I sustain steady quality even during heavy weeks.
    CO (+): Traduzco requisitos técnicos a lenguaje claro para clientes o áreas no técnicas. | I translate technical needs into plain language for clients or non-tech teams.
    CO (+): Defino alcances, presupuestos y expectativas con transparencia. | I set scopes, budgets, and expectations transparently.
    CO (+): Registro acuerdos y decisiones para evitar retrabajo. | I document agreements and decisions to prevent rework.
    IN (+): Detecto cuellos de botella repetitivos y automatizo o simplifico el flujo. | I spot recurring bottlenecks and automate or simplify the workflow.
    IN (+): Cuestiono procesos heredados cuando ya no aportan valor. | I question legacy processes when they no longer add value.
    IN (+): Incorporo buenas prácticas medibles sin caer en sobreingeniería. | I adopt measurable best practices without over-engineering.
    Test largo (24 ítems — incluye los 12 del corto + 12 adicionales)
    PR (+): Reconstruyo sistemas o contextos ajenos con rapidez y criterio. | I reconstruct unfamiliar systems or contexts quickly and accurately.
    PR (+): Sé elegir cuándo aplicar un parche temporal y cuándo refactorizar. | I know when to ship a temporary patch and when to refactor.
    PR (+): Mantengo lucidez analítica ante requerimientos ambiguos. | I keep analytical clarity under vague requirements.
    OP (+): Reduzco riesgos de migración, despliegue o continuidad operativa. | I lower migration, deployment, or business-continuity risks.
    OP (+): Cumplo protocolos de seguridad y control de acceso sin atajos riesgosos. | I follow security and access-control protocols without risky shortcuts.
    OP (+): Comunico retrasos o bloqueos temprano con opciones concretas. | I flag delays or blockers early with concrete options.
    CO (+): Facilito consensos entre perfiles con prioridades opuestas. | I help build consensus across roles with competing priorities.
    CO (+): Entrego reportes ejecutivos concisos y accionables. | I deliver concise, actionable status updates.
    CO (+): Escucho objeciones reales detrás de pedidos difíciles de clientes. | I hear the real concerns behind tough client requests.
    IN (+): Mido impacto real (tiempos, errores, conversión) antes y después de cambiar. | I measure real impact (time, errors, conversion) before and after changes.
    IN (+): Estandarizo plantillas o checklists para escalar entregas. | I standardize templates or checklists to scale delivery.
    IN (+): Aprendo de post-mortems sin culpas ni defensividad. | I learn from post-mortems without blame or defensiveness.
    Criterios de evaluación (professional-strengths)
    Cálculo por competencia: Normalizar PR, OP, CO y IN a 0–100.
    Posicionamiento: Destacar la competencia principal (Top 1) y la secundaria (Top 2) para portafolio, CV o propuestas de consultoría.
    Bandas orientativas: 0–39 Base en desarrollo | 40–69 Competente | 70–100 Fortaleza distintiva.

19. leadership-style — Estilos de Liderazgo / Leadership Styles
    Estado actual: Borrador (draft)
    Algoritmo: dimension_percentage
    Soporte de pareja: No
    Escala de respuestas (ES / EN): Likert 1–5: 1 Nunca / Never | 2 Rara vez / Rarely | 3 A veces / Sometimes | 4 A menudo / Often | 5 Casi siempre / Almost always
    Dimensiones / Estilos: TR (Transformacional / Transformational), SE (Servidor / Servant), DE (Democrático / Democratic), DI (Directivo / Directive)
    Test corto (12 ítems — 3 por estilo)
    TR (+): Articulo una visión de futuro que inspira al equipo a superarse más allá de la tarea diaria. | I articulate a future vision that inspires the team to push past daily tasks.
    TR (+): Impulso cambios profundos cuestionando el "siempre se hizo así". | I drive deep change by questioning "we have always done it this way."
    TR (+): Reconozco públicamente cómo el aporte de cada persona conecta con el propósito común. | I publicly highlight how each person's contribution connects to the shared purpose.
    SE (+): Mi primera pregunta ante un bloqueo del equipo es qué obstáculo puedo quitarles yo. | My first question when a team is blocked is what obstacle I can remove for them.
    SE (+): Priorizo el desarrollo profesional y el bienestar sostenible de quienes lidero. | I prioritize the career growth and sustainable well-being of the people I lead.
    SE (+): Escucho con humildad antes de imponer mi criterio técnico o jerárquico. | I listen with humility before imposing my technical or hierarchical view.
    DE (+): Incluyo al equipo en decisiones clave para construir compromiso real. | I include the team in key decisions to build genuine buy-in.
    DE (+): Facilito debates equilibrados para que hablen también los perfiles más reservados. | I facilitate balanced discussions so quieter members speak up too.
    DE (+): Busco consenso operativo cuando hay margen de tiempo antes de cerrar el plan. | I seek operational consensus when time allows before locking the plan.
    DI (+): Defino roles, métricas, plazos y estándares de forma explícita y sin ambigüedad. | I define roles, metrics, deadlines, and standards explicitly without ambiguity.
    DI (+): Tomo decisiones rápidas y asumo el mando directo en situaciones de crisis. | I make fast calls and take direct command in crisis situations.
    DI (+): Corrijo desvíos de desempeño pronto y de manera frontal. | I correct performance drift early and directly.
    Test largo (24 ítems — incluye los 12 del corto + 12 adicionales)
    TR (+): Conecto metas trimestrales con una narrativa motivadora y clara. | I connect quarterly goals to a motivating, clear narrative.
    TR (+): Animo al equipo a experimentar con mejoras calculadas aunque impliquen aprendizaje. | I encourage calculated experiments even when they require a learning curve.
    TR (+): Sostengo el optimismo realista durante transiciones difíciles. | I hold realistic optimism during tough transitions.
    SE (+): Comparto el mérito de los éxitos y absorbo la presión externa para proteger al equipo. | I share credit for wins and absorb outside pressure to shield the team.
    SE (+): Dedico tiempo regular a conversaciones 1:1 enfocadas en necesidades reales. | I hold regular 1:1 talks focused on real needs.
    SE (+): Respeto límites de descanso y evito urgencias artificiales. | I respect rest boundaries and avoid artificial urgency.
    DE (+): Valoro puntos de vista opuestos como insumo para reducir puntos ciegos. | I value opposing views as input to reduce blind spots.
    DE (+): Delego con autonomía real y no solo con tareas operativas menores. | I delegate with real autonomy, not just minor errands.
    DE (+): Ajusto decisiones cuando el equipo aporta evidencia mejor que la mía. | I adjust decisions when the team brings better evidence than mine.
    DI (+): Monitoreo entregables críticos para asegurar que nada quede a la deriva. | I track critical deliverables so nothing drifts.
    DI (+): Simplifico el rumbo cuando hay parálisis por exceso de debate. | I cut through debate when analysis paralysis stalls action.
    DI (+): Establezco consecuencias claras frente a incumplimientos reiterados. | I set clear consequences for repeated misses.
    Criterios de evaluación (leadership-style)
    Cálculo por estilo: Normalizar TR, SE, DE y DI a 0–100.
    Estilo dominante: Identificar Top 1 (estilo natural) y Top 2 (recurso adaptativo). Si los 4 están dentro de un rango de 15 puntos, reportar Liderazgo situacional equilibrado.
20. skills-and-competencies — Habilidades y Competencias / Skills & Competencies
    Estado actual: Borrador (draft)
    Algoritmo: weighted_trait
    Soporte de pareja: No
    Escala de respuestas (ES / EN): Likert 1–5: 1 Nivel inicial / Beginner | 2 Básico / Basic | 3 Intermedio / Intermediate | 4 Avanzado / Advanced | 5 Referente / Expert
    Dimensiones / Ejes: AN (Pensamiento analítico / Analytical Thinking), EJ (Ejecución y autogestión / Execution & Self-Management), CO (Comunicación e influencia / Communication & Influence), AD (Adaptabilidad y aprendizaje / Learning Agility)
    Test corto (12 ítems — 3 por eje)
    AN (+): Descompongo problemas ambiguos en variables medibles y prioridades claras. | I break ambiguous problems into measurable variables and clear priorities.
    AN (+): Contrasto supuestos con evidencia antes de recomendar una acción. | I test assumptions against evidence before recommending action.
    AN (+): Evalúo compensaciones entre costo, tiempo, calidad y riesgo. | I weigh trade-offs across cost, time, quality, and risk.
    EJ (+): Organizo mi carga semanal y cumplo hitos sin microgestión. | I organize my weekly load and hit milestones without micromanagement.
    EJ (+): Sostengo el foco en tareas complejas evitando interrupciones innecesarias. | I hold focus on complex work while limiting needless interruptions.
    EJ (+): Cierro ciclos dejando documentación o entregables listos para uso real. | I close loops with documentation or deliverables ready for real use.
    CO (+): Explico ideas complejas de forma breve, estructurada y adaptada a la audiencia. | I explain complex ideas briefly, clearly, and tailored to the audience.
    CO (+): Escucho activamente y reformulo acuerdos para eliminar ambigüedades. | I listen actively and restate agreements to remove ambiguity.
    CO (+): Defiendo criterios técnicos o de negocio con serenidad ante objeciones. | I defend technical or business criteria calmly against pushback.
    AD (+): Aprendo herramientas, lenguajes o procesos nuevos con autonomía. | I pick up new tools, languages, or workflows independently.
    AD (+): Cambio de enfoque sin frustración cuando varían las prioridades del entorno. | I pivot without frustration when environment priorities shift.
    AD (+): Incorporo feedback concreto para corregir rumbo en iteraciones siguientes. | I apply concrete feedback to course-correct in next iterations.
    Test largo (24 ítems — incluye los 12 del corto + 12 adicionales)
    AN (+): Identifico riesgos ocultos antes de que impacten en producción o clientes. | I spot hidden risks before they hit production or clients.
    AN (+): Sintetizo grandes volúmenes de información en conclusiones accionables. | I distill large volumes of info into actionable takeaways.
    AN (+): Reconozco sesgos propios al interpretar resultados desfavorables. | I recognize my own biases when reading unfavorable results.
    EJ (+): Priorizo lo de alto impacto frente a lo meramente urgente. | I prioritize high-impact work over the merely urgent.
    EJ (+): Mantengo trazabilidad de pendientes, bloqueos y acuerdos en cada proyecto. | I keep track of tasks, blockers, and agreements on every project.
    EJ (+): Gestiono mi energía para sostener rendimiento sin agotamiento. | I manage my energy to sustain output without burnout.
    CO (+): Redacto correos, especificaciones o propuestas claros desde el primer envío. | I write emails, specs, or proposals that are clear on the first send.
    CO (+): Negocio plazos y alcance realistas sin deteriorar la relación. | I negotiate realistic timelines and scope without straining trust.
    CO (+): Facilito alineación entre personas con estilos de trabajo muy distintos. | I help align people with very different work styles.
    AD (+): Me siento cómodo/a operando en entornos cambiantes o con información parcial. | I operate comfortably in shifting contexts or partial info.
    AD (+): Reutilizo aprendizajes de un dominio para acelerar soluciones en otro. | I reuse lessons from one domain to speed up solutions in another.
    AD (+): Evalúo tecnologías emergentes por su utilidad práctica y no por moda. | I judge emerging tech by practical value rather than hype.
    Criterios de evaluación (skills-and-competencies)
    Cálculo por eje: Normalizar AN, EJ, CO y AD a 0–100.
    Índice global: Promedio ponderado (25% cada eje) con bandas: 0–39 En construcción | 40–69 Competente | 70–100 Dominio sólido.
21. stress-assessment — Nivel y Fuentes de Estrés / Stress Level & Sources
    Estado actual: Borrador (draft)
    Algoritmo: weighted_trait
    Soporte de pareja: No
    Escala de respuestas (ES / EN): Likert 1–5 (últimos 30 días): 1 Nunca / Never | 2 Rara vez / Rarely | 3 A veces / Sometimes | 4 A menudo / Often | 5 Casi siempre / Almost always
    Dimensiones / Subescalas: CG (Carga mental y demandas / Cognitive Load), FI (Señales físicas / Physical Signals), EM (Irritabilidad y agotamiento / Emotional Strain), RC (Capacidad de recuperación / Recovery Capacity)
    Test corto (12 ítems — 3 por subescala, con ítems inversos inv)
    CG (+): Siento que tengo más frentes abiertos de los que puedo atender con calidad. | I feel I have more open fronts than I can handle with quality.
    CG (+): Me cuesta desconectar la mente de pendientes al terminar la jornada. | I struggle to turn my mind off from tasks at the end of the day.
    CG (+): Pequeños imprevistos me generan sensación inmediata de desborde. | Small surprises immediately make me feel overwhelmed.
    FI (+): Noto tensión en mandíbula, cuello, espalda o estómago con frecuencia. | I often notice tension in my jaw, neck, back, or stomach.
    FI (+): Mi sueño no resulta reparador o me despierto pensando en tareas. | My sleep isn't restorative or I wake up thinking about tasks.
    FI (+): Siento fatiga física incluso en días sin esfuerzo corporal intenso. | I feel physical fatigue even on days without heavy physical effort.
    EM (+): Respondo con impaciencia o irritabilidad ante pedidos menores. | I react with impatience or irritability to minor requests.
    EM (+): Siento menos disfrute por actividades que normalmente me recargan. | I get less joy from activities that usually recharge me.
    EM (+): Percibo dificultad para sostener la calma frente a cambios de último minuto. | I struggle to stay calm with last-minute changes.
    RC (+): Reservo pausas reales sin pantallas ni obligaciones durante la semana. | I protect real screen-free, obligation-free breaks during the week.
    RC (-, inv): Sigo trabajando o respondiendo mensajes aunque ya esté agotado/a. | I keep working or replying to messages even when already exhausted.
    RC (+): Cuento con hábitos concretos (movimiento, descanso, charla) que bajan mi tensión. | I have concrete habits (movement, rest, talk) that lower my tension.
    Test largo (24 ítems — incluye los 12 del corto + 12 adicionales)
    CG (+): Siento presión constante de tiempo aunque logre cumplir plazos. | I feel constant time pressure even when I meet deadlines.
    CG (+): Se me dificulta priorizar porque todo parece urgente a la vez. | Prioritizing feels hard because everything looks urgent at once.
    CG (+): Cometo descuidos o olvidos inhabituales por saturación. | I make unusual slips or forget things due to overload.
    FI (+): Experimento dolores de cabeza frecuentes o cansancio ocular severo. | I get frequent headaches or heavy eye strain.
    FI (+): Mi apetito o digestión cambian de forma marcada en semanas exigentes. | My appetite or digestion shifts noticeably in demanding weeks.
    FI (+): Noto palpitaciones o respiración superficial en momentos de presión. | I notice racing heartbeat or shallow breathing under pressure.
    EM (+): Me cuesta entusiasmarme con nuevos proyectos o planes sociales. | I struggle to feel excited about new projects or social plans.
    EM (+): Me siento solo/a cargando responsabilidades que otros no ven. | I feel alone carrying responsibilities others don't see.
    EM (+): Dudo de mi eficacia habitual cuando el cansancio se acumula. | I doubt my usual effectiveness when fatigue builds up.
    RC (+): Logro desconectar realmente al menos un día completo por semana. | I manage to truly unplug at least one full day a week.
    RC (-, inv): Postergo controles médicos, descanso o deporte por falta de tiempo. | I put off checkups, rest, or exercise due to lack of time.
    RC (+): Pido ayuda o redistribuyo carga cuando detecto saturación temprana. | I ask for help or redistribute load when I catch early overload.
    Criterios de evaluación (stress-assessment)
    Inversión de ítems: En ítems inv, calcular score_inv = 6 - valor.
    Índice de estrés: Promedio ponderado de CG (0.35), FI (0.30) y EM (0.35), mostrando RC en paralelo como factor protector.
    Bandas orientativas: 0–34 Estrés bajo / Manejable | 35–64 Moderado (ajustar carga y pausas) | 65–100 Alto (priorizar descarga y consulta profesional si persiste).
    Aviso no clínico: Cuestionario orientativo; no es diagnóstico médico ni psicológico.
22. anxiety-check — Cuestionario Orientativo de Ansiedad / Anxiety Orientation Check
    Estado actual: Borrador (draft)
    Algoritmo: weighted_trait
    Soporte de pareja: No
    Escala de respuestas (ES / EN): Likert 1–5 (últimas 2 semanas): 1 Nunca / Never | 2 Pocos días / Few days | 3 La mitad de los días / Half the days | 4 Bastantes días / Most days | 5 Casi todos los días / Nearly every day
    Dimensiones / Subescalas: PR (Preocupación cognitiva / Cognitive Worry), SO (Activación física / Somatic Tension), EV (Evitación / Avoidance), RE (Regulación y sostén / Grounding & Support)
    Test corto (12 ítems — 3 por subescala, con ítems inversos inv)
    PR (+): Me cuesta frenar pensamientos repetitivos sobre cosas que podrían salir mal. | I struggle to stop repetitive thoughts about things that could go wrong.
    PR (+): Me descubro preocupándome incluso por asuntos que no dependen de mí. | I catch myself worrying even about matters outside my control.
    PR (+): Imagino el peor escenario posible antes de tener información real. | I picture the worst-case scenario before having real facts.
    SO (+): Siento inquietud interna, nerviosismo o dificultad para quedarme quieto/a. | I feel inner restlessness, edginess, or trouble sitting still.
    SO (+): Noto tensión muscular, nudo en el pecho o estómago cerrado sin causa física clara. | I notice muscle tension, chest tightness, or stomach knots with no clear physical cause.
    SO (+): Me cuesta conciliar o sostener el sueño por activación mental. | I struggle to fall or stay asleep due to mental over-activation.
    EV (+): Pospongo o evito tareas, llamadas o lugares porque anticipo malestar. | I put off or avoid tasks, calls, or places because I anticipate discomfort.
    EV (+): Busco confirmaciones repetidas para calmar una duda que vuelve enseguida. | I seek repeated reassurance to calm a doubt that returns right away.
    EV (+): Necesito controlar cada detalle para tolerar la incertidumbre. | I need to control every detail to tolerate uncertainty.
    RE (+): Puedo bajar la activación usando respiración, pausa física o cambio de entorno. | I can dial down activation using breathing, physical pause, or changing rooms.
    RE (-, inv): Cuando siento ansiedad me reprocho no poder controlarla al instante. | When I feel anxious I blame myself for not controlling it instantly.
    RE (+): Cuento con al menos una persona o espacio seguro donde hablar sin juicio. | I have at least one person or safe space where I can talk without judgment.
    Test largo (24 ítems — incluye los 12 del corto + 12 adicionales)
    PR (+): Repaso conversaciones pasadas temiendo haber dicho algo inadecuado. | I replay past talks fearing I said something wrong.
    PR (+): Me resulta difícil concentrarme porque la mente salta de preocupación en preocupación. | Focusing feels hard because my mind jumps from worry to worry.
    PR (+): Siento sensación vaga de que algo malo va a ocurrir aunque todo esté en orden. | I feel a vague sense something bad will happen even when things are fine.
    SO (+): Experimento mareos leves, manos frías o sensación de falta de aire en picos de tensión. | I feel light dizziness, cold hands, or shortness of breath in tension peaks.
    SO (+): Me sobresalto con facilidad ante ruidos o mensajes inesperados. | I startle easily at unexpected noises or messages.
    SO (+): Siento fatiga rápida tras sostener alerta prolongada durante el día. | I tire quickly after staying on high alert all day.
    EV (+): Dejo de intentar oportunidades nuevas por miedo a equivocarme o quedar expuesto/a. | I skip new opportunities out of fear of messing up or being exposed.
    EV (+): Suelo cancelar planes a último momento si sube la incomodidad anticipatoria. | I often cancel plans last minute if anticipatory discomfort rises.
    EV (+): Evito conversaciones directas aunque el problema siga creciendo. | I avoid direct talks even while the issue keeps growing.
    RE (+): Distingo entre incomodidad pasajera y peligro real. | I tell temporary discomfort apart from real danger.
    RE (-, inv): Uso estímulos constantes (scroll, cafeína, trabajo sin pausa) para tapar la ansiedad. | I use constant stimuli (scrolling, caffeine, nonstop work) to mask anxiety.
    RE (+): Consideraría apoyo profesional si la ansiedad limita mi descanso o rutina. | I would consider professional support if anxiety limits my rest or routine.
    Criterios de evaluación (anxiety-check)
    Inversión de ítems: En ítems inv, calcular score_inv = 6 - valor.
    Índice orientativo: Promedio ponderado de PR (0.35), SO (0.35) y EV (0.30), contrastado con RE (recursos de regulación).
    Bandas orientativas: 0–34 Baja / Puntual | 35–64 Moderada (observar disparadores y hábitos) | 65–100 Alta (se recomienda consulta con profesional de salud).
    Aviso no clínico: Herramienta de orientación general; no constituye diagnóstico ni reemplaza atención médica o psicológica.
23. burnout-check — Señales de Burnout Laboral / Burnout Warning Signs
    Estado actual: Borrador (draft)
    Algoritmo: weighted_trait
    Soporte de pareja: No
    Escala de respuestas (ES / EN): Likert 1–5: 1 Nunca / Never | 2 Rara vez / Rarely | 3 A veces / Sometimes | 4 A menudo / Often | 5 Casi siempre / Almost always
    Dimensiones / Subescalas (tríada clásica + sostén): AG (Agotamiento emocional / Emotional Exhaustion), CI (Cinismo y desapego / Cynicism & Detachment), EF (Sensación de baja eficacia / Reduced Efficacy)
    Test corto (12 ítems — 4 por subescala, con ítems inversos inv)
    AG (+): Empiezo la jornada laboral sintiéndome ya drenado/a antes de abrir la primera tarea. | I start the workday already drained before opening the first task.
    AG (+): El descanso de un fin de semana ya no alcanza para recuperar mi energía base. | A weekend off is no longer enough to restore my baseline energy.
    AG (+): Siento peso físico o mental solo al pensar en clientes, reuniones o correos. | I feel physical or mental dread just thinking about clients, meetings, or emails.
    AG (-, inv): Termino la mayoría de las semanas con reserva energética razonable para mi vida personal. | I finish most weeks with decent energy left for my personal life.
    CI (+): Me volví más escéptico/a, frío/a o distante frente al impacto de mi trabajo. | I have become more skeptical, cold, or detached from my work's impact.
    CI (+): Trato pedidos o problemas de terceros como una molestia automática. | I treat requests or problems from others as an automatic annoyance.
    CI (+): Me cuesta recordar por qué me interesaba esta actividad originalmente. | I struggle to recall why I originally cared about this work.
    CI (-, inv): Conservo curiosidad y respeto genuino por la calidad de lo que hago. | I keep curiosity and genuine respect for the quality of what I build.
    EF (+): Siento que esfuerzo y resultados se desacoplaron: trabajo mucho y avanzo poco. | I feel effort and outcomes uncoupled: I work hard and barely move forward.
    EF (+): Me cuesta concentrarme en tareas que antes resolvía con fluidez. | I struggle to focus on tasks I used to handle smoothly.
    EF (+): Dudo cada vez más de mi aporte real en proyectos o equipos. | I increasingly doubt my real contribution on projects or teams.
    EF (-, inv): Reconozco logros concretos recientes que me producen satisfacción. | I recognize recent concrete wins that bring me satisfaction.
    Test largo (24 ítems — incluye los 12 del corto + 12 adicionales)
    AG (+): Tengo dificultad real para arrancar tareas simples por fatiga acumulada. | Starting simple tasks feels hard due to piled-up fatigue.
    AG (+): Siento irritabilidad rápida ante cambios de alcance o urgencias. | I get irritable quickly at scope shifts or rush requests.
    AG (+): Sacrifico horas de sueño, comida o ocio para mantener el ritmo laboral. | I cut sleep, meals, or leisure to keep up with work.
    AG (-, inv): Logro cerrar mi jornada a una hora razonable de forma frecuente. | I regularly wrap up my workday at a reasonable hour.
    CI (+): Hago lo mínimo indispensable porque siento que dar más no cambia nada. | I do the bare minimum because giving more feels pointless.
    CI (+): Hablo de clientes, jefes o usuarios con ironía o desgaste crónico. | I talk about clients, bosses, or users with irony or chronic weariness.
    CI (+): Siento indiferencia frente a mejoras o propuestas nuevas. | I feel indifferent toward improvements or new proposals.
    CI (-, inv): Siento alineación aceptable entre mis valores y mi actividad cotidiana. | I feel acceptable alignment between my values and daily work.
    EF (+): Procrastino tareas importantes porque me resultan emocionalmente pesadas. | I put off key tasks because they feel emotionally heavy.
    EF (+): Me cuesta celebrar un cierre porque enseguida aparece otra carga. | I struggle to celebrate a wrap-up because another load shows up immediately.
    EF (+): Percibo que mi creatividad y criterio estratégico disminuyeron. | I feel my creativity and strategic judgment have dipped.
    EF (-, inv): Sigo sintiéndome capaz de aprender y aportar soluciones valiosas. | I still feel able to learn and bring valuable solutions.
    Criterios de evaluación (burnout-check)
    Inversión de ítems: En ítems inv, calcular score_inv = 6 - valor.
    Índice de burnout: Promedio ponderado de AG (0.45), CI (0.30) y EF (0.25).
    Bandas orientativas: 0–34 Bajo / Sostenible | 35–64 Alerta temprana (revisar carga, límites y pausas) | 65–100 Señales marcadas de desgaste laboral (se recomienda ajuste estructural y apoyo profesional).
    Aviso no clínico: No constituye diagnóstico médico ni certificación laboral.
24. emotional-management — Gestión Emocional / Emotional Management
    Estado actual: Borrador (draft)
    Algoritmo: weighted_trait
    Soporte de pareja: Opcional (comparación de estrategias de afrontamiento)
    Escala de respuestas (ES / EN): Likert 1–5: 1 Nunca / Never | 2 Rara vez / Rarely | 3 A veces / Sometimes | 4 A menudo / Often | 5 Casi siempre / Almost always
    Dimensiones / Estrategias: RE (Reevaluación cognitiva / Cognitive Reappraisal), PA (Pausa y descarga sana / Pause & Reset), EX (Expresión asertiva / Assertive Expression), SU (Supresión o descarga impulsiva / Suppression & Impulsivity)
    Test corto (12 ítems — 3 por estrategia)
    RE (+): Ante un contratiempo busco una lectura alternativa que reduzca el dramatismo inicial. | When hit by a setback I look for an alternative reading that lowers initial drama.
    RE (+): Puedo separar el hecho objetivo de la historia que mi cabeza arma en caliente. | I can separate the objective fact from the story my head spins in the heat of the moment.
    RE (+): Suelo preguntarme qué importancia tendrá este problema en un mes. | I often ask myself how much this problem will matter in a month.
    PA (+): Cuando noto que subió mi pulso o enojo, hago una pausa física antes de seguir. | When I notice my pulse or anger rising, I take a physical pause before continuing.
    PA (+): Uso recursos concretos (caminar, agua, respiración, silencio) para volver a eje. | I use concrete resets (walk, water, breath, silence) to recenter.
    PA (+): Postergo responder mensajes delicados hasta haber bajado la intensidad. | I delay replying to delicate messages until intensity drops.
    EX (+): Puedo decir "me dolió" o "necesito espacio" sin gritar ni culpar al otro. | I can say "that hurt" or "I need space" without yelling or blaming.
    EX (+): Pido disculpas claras cuando mi reacción superó lo razonable. | I offer clear apologies when my reaction went beyond what was fair.
    EX (+): Expreso incomodidades temprano en vez de esperar a estallar. | I voice discomfort early instead of waiting to explode.
    SU (-, inv): Me guardo el malestar diciendo "no pasa nada" hasta que se acumula. | I bottle up discomfort saying "it's fine" until it piles up.
    SU (-, inv): En momentos de rabia digo cosas hirientes de las que luego me arrepiento. | In moments of anger I say hurtful things I later regret.
    SU (-, inv): Tapo emociones incómodas con comida, pantallas o trabajo excesivo. | I mask uneasy emotions with food, screens, or overwork.
    Test largo (24 ítems — incluye los 12 del corto + 12 adicionales)
    RE (+): Busco qué aprendizaje o ajuste concreto deja una experiencia frustrante. | I look for what lesson or adjustment a frustrating experience leaves.
    RE (+): Puedo sostener dos emociones opuestas (ej. tristeza y gratitud) sin negar ninguna. | I can hold two opposing emotions (e.g., sadness and gratitude) without denying either.
    RE (+): Reviso mis expectativas cuando noto frustración repetida. | I review my expectations when I notice repeated frustration.
    PA (+): Reconozco señales tempranas de desborde antes de perder el control. | I catch early overload cues before losing control.
    PA (+): Me permito bajar el ritmo en días emocionalmente exigentes sin culpa. | I allow myself to slow down on emotionally heavy days without guilt.
    PA (+): Separo problemas urgentes de discusiones que pueden esperar a mañana. | I split urgent problems from talks that can wait until tomorrow.
    EX (+): Comunico límites de forma firme, breve y respetuosa. | I communicate boundaries firmly, briefly, and respectfully.
    EX (+): Busco momentos adecuados para conversar temas sensibles. | I pick fitting moments to raise sensitive topics.
    EX (+): Valido lo que siente el otro sin abandonar lo que siento yo. | I validate what the other feels without abandoning what I feel.
    SU (-, inv): Desvío la atención con humor ácido o cinismo para no mostrar vulnerabilidad. | I deflect with sharp humor or cynicism to avoid showing vulnerability.
    SU (-, inv): Me encierro en silencio prolongado sin avisar qué necesito. | I shut down in long silence without signaling what I need.
    SU (-, inv): Rumiación constante: repaso una ofensa durante días sin cerrarla. | Constant rumination: I replay a slight for days without closing it.
    Criterios de evaluación (emotional-management)
    Inversión de ítems: En ítems inv (SU), calcular score_inv = 6 - valor para obtener baja supresión/impulsividad.
    Índice global: Promedio de las 4 dimensiones normalizadas 0–100: 0–39 Reactivo / En desarrollo | 40–69 Funcional | 70–100 Regulación madura.
25. communication-styles — Estilos de Comunicación / Communication Styles
    Estado actual: Borrador (draft)
    Algoritmo: dimension_percentage
    Soporte de pareja: Sí (detección de choques de estilo en conflictos)
    Escala de respuestas (ES / EN): Likert 1–5: 1 Nunca / Never | 2 Rara vez / Rarely | 3 A veces / Sometimes | 4 A menudo / Often | 5 Casi siempre / Almost always
    Dimensiones / Estilos: AS (Asertivo / Assertive), PA (Pasivo / Passive), AG (Agresivo / Aggressive), PA_AG (Pasivo-agresivo / Passive-Aggressive)
    Test corto (12 ítems — 3 por estilo)
    AS (+): Digo lo que pienso y necesito de forma directa, cuidando el tono y el respeto. | I say what I think and need directly, keeping tone and respect.
    AS (+): Escucho el punto de vista ajeno antes de defender el mío. | I hear the other view before defending my own.
    AS (+): Pongo límites claros sin necesitar gritar ni pedir perdón por existir. | I set clear boundaries without needing to yell or apologize for existing.
    PA (+): Cedo con frecuencia en lo que quiero para no generar incomodidad. | I often give in on what I want to avoid awkwardness.
    PA (+): Me cuesta reclamar un error o un cobro indebido incluso cuando tengo razón. | I struggle to push back on a mistake or unfair charge even when I am right.
    PA (+): Suelo responder "como quieras" aunque sí tenga una preferencia. | I often say "whatever you want" even when I do have a preference.
    AG (+): Cuando me frustro levanto la voz, interrumpo o impongo mi posición. | When frustrated I raise my voice, interrupt, or force my view.
    AG (+): Priorizo tener razón rápido por encima de cuidar el vínculo. | I prioritize being right fast over protecting the bond.
    AG (+): Recurro a juicios tajantes o generalizaciones ("siempre", "nunca"). | I use blunt labels or absolutes ("always", "never").
    PA_AG (+): Digo "todo bien" pero demuestro el enojo con frialdad, sarcasmo o demoras. | I say "it's fine" while showing anger via coldness, sarcasm, or delays.
    PA_AG (+): Lanzo indirectas en vez de pedir de frente lo que me molesta. | I drop hints instead of asking directly for what bothers me.
    PA_AG (+): Cumplo acuerdos de mala gana o a medias cuando estoy en desacuerdo. | I follow agreements half-heartedly when I disagree.
    Test largo (24 ítems — incluye los 12 del corto + 12 adicionales)
    AS (+): Formulo pedidos concretos con fechas, criterios y margen de negociación. | I make concrete requests with dates, standards, and room to negotiate.
    AS (+): Reconozco errores propios con claridad sin caer en auto-humillación. | I own my mistakes clearly without falling into self-abasement.
    AS (+): Sostengo silencio atento cuando el otro necesita desahogarse. | I hold attentive silence when the other person needs to vent.
    PA (+): Minimizo mis logros u opiniones para no destacar demasiado. | I downplay my wins or views to avoid standing out too much.
    PA (+): Me siento responsable del mal humor de otras personas. | I feel responsible for other people's bad moods.
    PA (+): Acumulo quejas en silencio y pierdo claridad al intentar expresarlas. | I bottle up complaints and lose clarity when trying to voice them.
    AG (+): Me cuesta aceptar un "no" sin presionar o reaccionar a la defensiva. | I struggle to accept a "no" without pushing or getting defensive.
    AG (+): Uso el apuro o la intimidación verbal para destrabar situaciones. | I use urgency or verbal edge to force things through.
    AG (+): Descalifico ideas distintas antes de evaluarlas con calma. | I dismiss differing ideas before weighing them calmly.
    PA_AG (+): Sonrío en público pero descargo mi molestia en comentarios latero-indirectos. | I smile in public yet vent annoyance through sideways remarks.
    PA_AG (+): Castigo con silencio o falta de respuesta cuando no me animo a confrontar. | I punish with silence or non-replies when I won't confront directly.
    PA_AG (+): Evito comprometerme de palabra pero espero que el otro adivine mi malestar. | I dodge explicit talk yet expect the other person to guess my frustration.
    Criterios de evaluación (communication-styles)
    Cálculo por estilo: Normalizar AS, PA, AG y PA_AG a 0–100.
    Estilo dominante: El porcentaje más alto define el patrón habitual bajo presión.
    Modo pareja: Si AG de uno coincide con PA o PA_AG del otro, señalar el bucle presión–retraimiento y priorizar acuerdos basados en AS.
28. defense-mechanisms — Mecanismos de Defensa / Defense Mechanisms
Estado actual: Borrador (draft)
Algoritmo: dimension_percentage
Soporte de pareja: Opcional (lectura de reacción ante roces y vulnerabilidad)
Escala de respuestas (ES / EN): Likert 1–5: 1 Nunca / Never | 2 Rara vez / Rarely | 3 A veces / Sometimes | 4 A menudo / Often | 5 Casi siempre / Almost always
Dimensiones / Mecanismos: RA (Racionalización / Rationalization), PR (Proyección / Projection), EV (Evitación y negación / Avoidance & Denial), HU (Humor y sublimación / Humor & Sublimation)
Test corto (12 ítems — 3 por mecanismo)
RA (+): Cuando algo me duele, armo una explicación lógica impecable para no sentir el golpe. | When something hurts, I build a spotless logical explanation so I don't feel the sting.
RA (+): Justifico demoras o fallos propios con argumentos técnicos antes de aceptar el impacto. | I justify my delays or slips with technical arguments before owning the impact.
RA (+): Analizo en frío una discusión para convencerme de que no me afectó. | I dissect an argument coldly to convince myself it didn't affect me.
PR (+): En conflictos, suelo notar primero la hostilidad o mala intención del otro antes que mi tensión. | In conflicts, I usually spot the other person's hostility or intent before my own tension.
PR (+): Me cuesta creer que alguien sea indiferente; tiendo a pensar que está molesto conmigo. | I struggle to believe someone is indifferent; I tend to think they're mad at me.
PR (+): Atribuyo a terceros inseguridades que en el fondo también me atraviesan. | I assign insecurities to others that I also carry underneath.
EV (+): Cuando aparece un problema grave, me distraigo con tareas menores o digo "ya pasará". | When a serious issue hits, I distract myself with minor tasks or say it'll pass.
EV (+): Minimizo señales de desgaste físico o vincular hasta que estallan. | I downplay signs of physical or relational wear until they blow up.
EV (+): Cambio de tema o me desconecto apenas una charla toca heridas abiertas. | I shift topics or tune out as soon as a talk hits open wounds.
HU (+): Transformo tensiones o frustraciones en ironía inteligente o chistes rápidos. | I turn tension or frustration into sharp irony or quick jokes.
HU (+): Canalizo emociones densas creando algo útil, escribiendo o haciendo deporte. | I channel heavy emotions into building something useful, writing, or exercise.
HU (+): Uso la distancia estética o el humor para no caer en el dramatismo paralizante. | I use aesthetic distance or humor so I don't sink into paralyzing drama.
Test largo (24 ítems — incluye los 12 del corto + 12 adicionales)
RA (+): Traduzco pérdidas afectivas en "estadísticas" o aprendizajes abstractos inmediatos. | I translate emotional losses into stats or instant abstract lessons.
RA (+): Defiendo mis decisiones pasadas con datos selectivos aunque el resultado haya sido pobre. | I defend past calls with cherry-picked facts even when results fell short.
RA (+): Me resulta más fácil debatir teoría que admitir miedo o vergüenza. | Debating theory feels easier than admitting fear or shame.
PR (+): Interpreto silencios ajenos como rechazo deliberado o juicio oculto. | I read others' silences as deliberate rejection or hidden judgment.
PR (+): Suelo asumir que los demás reaccionarían igual de defensivos que yo. | I usually assume others would react as defensively as I do.
PR (+): Acuso de frialdad a quien en realidad solo está cansado o concentrado. | I accuse someone of coldness when they're really just tired or focused.
EV (+): Postergo decisiones médicas, legales o afectivas para no enfrentar el costo. | I put off medical, legal, or relationship choices to avoid the cost.
EV (+): Me convenzo de que "no me importa" justo después de desear algo con fuerza. | I convince myself I don't care right after wanting something badly.
EV (+): Evito leer mensajes o facturas pendientes cuando estoy saturado/a. | I avoid opening pending messages or bills when overloaded.
HU (+): Logro reírme de mis propios errores sin destruir mi autoestima. | I can laugh at my own mistakes without wrecking my self-esteem.
HU (+): Busco un proyecto creativo o físico para descargar rabia contenida. | I look for a creative or physical outlet to discharge bottled anger.
HU (+): Reencuadro momentos incómodos con ligereza sin burlarme de la vulnerabilidad ajena. | I reframe awkward moments lightly without mocking others' vulnerability.
Criterios de evaluación (defense-mechanisms)
Cálculo por mecanismo: Normalizar RA, PR, EV y HU a 0–100.
Lectura funcional: HU alto indica recursos adaptativos (siempre que no tape límites reales); PR o EV altos señalan puntos ciegos a revisar en vínculo o estrés.
29. fictional-character — ¿Qué personaje de ficción eres? / Which Fictional Character Are You?
Estado actual: Borrador (draft)
Algoritmo: archetype_rule
Soporte de pareja: No
Escala de respuestas (ES / EN): Likert 1–5: 1 Nada que ver / Not me | 2 Poco / A bit | 3 Neutro / Neutral | 4 Bastante / Pretty much | 5 Totalmente / Spot on
Dimensiones / Ejes: AU (Audacia / Boldness), ES (Estrategia / Strategy), LE (Lealtad / Loyalty), RE (Rebeldía / Rebellion)
Test corto (12 ítems — 3 por eje)
AU (+): Entro primero a probar el terreno aunque no esté claro qué hay del otro lado. | I step in first to test the ground even when what's ahead isn't clear.
AU (+): Prefiero actuar y ajustar en el camino que esperar permiso eterno. | I prefer acting and adjusting mid-run over waiting forever for permission.
AU (+): Me enciendo cuando el riesgo es alto y el grupo duda. | I spark up when stakes are high and the group hesitates.
ES (+): Observo el tablero, los incentivos y las piezas antes de mover ficha. | I read the board, incentives, and pieces before making a move.
ES (+): Siempre tengo un plan B o una salida alternativa guardada. | I always keep a plan B or exit route tucked away.
ES (+): Prefiero ganar por precisión que por ruido. | I prefer winning through precision rather than noise.
LE (+): Sostengo a mi círculo cercano incluso cuando el costo personal sube. | I back my inner circle even when the personal cost climbs.
LE (+): Cumplo mi palabra aunque nadie esté mirando ni premiando. | I keep my word even when nobody is watching or rewarding it.
LE (+): Protejo la memoria y la historia compartida del equipo. | I protect the team's shared history and memory.
RE (+): Cuestiono reglas absurdas o autoridades que no justifican su poder. | I question absurd rules or authorities that can't justify their power.
RE (+): Busco grietas en sistemas rígidos para hacer algo distinto. | I look for cracks in rigid systems to build something different.
RE (+): No acepto un "no" automático si no hay argumento detrás. | I don't accept an automatic "no" with no reasoning behind it.
Test largo (20 ítems — incluye los 12 del corto + 8 adicionales)
AU (+): Asumo la culpa visible si eso abre paso al resto. | I take visible heat if it clears a path for the rest.
AU (+): Me aburre la seguridad sin horizonte. | Safety with no horizon bores me.
ES (+): Conecto pistas sueltas de conversaciones pasadas. | I connect loose clues from past conversations.
ES (+): Mantengo calma aparente cuando todo está por colapsar. | I keep an outward calm when everything is about to collapse.
LE (+): Soy el ancla emocional cuando otros pierden el rumbo. | I am the emotional anchor when others lose their bearings.
LE (+): Prefiero perder antes que traicionar mis códigos básicos. | I'd rather lose than betray my core code.
RE (+): Prefiero crear un camino propio antes que encajar a la fuerza. | I'd rather carve my own path than force myself to fit.
RE (+): Suelo ser quien dice en voz alta lo que todos piensan en silencio. | I usually say out loud what everyone else thinks silently.
Criterios de evaluación (fictional-character)
Cálculo: Normalizar AU, ES, LE y RE a 0–100.
Regla de arquetipo: Mapear combinaciones Top 1 + Top 2 a arquetipos narrativos (ej. ES+RE = Estratega iconoclasta; LE+AU = Vanguardia protectora; ES+LE = Guardián del sistema; AU+RE = Renegado de acción).
30. mental-age — ¿Qué edad mental tienes? / What Is Your Mental Age?
Estado actual: Borrador (draft)
Algoritmo: dimension_percentage
Soporte de pareja: No
Escala de respuestas (ES / EN): Likert 1–5: 1 Nunca / Never | 2 Rara vez / Rarely | 3 A veces / Sometimes | 4 A menudo / Often | 5 Siempre / Always
Dimensiones / Ejes: PR (Prudencia y planificación / Prudence), EM (Madurez emocional / Emotional Poise), CU (Curiosidad y juego / Playful Curiosity), NO (Nostalgia y rigidez / Rigidity & Nostalgia — inverso inv)
Test corto (10 ítems — incluye ítems inversos inv)
PR (+): Reviso presupuestos, fechas y consecuencias antes de comprometerme. | I check budgets, dates, and consequences before committing.
CU (+): Me entusiasma aprender algo nuevo solo por curiosidad, sin buscar utilidad. | Learning something new just out of curiosity excites me.
EM (+): Puedo pedir disculpas o cambiar de opinión sin sentir herido mi ego. | I can apologize or change my mind without bruising my ego.
NO (-, inv): Me irrita que cambien modas, música, lenguaje o formas de trabajar. | Changes in trends, music, language, or work habits irritate me.
CU (+): Conservo sentido del humor absurdo o juego en la vida cotidiana. | I keep a sense of absurd humor or play in daily life.
PR (+): Prefiero dormir bien y cuidar mi rutina antes que trasnochar por inercia. | I prefer sleeping well and keeping routine over staying up by habit.
EM (+): No necesito ganar discusiones menores para sentirme seguro/a. | I don't need to win minor arguments to feel secure.
NO (-, inv): Siento que "cualquier tiempo pasado fue mejor" en casi todo. | I feel "the past was better" across almost everything.
CU (+): Pruebo comidas, rutas o ideas nuevas sin prejuicio. | I try new foods, routes, or ideas without prejudice.
PR (+): Anticipo mantenimiento y respaldos antes de que ocurra el fallo. | I plan maintenance and backups before failure happens.
Test largo (20 ítems — incluye los 10 del corto + 10 adicionales)
PR (+): Evito deudas impulsivas o compras guiadas solo por ansiedad. | I avoid impulse debt or anxiety-driven buys.
PR (+): Valoro el silencio y el orden operativo. | I value quiet and operational order.
EM (+): Acepto límites de edad, cuerpo o tiempo con realismo. | I accept limits of age, body, or time realistically.
EM (+): Escucho a generaciones distintas sin descalificarlas. | I listen to different generations without dismissing them.
CU (+): Me hago preguntas abiertas como un aprendiz. | I ask open questions like a learner.
CU (+): Celebro descubrimientos pequeños en paseos o charlas. | I celebrate small discoveries on walks or talks.
NO (-, inv): Me cuesta adaptarme a interfaces o herramientas nuevas. | I struggle to adapt to new interfaces or tools.
NO (-, inv): Juzgo rápido a quienes viven etapas vitales distintas a la mía. | I quickly judge people in different life stages than mine.
EM (+): Sostengo vínculos sin drama innecesario. | I sustain bonds without needless drama.
CU (+): Mantengo apertura a cambiar de hobby o proyecto. | I stay open to switching hobbies or projects.
Criterios de evaluación (mental-age)
Inversión: En ítems inv, calcular score_inv = 6 - valor.
Cálculo: Normalizar índice de madurez M (0–100, combinando PR 0.35, EM 0.35, CU 0.15 y NO_inv 0.15).
Mapeo lúdico de edad mental: 0–20 ~18–22 años | 21–40 ~23–29 | 41–60 ~30–39 | 61–80 ~40–52 | 81–100 ~53+ (con etiqueta lúdica: "no es medición clínica ni cronológica").
31. types-of-intelligence — Tipos de Inteligencia / Types of Intelligence
Estado actual: Borrador (draft)
Algoritmo: dimension_percentage
Soporte de pareja: No
Escala de respuestas (ES / EN): Likert 1–5: 1 Nada / Not at all | 2 Poco / Slightly | 3 Moderado / Moderately | 4 Alto / High | 5 Muy alto / Very high
Dimensiones / Tipos: LG (Lógico-matemática / Logical), LN (Lingüística / Linguistic), VS (Espacial-visual / Spatial), CK (Corporal-kinestésica / Kinesthetic), MU (Musical / Musical), IP (Interpersonal / Interpersonal), IA (Intrapersonal / Intrapersonal), NA (Naturalista / Naturalist)
Test corto (16 ítems — 2 por tipo)
LG (+): Resuelvo problemas con deducción, fórmulas, números o estructuras formales. | I solve problems using deduction, formulas, numbers, or formal structures.
LG (+): Detecto inconsistencias en reglas o cadenas causales con rapidez. | I spot flaws in rules or causal chains quickly.
LN (+): Redacto, explico o argumento con precisión y riqueza de matices. | I write, explain, or argue with precision and rich nuance.
LN (+): Capto juegos de palabras, ironías y estructura narrativa sin esfuerzo. | I catch wordplay, irony, and narrative structure effortlessly.
VS (+): Visualizo planos, rutas, composiciones o rotaciones mentales en 3D. | I picture floor plans, routes, layouts, or 3D rotations in my head.
VS (+): Tengo buen ojo para proporciones, color, encuadre y diseño. | I have a sharp eye for proportion, color, framing, and layout.
CK (+): Aprendo mejor haciendo con las manos, el cuerpo o herramientas reales. | I learn best by doing with my hands, body, or real tools.
CK (+): Tengo buena coordinación motora, reflejos o destreza manual. | I have strong motor coordination, reflexes, or manual dexterity.
MU (+): Reconozco ritmos, armonías, timbres o patrones sonoros con facilidad. | I recognize rhythms, harmonies, timbres, or sound patterns easily.
MU (+): Recuerdo ideas o estados de ánimo asociados a música o cadencias. | I remember ideas or moods tied to music or cadence.
IP (+): Leo bien las emociones, intenciones y dinámicas de un grupo. | I read emotions, intentions, and group dynamics well.
IP (+): Facilito acuerdos, empatía y colaboración entre personas distintas. | I ease agreements, empathy, and teamwork across diverse people.
IA (+): Conozco mis límites, motivaciones internas y patrones de autoconocimiento. | I know my limits, inner drives, and self-awareness patterns.
IA (+): Reflexiono con honestidad sobre mis propios errores y valores. | I reflect honestly on my own mistakes and values.
NA (+): Observo especies, climas, suelos, plantas o ecosistemas con detalle. | I notice species, weather, soil, plants, or ecosystems in detail.
NA (+): Clasifico elementos del entorno natural y capto cambios estacionales. | I classify natural elements and catch seasonal shifts.
Test largo (24 ítems — incluye los 16 del corto + 8 adicionales: 1 por tipo)
LG (+): Disfruto armar modelos, tablas o algoritmos para ordenar decisiones. | I enjoy building models, tables, or algorithms to structure choices.
LN (+): Traduzco o adapto sentidos entre idiomas o registros con soltura. | I translate or adapt meaning across languages or registers smoothly.
VS (+): Me oriento en mapas o espacios nuevos sin depender tanto del GPS. | I orient myself in maps or new spaces without relying heavily on GPS.
CK (+): Puedo reparar, ensamblar o calibrar objetos con precisión táctil. | I can repair, assemble, or calibrate objects with tactile precision.
MU (+): Noto desafinaciones o cambios sutiles en una mezcla o grabación. | I catch off-key notes or subtle shifts in a mix or recording.
IP (+): Adapto mi tono para que distintos perfiles se sientan seguros. | I tune my tone so different people feel safe.
IA (+): Sostengo criterio propio frente a presiones externas o modas. | I hold my own judgment against outside pressure or trends.
NA (+): Siento afinidad práctica por el cuidado del aire, agua, fauna o cultivos. | I feel practical affinity for caring for air, water, wildlife, or crops.
Criterios de evaluación (types-of-intelligence)
Cálculo: Normalizar los 8 tipos a 0–100.
Perfil: Destacar el Top 3 como inteligencias predominantes; aclarar que es un modelo orientativo de afinidades (no reemplaza pruebas cognitivas estandarizadas).
32. personality-archetype — Arquetipo de Personalidad / Personality Archetype
Estado actual: Borrador (draft)
Algoritmo: archetype_rule
Soporte de pareja: No
Escala de respuestas (ES / EN): Likert 1–5: 1 Nunca / Never | 2 Rara vez / Rarely | 3 A veces / Sometimes | 4 A menudo / Often | 5 Siempre / Always
Dimensiones / Familias: SA (Sabio / Sage), CR (Creador / Creator), GO (Gobernante / Ruler), CU (Cuidador / Caregiver), EX (Explorador / Explorer), RE (Rebelde / Outlaw)
Test corto (12 ítems — 2 por arquetipo)
SA (+): Busco verdad, comprensión profunda y evidencia antes que aplausos. | I seek truth, deep understanding, and evidence over applause.
SA (+): Me satisface aclarar conceptos complejos para que otros decidan mejor. | Clarifying complex ideas so others decide better satisfies me.
CR (+): Necesito dar forma a cosas nuevas —sistemas, obras, productos o ideas. | I need to shape new things — systems, works, products, or ideas.
CR (+): Me incomoda repetir plantillas vacías sin impronta propia. | Repeating hollow templates with no mark of my own bothers me.
GO (+): Asumo responsabilidad por el orden, la estructura y el resultado final. | I take ownership of order, structure, and the final outcome.
GO (+): Organizo recursos y criterios para que un proyecto escale con estabilidad. | I organize resources and standards so a project scales steadily.
CU (+): Protejo y sostengo a quienes están en desventaja o bajo presión. | I protect and support people who are vulnerable or under pressure.
CU (+): Mido el éxito también por el cuidado humano generado en el proceso. | I measure success by the human care built along the way too.
EX (+): Necesito horizonte abierto, movimiento, autonomía y experiencia directa. | I need open horizons, movement, autonomy, and direct experience.
EX (+): Me asfixia quedarme encerrado/a en una sola etiqueta o rutina. | Being boxed into one label or routine suffocates me.
RE (+): Rompo convenciones que considero injustas, obsoletas o hipocritas. | I break conventions I see as unfair, obsolete, or hypocritical.
RE (+): Me atrae incomodar el statu quo para abrir espacio a lo auténtico. | Shaking the status quo to make room for the real appeals to me.
Test largo (24 ítems — incluye los 12 del corto + 12 adicionales)
SA (+): Prefiero preguntar bien antes que responder rápido. | I prefer asking sharp questions over answering fast.
SA (+): Valoro la independencia intelectual sobre la pertenencia. | I value intellectual independence over belonging.
CR (+): Conecto oficios distintos para inventar soluciones propias. | I link crafts to invent my own solutions.
CR (+): Suelo ver potencial donde otros solo ven un problema. | I often see potential where others only see a problem.
GO (+): Establezco reglas claras y defiendo el marco acordado. | I set clear rules and defend the agreed frame.
GO (+): Soporto el peso de decisiones difíciles sin delegar la culpa. | I carry hard calls without shifting blame.
CU (+): Escucho sin prisa y anticipo necesidades prácticas del entorno. | I listen unhurriedly and anticipate practical needs around me.
CU (+): Construyo refugios seguros en familia, amistad o equipo. | I build safe harbors in family, friendship, or team.
EX (+): Aprendo viajando, probando o saltando a terrenos sin mapa. | I learn by traveling, testing, or stepping off the map.
EX (+): Prefiero la libertad de maniobra a un título vistoso. | I prefer room to maneuver over a shiny title.
RE (+): Digo verdades incómodas cuando el grupo prefiere callar. | I speak hard truths when the group prefers silence.
RE (+): Me siento vivo/a cuando desarmo lo que ya no sirve. | I feel alive dismantling what no longer works.
Criterios de evaluación (personality-archetype)
Cálculo: Normalizar SA, CR, GO, CU, EX y RE a 0–100.
Regla de arquetipo: El puntaje más alto define el arquetipo principal; el segundo define el arquetipo secundario (en empate <= 3 puntos, mostrar perfil dual).
33. living-with-you — ¿Qué tan difícil es convivir contigo? / How Easy Is It to Live With You?
Estado actual: Borrador (draft)
Algoritmo: weighted_trait
Soporte de pareja: Sí (comparación de hábitos domésticos, ruido y acuerdos)
Escala de respuestas (ES / EN): Likert 1–5: 1 Nunca / Never | 2 Rara vez / Rarely | 3 A veces / Sometimes | 4 A menudo / Often | 5 Casi siempre / Almost always
Dimensiones / Subescalas: OR (Orden y limpieza / Tidiness), CO (Comunicación doméstica / Household Dialogue), ES (Espacio y silencio / Space & Noise), FL (Flexibilidad / Flexibility — inverso inv al medir dificultad)
Test corto (12 ítems — 3 por dimensión, con ítems inversos inv)
OR (+): Me irrita mucho encontrar platos, ropa o superficies desordenadas por más de unas horas. | Dishes, clothes, or counters left messy for hours irritate me a lot.
OR (-, inv): Dejo cosas pendientes de ordenar si estoy cansado/a, sin generar drama. | I leave tidying for later when tired without making drama.
OR (+): Tengo criterios muy específicos sobre cómo limpiar o guardar ciertos objetos. | I have specific rules for how certain items are cleaned or stored.
CO (+): Prefiero hablar de tareas y gastos de forma directa antes que acumular molestias. | I prefer talking chores and bills through directly over bottling up annoyance.
CO (-, inv): Espero que el otro note qué falta hacer sin que yo tenga que pedirlo. | I expect the other person to notice what needs doing without asking.
CO (+): Acepto repartos flexibles según quién tenga más carga esa semana. | I accept flexible splits based on who carries more load that week.
ES (+): Necesito silencio, oscuridad o soledad estricta para dormir o descansar. | I need quiet, darkness, or strict solitude to sleep or rest.
ES (-, inv): Tolero bien ruido de fondo, visitas o movimiento en casa. | I tolerate background noise, guests, or activity at home well.
ES (+): Me altera que invadan mi escritorio, rincón o tiempos de desconexión. | Having my desk, corner, or wind-down time invaded throws me off.
FL (-, inv): Me adapto con facilidad a cambios de horario, menú o planes en el hogar. | I adapt easily to shifts in schedule, meals, or plans at home.
FL (+): Me cuesta convivir con rutinas caóticas o imprevisibles día tras día. | Living with chaotic or unpredictable routines day after day is hard for me.
FL (+): Prefiero acuerdos explícitos sobre visitas, mascotas, temperatura y horarios. | I prefer explicit agreements on guests, pets, temperature, and hours.
Test largo (20 ítems — incluye los 12 del corto + 8 adicionales)
OR (+): Reacomodo cosas que otro dejó "a su manera". | I rearrange things someone else left "their way."
CO (+): Negocio mejoras en la convivencia sin culpar ni atacar. | I negotiate home upgrades without blaming or attacking.
ES (+): Necesito un margen de transición al llegar de trabajar antes de conversar. | I need a transition buffer after work before talking.
FL (-, inv): Puedo ceder en estética o decoración para que el hogar sea de ambos. | I can yield on decor or style so the home feels shared.
OR (+): Me cuesta tolerar olores persistentes o baños descuidados. | Lingering odors or messy bathrooms are tough for me to tolerate.
CO (+): Reviso acuerdos de convivencia cuando cambia el trabajo o la economía. | I revisit home agreements when work or finances shift.
ES (+): Me agota tener visitas frecuentes entre semana. | Frequent weekday guests drain me.
FL (+): Si no hay mínimo de previsibilidad, pierdo paz mental en casa. | Without a baseline of predictability, I lose peace of mind at home.
Criterios de evaluación (living-with-you)
Inversión: Aplicar score_inv = 6 - valor en ítems inv.
Índice de exigencia/dificultad de convivencia: Promedio ponderado de OR (0.25), ES (0.25), FL (0.25) y CO_inv (0.25, donde baja comunicación sube la fricción).
Bandas orientativas: 0–34 Convivencia muy adaptable | 35–64 Exigencia moderada (acuerdos claros) | 65–100 Alta exigencia / Alta fricción potencial (requiere negociación explícita).
Modo pareja: Comparar diferencias por dimensión (|A - B|); los mayores deltas marcan los puntos exactos del contrato de convivencia.
34. red-and-green-flags — Banderas Rojas y Verdes / Red & Green Flags
Estado actual: Borrador (draft)
Algoritmo: dimension_percentage
Soporte de pareja: Sí (comparación de señales de alerta y señales de salud vincular)
Escala de respuestas (ES / EN): Likert 1–5: 1 Nunca / Never | 2 Rara vez / Rarely | 3 A veces / Sometimes | 4 A menudo / Often | 5 Siempre / Always
Dimensiones / Ejes: GF (Banderas verdes / Green Flags — salud, coherencia y cuidado), RF (Banderas rojas / Red Flags — control, evasión y desgaste)
Test corto (12 ítems — 6 GF, 6 RF)
GF (+): Se respeta un "no" o un límite sin castigos, silencios ni chantaje. | A "no" or boundary is respected without punishment, silence, or guilt.
GF (+): Hay coherencia entre lo que se promete y lo que se sostiene en el tiempo. | Promises match what is actually sustained over time.
GF (+): Se puede hablar de errores propios con disculpas concretas y cambios reales. | Own mistakes can be discussed with concrete apologies and real shifts.
GF (+): Se celebra la autonomía, amistades y logros individuales del otro. | The other person's autonomy, friendships, and wins are celebrated.
GF (+): Los desacuerdos buscan resolver el problema, no humillar ni ganar. | Disagreements aim to solve the issue, not humiliate or win.
GF (+): Existe transparencia básica en tiempos, planes y vínculos relevantes. | Basic transparency exists around time, plans, and key ties.
RF (+): Se minimizan tus sentimientos con frases como "exageras" o "no es para tanto". | Your feelings get dismissed with lines like "you're overreacting."
RF (+): Hay cambios bruscos de cariño a frialdad para mantenerte en alerta. | Abrupt swings from warmth to coldness keep you on edge.
RF (+): Se exige control o acceso a tus espacios, redes o decisiones. | Control or access to your spaces, accounts, or choices is demanded.
RF (+): Cualquier reclamo legítimo termina convertido en culpa hacia vos. | Any fair concern turns into guilt aimed back at you.
RF (+): Se rompe la palabra repetidamente y se pide perdón vacío sin conducta nueva. | Word is broken repeatedly with hollow apologies and no change.
RF (+): Sientes miedo, desgaste o pérdida de criterio propio tras convivir o hablar. | You feel fear, weariness, or lost judgment after talking or spending time.
Test largo (24 ítems — incluye los 12 del corto + 12 adicionales: 6 GF, 6 RF)
GF (+): Se piden pausas saludables en discusiones y se retoma el tema acordado. | Healthy breaks are taken in fights and the agreed topic is resumed.
GF (+): Se asume responsabilidad financiera y logística de forma equilibrada. | Financial and logistical responsibilities are shared fairly.
GF (+): Se escucha sin interrumpir cuando el otro está en un mal día. | There is unhurried listening when the other has a rough day.
GF (+): Hay humor, ternura y respeto incluso en rutinas exigentes. | Humor, tenderness, and respect remain in demanding routines.
GF (+): Se protege la privacidad del vínculo frente a terceros. | The bond's privacy is protected from outside drama.
GF (+): Se negocian cambios vitales con anticipación y empatía. | Big life changes are negotiated early and with empathy.
RF (+): Se habla mal de exparejas o entornos en términos absolutos de desprecio. | Exes or past circles are talked about with total contempt.
RF (+): Se usa el aislamiento de amistades o familia como "protección". | Cutting off friends or family is framed as "protection."
RF (+): Se castiga con burla, sarcasmo o exposición pública. | Mockery, sarcasm, or public shaming is used as punishment.
RF (+): Hay secretos financieros o contradicciones graves recurrentes. | Financial secrecy or serious contradictions keep repeating.
RF (+): Se ignora el consentimiento o los ritmos físicos del otro. | Consent or physical pace is ignored.
RF (+): Te sentís obligado/a a pedir permiso para existir o descansar. | You feel forced to ask permission just to exist or rest.
Criterios de evaluación (red-and-green-flags)
Cálculo: Normalizar GF (0–100) y RF (0–100) por separado; calcular balance_neto = GF - RF (-100 a +100).
Lectura: GF >= 70 y RF <= 25 = base saludable; RF >= 50 = alerta alta (sin importar qué tan alto sea GF, las señales de riesgo requieren revisión prioritaria).
Aviso: Cuestionario de reflexión vincular; no sustituye evaluación clínica ni redes de apoyo ante violencia.