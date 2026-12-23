<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\I18n;
use App\Core\Security;

$app  = App::getInstance();
$lang = I18n::getInstance()->lang();
$isEs = $lang === 'es';
$stem = $isEs ? (string)($variant['stem_es'] ?? '') : (string)($variant['stem_en'] ?? '');

$bootPayload = [
    'attemptUuid'       => (string)$attempt['attempt_uuid'],
    'csrf'              => Security::csrfToken(),
    'lang'              => $lang,
    'stem'              => $stem,
    'interstitialEvery' => (int)($variant['interstitial_every'] ?? 0),
    'initialIndex'      => (int)($attempt['current_question_index'] ?? 0),
    'questions'         => $questions,
    'answers'           => $answersMap,
    'inviteToken'       => (string)($inviteToken ?? ''),
    'endpoints'         => [
        'answer'   => $app->url('/api/v1/attempts/answer'),
        'complete' => $app->url('/api/v1/attempts/complete'),
    ],
    'labels' => [
        'questionOf'   => $isEs ? 'Pregunta :cur de :tot' : 'Question :cur of :tot',
        'prev'         => $isEs ? 'Anterior' : 'Back',
        'next'         => $isEs ? 'Siguiente' : 'Next',
        'finish'       => $isEs ? 'Ver Mi Resultado Gratis' : 'See My Free Result',
        'calculating'  => $isEs ? 'Calculando tu perfil...' : 'Calculating your profile...',
        'keepGoing'    => $isEs ? '¡Vas muy bien!' : 'You are doing great!',
        'continueBtn'  => $isEs ? 'Continuar →' : 'Continue →',
        'answeredProg' => $isEs ? 'Llevas :done preguntas respondidas, te faltan :left.' : 'You have answered :done questions, :left to go.',
        'requiredMsg'  => $isEs ? 'Selecciona una respuesta para continuar.' : 'Please select an answer to continue.',
        'cheer25'      => $isEs ? '¡Excelente! Llevas el 25% completado. ¡Sigue así!' : 'Awesome! You are 25% done. Keep going!',
        'cheer50'      => $isEs ? '¡Ya vas por la mitad! Lo estás haciendo genial.' : 'Halfway there! You are doing great.',
        'cheer75'      => $isEs ? '¡Casi listo! Solo queda el último tramo.' : 'Almost done! Just the final stretch.',
    ],
];
?>
<section class="section eval-section">
    <div class="container eval-container">
        <div class="card eval-card" id="quiz-runner-root">
            <p class="text-center text-muted"><?php echo $isEs ? 'Cargando evaluación...' : 'Loading assessment...'; ?></p>
        </div>
    </div>
</section>

<script id="quiz-boot-data" type="application/json"><?php echo json_encode($bootPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); ?></script>
<script src="<?php echo Security::e($app->asset('js/quiz-runner.js')); ?>" defer></script>

