<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Cohesive, original vector SVG illustration library for SelfDiscovery.
 * Uses strictly the platform brand palette (Indigo #6258E8, Violet #8B5CF6, Cyan #06B6D4, Highlight #C4B5FD)
 * with unique gradient IDs per render so multiple illustrations never collide in the DOM.
 */
final class Illustrations
{
    private static int $uid = 0;

    private static function nextId(string $prefix): string
    {
        self::$uid++;
        return $prefix . '_' . self::$uid;
    }

    /**
     * Hero main editorial abstract illustration: layered organic depth, glowing core,
     * prism compass, and orbital rings representing self-discovery & emotional clarity.
     */
    public static function hero(): string
    {
        $g1 = self::nextId('hg1');
        $g2 = self::nextId('hg2');
        $g3 = self::nextId('hg3');
        $g4 = self::nextId('hg4');
        $f1 = self::nextId('hf1');

        return <<<SVG
<svg class="sd-hero-svg" viewBox="0 0 540 480" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <defs>
        <radialGradient id="{$g1}" cx="50%" cy="45%" r="55%">
            <stop offset="0%" stop-color="#8B5CF6" stop-opacity="0.48"/>
            <stop offset="55%" stop-color="#6258E8" stop-opacity="0.22"/>
            <stop offset="100%" stop-color="#06B6D4" stop-opacity="0"/>
        </radialGradient>
        <linearGradient id="{$g2}" x1="15%" y1="10%" x2="85%" y2="90%">
            <stop offset="0%" stop-color="#6258E8"/>
            <stop offset="52%" stop-color="#8B5CF6"/>
            <stop offset="100%" stop-color="#06B6D4"/>
        </linearGradient>
        <linearGradient id="{$g3}" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#C4B5FD" stop-opacity="0.92"/>
            <stop offset="50%" stop-color="#8B5CF6" stop-opacity="0.55"/>
            <stop offset="100%" stop-color="#06B6D4" stop-opacity="0.85"/>
        </linearGradient>
        <linearGradient id="{$g4}" x1="0%" y1="100%" x2="100%" y2="0%">
            <stop offset="0%" stop-color="#5146D6" stop-opacity="0.88"/>
            <stop offset="100%" stop-color="#06B6D4" stop-opacity="0.72"/>
        </linearGradient>
        <filter id="{$f1}" x="-20%" y="-20%" width="140%" height="140%">
            <feGaussianBlur stdDeviation="16"/>
        </filter>
    </defs>

    <!-- Soft ambient aura -->
    <circle cx="275" cy="235" r="210" fill="url(#{$g1})"/>

    <!-- Organic backdrop blob -->
    <path class="sd-float-slow" d="M132 152C176 76 286 58 364 102C442 146 470 250 426 332C382 414 268 438 182 394C96 350 88 228 132 152Z"
          fill="url(#{$g2})" fill-opacity="0.14" stroke="url(#{$g3})" stroke-opacity="0.35" stroke-width="1.5"/>

    <!-- Orbital rings -->
    <ellipse cx="272" cy="240" rx="188" ry="82" transform="rotate(-24 272 240)"
             stroke="url(#{$g3})" stroke-opacity="0.42" stroke-width="1.4" stroke-dasharray="5 6"/>
    <ellipse cx="272" cy="240" rx="156" ry="156"
             stroke="url(#{$g2})" stroke-opacity="0.22" stroke-width="1.2"/>
    <ellipse cx="272" cy="240" rx="112" ry="112"
             stroke="url(#{$g3})" stroke-opacity="0.32" stroke-width="1.2"/>

    <!-- Blurred 3D depth shadow behind central crystal -->
    <circle cx="272" cy="246" r="76" fill="#6258E8" fill-opacity="0.34" filter="url(#{$f1})"/>

    <!-- Central layered 3D-feel self-discovery prism / compass -->
    <g class="sd-float-mid">
        <!-- Back organic petal -->
        <path d="M272 114C318 158 346 202 346 244C346 296 312 338 272 362C232 338 198 296 198 244C198 202 226 158 272 114Z"
              fill="url(#{$g4})" fill-opacity="0.45"/>
        <!-- Faceted diamond core -->
        <polygon points="272,124 358,240 272,356 186,240" fill="url(#{$g2})" fill-opacity="0.88" stroke="#FFFFFF" stroke-opacity="0.45" stroke-width="1.5"/>
        <!-- Left highlight facet -->
        <polygon points="272,124 272,240 186,240" fill="#FFFFFF" fill-opacity="0.22"/>
        <!-- Right cyan reflection facet -->
        <polygon points="272,240 358,240 272,356" fill="#06B6D4" fill-opacity="0.34"/>
        <!-- Inner luminous core -->
        <circle cx="272" cy="240" r="34" fill="#FFFFFF" fill-opacity="0.22" stroke="#FFFFFF" stroke-opacity="0.65" stroke-width="1.5"/>
        <circle cx="272" cy="240" r="14" fill="#FFFFFF" fill-opacity="0.92"/>
        <!-- Cardinal spark lines -->
        <path d="M272 182V198M272 282V298M214 240H230M314 240H330" stroke="#FFFFFF" stroke-opacity="0.72" stroke-width="2" stroke-linecap="round"/>
    </g>

    <!-- Secondary floating 3D spheres / nodes -->
    <g class="sd-float-fast">
        <circle cx="136" cy="144" r="20" fill="url(#{$g2})" fill-opacity="0.9"/>
        <circle cx="130" cy="138" r="6" fill="#FFFFFF" fill-opacity="0.55"/>
    </g>
    <g class="sd-float-slow">
        <circle cx="416" cy="158" r="14" fill="#06B6D4" fill-opacity="0.88"/>
        <circle cx="412" cy="154" r="4" fill="#FFFFFF" fill-opacity="0.65"/>
    </g>
    <g class="sd-float-mid">
        <circle cx="404" cy="340" r="24" fill="url(#{$g3})" fill-opacity="0.78" stroke="#FFFFFF" stroke-opacity="0.4" stroke-width="1.2"/>
        <circle cx="397" cy="333" r="6" fill="#FFFFFF" fill-opacity="0.55"/>
    </g>
    <g class="sd-float-fast">
        <circle cx="148" cy="346" r="10" fill="#C4B5FD" fill-opacity="0.92"/>
    </g>

    <!-- Subtle constellation dots -->
    <circle cx="204" cy="96" r="3.5" fill="#C4B5FD"/>
    <circle cx="348" cy="94" r="3" fill="#06B6D4"/>
    <circle cx="448" cy="252" r="4" fill="#8B5CF6"/>
    <circle cx="96" cy="252" r="3.5" fill="#06B6D4"/>
    <circle cx="298" cy="404" r="3.5" fill="#C4B5FD"/>
</svg>
SVG;
    }

    /**
     * Bespoke cohesive category & assessment card artwork.
     * Categories: personality, love_relationships, work_career, psychology_wellbeing, entertainment
     */
    public static function category(string $code, string $sizeClass = ''): string
    {
        $g1 = self::nextId('cg1');
        $g2 = self::nextId('cg2');
        $cls = trim('sd-cat-svg ' . $sizeClass);

        return match ($code) {
            'love_relationships' => <<<SVG
<svg class="{$cls}" viewBox="0 0 220 140" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <defs>
        <linearGradient id="{$g1}" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#8B5CF6"/>
            <stop offset="100%" stop-color="#EC4899" stop-opacity="0.85"/>
        </linearGradient>
        <linearGradient id="{$g2}" x1="0%" y1="100%" x2="100%" y2="0%">
            <stop offset="0%" stop-color="#6258E8" stop-opacity="0.78"/>
            <stop offset="100%" stop-color="#C4B5FD" stop-opacity="0.9"/>
        </linearGradient>
    </defs>
    <circle cx="86" cy="72" r="44" fill="url(#{$g2})" fill-opacity="0.34" stroke="url(#{$g2})" stroke-width="1.4"/>
    <circle cx="134" cy="72" r="44" fill="url(#{$g1})" fill-opacity="0.34" stroke="url(#{$g1})" stroke-width="1.4"/>
    <path d="M110 98C110 98 84 81 84 63C84 54 91 48 99 48C104 48 108 51 110 55C112 51 116 48 121 48C129 48 136 54 136 63C136 81 110 98 110 98Z"
          fill="url(#{$g1})" fill-opacity="0.92" stroke="#FFFFFF" stroke-opacity="0.55" stroke-width="1.4"/>
    <circle cx="52" cy="36" r="5" fill="#C4B5FD"/>
    <circle cx="176" cy="102" r="6" fill="#8B5CF6" fill-opacity="0.7"/>
    <path d="M40 106C62 92 84 114 110 108C136 102 158 118 184 106" stroke="#C4B5FD" stroke-opacity="0.5" stroke-width="1.3" stroke-linecap="round"/>
</svg>
SVG,
            'work_career' => <<<SVG
<svg class="{$cls}" viewBox="0 0 220 140" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <defs>
        <linearGradient id="{$g1}" x1="0%" y1="100%" x2="100%" y2="0%">
            <stop offset="0%" stop-color="#5146D6"/>
            <stop offset="100%" stop-color="#06B6D4"/>
        </linearGradient>
        <linearGradient id="{$g2}" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#06B6D4" stop-opacity="0.9"/>
            <stop offset="100%" stop-color="#C4B5FD" stop-opacity="0.45"/>
        </linearGradient>
    </defs>
    <!-- Ascending geometric blocks -->
    <rect x="46" y="84" width="28" height="32" rx="8" fill="url(#{$g1})" fill-opacity="0.38" stroke="#06B6D4" stroke-opacity="0.5"/>
    <rect x="82" y="64" width="28" height="52" rx="8" fill="url(#{$g1})" fill-opacity="0.62" stroke="#06B6D4" stroke-opacity="0.6"/>
    <rect x="118" y="42" width="28" height="74" rx="8" fill="url(#{$g1})" fill-opacity="0.92" stroke="#FFFFFF" stroke-opacity="0.45"/>
    <!-- Direction compass star -->
    <g transform="translate(164 42)">
        <circle cx="0" cy="0" r="20" fill="url(#{$g2})" fill-opacity="0.32" stroke="#06B6D4" stroke-opacity="0.65" stroke-width="1.3"/>
        <path d="M0 -13L4 -4L13 0L4 4L0 13L-4 4L-13 0L-4 -4Z" fill="#06B6D4"/>
    </g>
    <path d="M46 72L96 48L132 28" stroke="#C4B5FD" stroke-width="1.6" stroke-dasharray="4 4" stroke-linecap="round"/>
</svg>
SVG,
            'psychology_wellbeing' => <<<SVG
<svg class="{$cls}" viewBox="0 0 220 140" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <defs>
        <linearGradient id="{$g1}" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#06B6D4"/>
            <stop offset="100%" stop-color="#16A36A"/>
        </linearGradient>
        <linearGradient id="{$g2}" x1="0%" y1="100%" x2="100%" y2="0%">
            <stop offset="0%" stop-color="#6258E8" stop-opacity="0.72"/>
            <stop offset="100%" stop-color="#06B6D4" stop-opacity="0.85"/>
        </linearGradient>
    </defs>
    <!-- Equilibrium ripple waves -->
    <path d="M26 88C54 60 82 110 110 82C138 54 166 104 194 76" stroke="url(#{$g1})" stroke-width="2.4" stroke-linecap="round" stroke-opacity="0.85"/>
    <path d="M26 102C54 78 82 120 110 96C138 72 166 114 194 90" stroke="url(#{$g2})" stroke-width="1.4" stroke-linecap="round" stroke-opacity="0.5"/>
    <!-- Balanced lotus / calm orb -->
    <path d="M110 24C126 42 134 58 134 72C134 86 123 96 110 96C97 96 86 86 86 72C86 58 94 42 110 24Z"
          fill="url(#{$g1})" fill-opacity="0.82" stroke="#FFFFFF" stroke-opacity="0.5" stroke-width="1.3"/>
    <path d="M84 46C96 52 104 66 104 82C90 82 78 72 74 58C72 51 77 44 84 46Z" fill="url(#{$g2})" fill-opacity="0.42"/>
    <path d="M136 46C124 52 116 66 116 82C130 82 142 72 146 58C148 51 143 44 136 46Z" fill="url(#{$g2})" fill-opacity="0.42"/>
    <circle cx="110" cy="68" r="7" fill="#FFFFFF" fill-opacity="0.9"/>
</svg>
SVG,
            'entertainment' => <<<SVG
<svg class="{$cls}" viewBox="0 0 220 140" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <defs>
        <linearGradient id="{$g1}" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#8B5CF6"/>
            <stop offset="55%" stop-color="#D99022" stop-opacity="0.88"/>
            <stop offset="100%" stop-color="#06B6D4"/>
        </linearGradient>
        <linearGradient id="{$g2}" x1="0%" y1="100%" x2="100%" y2="0%">
            <stop offset="0%" stop-color="#6258E8"/>
            <stop offset="100%" stop-color="#C4B5FD"/>
        </linearGradient>
    </defs>
    <!-- Playful geometric polyhedron & sparks -->
    <polygon points="110,20 156,48 148,104 72,104 64,48" fill="url(#{$g1})" fill-opacity="0.24" stroke="url(#{$g1})" stroke-width="1.5"/>
    <polygon points="110,34 142,68 110,104 78,68" fill="url(#{$g2})" fill-opacity="0.86" stroke="#FFFFFF" stroke-opacity="0.5" stroke-width="1.3"/>
    <polygon points="110,34 110,68 78,68" fill="#FFFFFF" fill-opacity="0.24"/>
    <path d="M168 30L171 39L180 42L171 45L168 54L165 45L156 42L165 39Z" fill="#06B6D4"/>
    <path d="M52 86L54 92L60 94L54 96L52 102L50 96L44 94L50 92Z" fill="#C4B5FD"/>
    <circle cx="164" cy="96" r="7" fill="#D99022" fill-opacity="0.75"/>
</svg>
SVG,
            default => <<<SVG
<svg class="{$cls}" viewBox="0 0 220 140" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <defs>
        <linearGradient id="{$g1}" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#6258E8"/>
            <stop offset="60%" stop-color="#8B5CF6"/>
            <stop offset="100%" stop-color="#06B6D4"/>
        </linearGradient>
        <linearGradient id="{$g2}" x1="0%" y1="100%" x2="100%" y2="0%">
            <stop offset="0%" stop-color="#C4B5FD" stop-opacity="0.9"/>
            <stop offset="100%" stop-color="#06B6D4" stop-opacity="0.8"/>
        </linearGradient>
    </defs>
    <!-- Concentric personality prism & mirror rings -->
    <circle cx="110" cy="70" r="50" stroke="url(#{$g1})" stroke-opacity="0.32" stroke-width="1.4" stroke-dasharray="4 5"/>
    <circle cx="110" cy="70" r="34" fill="url(#{$g1})" fill-opacity="0.22" stroke="url(#{$g2})" stroke-width="1.4"/>
    <polygon points="110,24 146,70 110,116 74,70" fill="url(#{$g1})" fill-opacity="0.88" stroke="#FFFFFF" stroke-opacity="0.5" stroke-width="1.3"/>
    <polygon points="110,24 110,70 74,70" fill="#FFFFFF" fill-opacity="0.24"/>
    <circle cx="110" cy="70" r="10" fill="#FFFFFF" fill-opacity="0.92"/>
    <circle cx="52" cy="48" r="6" fill="#06B6D4" fill-opacity="0.8"/>
    <circle cx="168" cy="92" r="7" fill="#C4B5FD" fill-opacity="0.85"/>
</svg>
SVG,
        };
    }

    /**
     * Bespoke illustrations for the 3-step "How It Works" section.
     */
    public static function step(int $number): string
    {
        $g1 = self::nextId('sg1');
        $g2 = self::nextId('sg2');

        return match ($number) {
            1 => <<<SVG
<svg class="sd-step-svg" viewBox="0 0 180 128" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <defs>
        <linearGradient id="{$g1}" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#6258E8"/>
            <stop offset="100%" stop-color="#8B5CF6"/>
        </linearGradient>
        <linearGradient id="{$g2}" x1="0%" y1="100%" x2="100%" y2="0%">
            <stop offset="0%" stop-color="#06B6D4"/>
            <stop offset="100%" stop-color="#C4B5FD"/>
        </linearGradient>
    </defs>
    <!-- Stacked selection cards with glowing chosen card -->
    <rect x="26" y="34" width="66" height="72" rx="12" fill="url(#{$g1})" fill-opacity="0.16" stroke="url(#{$g1})" stroke-opacity="0.45" stroke-width="1.3"/>
    <rect x="88" y="34" width="66" height="72" rx="12" fill="url(#{$g2})" fill-opacity="0.16" stroke="url(#{$g2})" stroke-opacity="0.45" stroke-width="1.3"/>
    <rect x="54" y="18" width="72" height="84" rx="14" fill="url(#{$g1})" fill-opacity="0.9" stroke="#FFFFFF" stroke-opacity="0.55" stroke-width="1.5"/>
    <circle cx="90" cy="48" r="14" fill="#FFFFFF" fill-opacity="0.22"/>
    <path d="M84 48L88.5 52.5L97 43.5" stroke="#FFFFFF" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
    <rect x="70" y="72" width="40" height="5" rx="2.5" fill="#FFFFFF" fill-opacity="0.8"/>
    <rect x="76" y="82" width="28" height="4" rx="2" fill="#FFFFFF" fill-opacity="0.45"/>
</svg>
SVG,
            2 => <<<SVG
<svg class="sd-step-svg" viewBox="0 0 180 128" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <defs>
        <linearGradient id="{$g1}" x1="0%" y1="0%" x2="100%" y2="0%">
            <stop offset="0%" stop-color="#6258E8"/>
            <stop offset="55%" stop-color="#8B5CF6"/>
            <stop offset="100%" stop-color="#06B6D4"/>
        </linearGradient>
    </defs>
    <!-- Rhythmic focus wave & interactive progress pill -->
    <rect x="24" y="24" width="132" height="22" rx="11" fill="url(#{$g1})" fill-opacity="0.16" stroke="url(#{$g1})" stroke-opacity="0.4" stroke-width="1.2"/>
    <rect x="28" y="28" width="84" height="14" rx="7" fill="url(#{$g1})"/>
    <rect x="24" y="58" width="132" height="24" rx="10" fill="url(#{$g1})" fill-opacity="0.85" stroke="#FFFFFF" stroke-opacity="0.45" stroke-width="1.2"/>
    <circle cx="40" cy="70" r="5" fill="#FFFFFF"/>
    <rect x="54" y="67.5" width="72" height="5" rx="2.5" fill="#FFFFFF" fill-opacity="0.85"/>
    <rect x="24" y="90" width="132" height="22" rx="10" fill="url(#{$g1})" fill-opacity="0.14" stroke="url(#{$g1})" stroke-opacity="0.35" stroke-width="1.2"/>
    <circle cx="40" cy="101" r="4.5" stroke="#8B5CF6" stroke-width="1.5"/>
    <rect x="54" y="99" width="56" height="4.5" rx="2.2" fill="#8B5CF6" fill-opacity="0.45"/>
</svg>
SVG,
            default => <<<SVG
<svg class="sd-step-svg" viewBox="0 0 180 128" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <defs>
        <linearGradient id="{$g1}" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#6258E8"/>
            <stop offset="55%" stop-color="#8B5CF6"/>
            <stop offset="100%" stop-color="#06B6D4"/>
        </linearGradient>
    </defs>
    <!-- Blooming insight chart & radiant arcs -->
    <circle cx="90" cy="64" r="46" stroke="url(#{$g1})" stroke-opacity="0.22" stroke-width="10"/>
    <circle cx="90" cy="64" r="46" stroke="url(#{$g1})" stroke-width="10" stroke-linecap="round" stroke-dasharray="198 290" transform="rotate(-90 90 64)"/>
    <circle cx="90" cy="64" r="28" fill="url(#{$g1})" fill-opacity="0.18" stroke="url(#{$g1})" stroke-opacity="0.5" stroke-width="1.3"/>
    <path d="M90 46L95 59L108 64L95 69L90 82L85 69L72 64L85 59Z" fill="url(#{$g1})"/>
    <circle cx="148" cy="30" r="5" fill="#06B6D4"/>
    <circle cx="34" cy="96" r="4" fill="#C4B5FD"/>
</svg>
SVG,
        };
    }

    /**
     * Privacy & permanent ownership crystal shield illustration for the Trust section.
     */
    public static function trustShield(): string
    {
        $g1 = self::nextId('tg1');
        $g2 = self::nextId('tg2');

        return <<<SVG
<svg class="sd-trust-svg" viewBox="0 0 220 180" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <defs>
        <linearGradient id="{$g1}" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#6258E8"/>
            <stop offset="55%" stop-color="#8B5CF6"/>
            <stop offset="100%" stop-color="#06B6D4"/>
        </linearGradient>
        <linearGradient id="{$g2}" x1="0%" y1="100%" x2="100%" y2="0%">
            <stop offset="0%" stop-color="#16A36A" stop-opacity="0.85"/>
            <stop offset="100%" stop-color="#06B6D4" stop-opacity="0.85"/>
        </linearGradient>
    </defs>
    <circle cx="110" cy="90" r="72" fill="url(#{$g1})" fill-opacity="0.12"/>
    <circle cx="110" cy="90" r="54" stroke="url(#{$g1})" stroke-opacity="0.32" stroke-width="1.3" stroke-dasharray="4 5"/>
    <path d="M110 26L158 46V88C158 122 137 146 110 158C83 146 62 122 62 88V46L110 26Z"
          fill="url(#{$g1})" fill-opacity="0.88" stroke="#FFFFFF" stroke-opacity="0.55" stroke-width="1.6"/>
    <path d="M110 26V158C83 146 62 122 62 88V46L110 26Z" fill="#FFFFFF" fill-opacity="0.14"/>
    <circle cx="110" cy="88" r="22" fill="#FFFFFF" fill-opacity="0.18"/>
    <path d="M100 88L107 95L122 80" stroke="#FFFFFF" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
    <circle cx="174" cy="54" r="7" fill="url(#{$g2})"/>
    <circle cx="44" cy="126" r="5" fill="#C4B5FD"/>
</svg>
SVG;
    }
}

