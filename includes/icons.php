<?php
/**
 * Pustaka Ikon SVG KAI & UI SIGAP (Razor-sharp, zero external dependency)
 */

function kai_logo_svg(int $height = 24): string
{
    $width = (int)round($height * 2.35);
    return <<<SVG
<svg width="{$width}" height="{$height}" viewBox="0 0 118 50" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="Logo KAI">
  <!-- Huruf K (KAI Navy) -->
  <path d="M8 6H23V21.5L36.5 6H53.5L35.2 24.8L52.5 44H35.5L23 28.8V44H8V6Z" transform="skewX(-10)" fill="#1E2B7B"/>
  <!-- Huruf A (KAI Orange) dengan potongan swoosh -->
  <path d="M58.5 6H74.5L88 44H73.2L70.6 35.8H59.4L56.8 44H42.5L58.5 6ZM62.2 25.5H68.8L65.5 14.5L62.2 25.5Z" transform="skewX(-10)" fill="#F15A22"/>
  <!-- Huruf I (KAI Navy) -->
  <path d="M92.5 6H107.5V44H92.5V6Z" transform="skewX(-10)" fill="#1E2B7B"/>
  <!-- Swoosh Putih Diagonal Memotong A dan I -->
  <path d="M35 42C56 29 79 20 109 14C81 24 58 34 39 45.5L35 42Z" fill="#FFFFFF"/>
  <path d="M37 43C57 31 80 21.5 109 15" stroke="#F15A22" stroke-width="1.4" stroke-linecap="round"/>
</svg>
SVG;
}

function ui_icon(string $name, string $class = 'icon-svg'): string
{
    $attrs = 'class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';
    switch ($name) {
        case 'home':
            return "<svg {$attrs}><path d=\"M3 9.5 12 3l9 6.5V20a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 20V9.5Z\"/><path d=\"M9 21.5V13h6v8.5\"/></svg>";
        case 'plus':
            return "<svg {$attrs}><path d=\"M12 5v14M5 12h14\"/></svg>";
        case 'plus-circle':
            return "<svg {$attrs}><circle cx=\"12\" cy=\"12\" r=\"9\"/><path d=\"M12 8v8M8 12h8\"/></svg>";
        case 'ticket':
        case 'doc':
            return "<svg {$attrs}><rect x=\"5\" y=\"3\" width=\"14\" height=\"18\" rx=\"2.5\"/><path d=\"M9 8h6M9 12h6M9 16h4\"/></svg>";
        case 'history':
            return "<svg {$attrs}><path d=\"M3 12a9 9 0 1 0 3-6.7L3 8\"/><path d=\"M3 3v5h5\"/><path d=\"M12 7v5l3 2\"/></svg>";
        case 'download':
        case 'import':
            return "<svg {$attrs}><path d=\"M12 3v12\"/><path d=\"m7 10 5 5 5-5\"/><path d=\"M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2\"/></svg>";
        case 'monitor':
            return "<svg {$attrs}><rect x=\"3\" y=\"4\" width=\"18\" height=\"12\" rx=\"2\"/><path d=\"M8 20h8M12 16v4\"/></svg>";
        case 'app':
            return "<svg {$attrs}><rect x=\"3\" y=\"4\" width=\"18\" height=\"16\" rx=\"2\"/><path d=\"M3 9h18\"/><circle cx=\"7\" cy=\"6.5\" r=\"0.8\" fill=\"currentColor\"/><circle cx=\"10\" cy=\"6.5\" r=\"0.8\" fill=\"currentColor\"/></svg>";
        case 'network':
            return "<svg {$attrs}><rect x=\"9\" y=\"3\" width=\"6\" height=\"5\" rx=\"1\"/><rect x=\"3\" y=\"16\" width=\"6\" height=\"5\" rx=\"1\"/><rect x=\"15\" y=\"16\" width=\"6\" height=\"5\" rx=\"1\"/><path d=\"M12 8v4M6 16v-2a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v2\"/></svg>";
        case 'printer':
            return "<svg {$attrs}><path d=\"M6 9V3h12v6\"/><rect x=\"4\" y=\"9\" width=\"16\" height=\"8\" rx=\"2\"/><path d=\"M6 14h12v7H6z\" fill=\"none\"/></svg>";
        case 'mail':
            return "<svg {$attrs}><rect x=\"3\" y=\"5\" width=\"18\" height=\"14\" rx=\"2\"/><path d=\"m4 7 8 6 8-6\"/></svg>";
        case 'user':
            return "<svg {$attrs}><circle cx=\"12\" cy=\"8\" r=\"4\"/><path d=\"M5 20a7 7 0 0 1 14 0\"/></svg>";
        case 'guide':
        case 'book':
            return "<svg {$attrs}><rect x=\"4\" y=\"3\" width=\"16\" height=\"18\" rx=\"2\"/><path d=\"M8 8h8M8 12h8M8 16h5\"/></svg>";
        case 'megaphone':
            return "<svg {$attrs}><path d=\"m3 11 14-5v12L3 13v-2Z\"/><path d=\"M7.5 14.5 9 20h2l-1-5\"/></svg>";
        case 'search':
            return "<svg {$attrs}><circle cx=\"11\" cy=\"11\" r=\"7\"/><path d=\"m20 20-3.5-3.5\"/></svg>";
        case 'bell':
            return "<svg {$attrs}><path d=\"M18 8a6 6 0 1 0-12 0c0 7-3 8-3 8h18s-3-1-3-8\"/><path d=\"M13.7 20a2 2 0 0 1-3.4 0\"/></svg>";
        case 'chevron-down':
            return "<svg {$attrs}><path d=\"m6 9 6 6 6-6\"/></svg>";
        case 'chevron-right':
            return "<svg {$attrs}><path d=\"m9 6 6 6-6 6\"/></svg>";
        case 'shield-check':
            return "<svg {$attrs}><path d=\"M12 3 4 6v6c0 5 3.4 8.5 8 10 4.6-1.5 8-5 8-10V6l-8-3Z\"/><path d=\"m9 12 2 2 4-4\"/></svg>";
        case 'lightbulb':
            return "<svg {$attrs}><path d=\"M9 18h6M10 21h4M12 3a6 6 0 0 0-3.5 10.9c.7.6 1 1.3 1 2.1h5c0-.8.3-1.5 1-2.1A6 6 0 0 0 12 3Z\"/></svg>";
        case 'headset':
            return "<svg {$attrs}><path d=\"M4 13a8 8 0 0 1 16 0\"/><rect x=\"2\" y=\"13\" width=\"4\" height=\"6\" rx=\"1.5\"/><rect x=\"18\" y=\"13\" width=\"4\" height=\"6\" rx=\"1.5\"/><path d=\"M18 19a4 4 0 0 1-4 4h-2\"/></svg>";
        case 'clock':
            return "<svg {$attrs}><circle cx=\"12\" cy=\"12\" r=\"9\"/><path d=\"M12 7v5l3 2\"/></svg>";
        case 'wrench':
            return "<svg {$attrs}><path d=\"M14.7 6.3a4.5 4.5 0 0 0-6.2 6.2L3 18l3 3 5.5-5.5a4.5 4.5 0 0 0 6.2-6.2l-2.6 2.6-2.1-2.1 2.6-2.6Z\"/></svg>";
        case 'check-circle':
            return "<svg {$attrs}><circle cx=\"12\" cy=\"12\" r=\"9\"/><path d=\"m9 12 2 2 4-4\"/></svg>";
        case 'calendar':
            return "<svg {$attrs}><rect x=\"3\" y=\"5\" width=\"18\" height=\"16\" rx=\"2\"/><path d=\"M16 3v4M8 3v4M3 10h18\"/></svg>";
        case 'info':
            return "<svg {$attrs}><circle cx=\"12\" cy=\"12\" r=\"9\"/><path d=\"M12 16v-4M12 8h.01\"/></svg>";
        case 'chart-bar':
            return "<svg {$attrs}><path d=\"M4 20V10M10 20V4M16 20v-7M22 20H2\"/></svg>";
        case 'pie-chart':
            return "<svg {$attrs}><path d=\"M21 12A9 9 0 1 1 12 3v9h9Z\"/><path d=\"M15 3.5A9 9 0 0 1 20.5 9H15V3.5Z\"/></svg>";
        case 'upload':
            return "<svg {$attrs}><path d=\"M12 16V4\"/><path d=\"m7 9 5-5 5 5\"/><path d=\"M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2\"/></svg>";
        case 'paperclip':
            return "<svg {$attrs}><path d=\"m21.4 11.1-9.2 9.2a5 5 0 0 1-7.1-7.1l9.2-9.2a3.3 3.3 0 1 1 4.7 4.7l-9.2 9.2a1.7 1.7 0 0 1-2.4-2.4l8.5-8.5\"/></svg>";
        case 'send':
            return "<svg {$attrs}><path d=\"M22 2 11 13\"/><path d=\"m22 2-7 20-4-9-9-4 20-7Z\"/></svg>";
        case 'edit':
            return "<svg {$attrs}><path d=\"M12 20h9\"/><path d=\"M16.5 3.5a2.1 2.1 0 1 1 3 3L7 19l-4 1 1-4 12.5-12.5Z\"/></svg>";
        case 'pdf':
            return "<svg {$attrs}><path d=\"M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z\"/><path d=\"M14 2v6h6\"/><path d=\"M9 15h6M9 11h3\"/></svg>";
        case 'excel':
            return "<svg {$attrs}><rect x=\"4\" y=\"3\" width=\"16\" height=\"18\" rx=\"2\"/><path d=\"M8 9h8M8 13h8M8 17h5M12 9v8\"/></svg>";
        case 'chat':
            return "<svg {$attrs}><path d=\"M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z\"/></svg>";
        case 'pin':
        case 'station':
            return "<svg {$attrs}><path d=\"M12 22s7-5.5 7-12a7 7 0 1 0-14 0c0 6.5 7 12 7 12Z\"/><circle cx=\"12\" cy=\"10\" r=\"2.5\"/></svg>";
        case 'tag':
            return "<svg {$attrs}><path d=\"M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8Z\"/><circle cx=\"7.5\" cy=\"7.5\" r=\"1.2\" fill=\"currentColor\"/></svg>";
        case 'lock':
            return "<svg {$attrs}><rect x=\"4\" y=\"11\" width=\"16\" height=\"10\" rx=\"2\"/><path d=\"M8 11V7a4 4 0 0 1 8 0v4\"/></svg>";
        case 'eye':
            return "<svg {$attrs}><path d=\"M2 12s3.8-7 10-7 10 7 10 7-3.8 7-10 7-10-7-10-7Z\"/><circle cx=\"12\" cy=\"12\" r=\"3\"/></svg>";
        case 'logout':
            return "<svg {$attrs}><path d=\"M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4\"/><path d=\"m16 17 5-5-5-5\"/><path d=\"M21 12H9\"/></svg>";
        case 'list':
            return "<svg {$attrs}><path d=\"M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01\"/></svg>";
        default:
            return "<svg {$attrs}><circle cx=\"12\" cy=\"12\" r=\"9\"/></svg>";
    }
}
