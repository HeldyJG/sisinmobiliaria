<?php
/**
 * includes/brand.php
 * Constantes de marca para T&F Asesoría y Consultoría Inmobiliaria.
 * Incluir en todos los archivos que muestren el nombre o logo.
 */

if (!defined('BRAND_NAME')) {
    define('BRAND_NAME',      'T&F Asesoría y Consultoría Inmobiliaria');
    define('BRAND_SHORT',     'T&F Inmobiliaria');
    define('BRAND_TAGLINE',   'Asesoría y Consultoría Inmobiliaria');
    define('BRAND_PHONE',     '932 359 551');
    define('BRAND_EMAIL',     'info@tyfinmobiliaria.com');
    define('BRAND_CITY',      'Chiclayo, Lambayeque, Perú');
    define('BRAND_LOGO_SVG',  BASE_URL . '/public/assets/img/logo.svg');
    define('BRAND_FAVICON',   BASE_URL . '/public/assets/img/favicon.svg');
}

/**
 * Retorna el bloque <head> de favicon + meta para incluir en todas las páginas.
 */
function brand_head_tags(string $page_title = ''): string {
    $title = $page_title
        ? htmlspecialchars($page_title) . ' — ' . BRAND_SHORT
        : BRAND_NAME;

    return '
    <title>' . $title . '</title>
    <link rel="icon" type="image/svg+xml" href="' . BRAND_FAVICON . '">
    <meta name="description" content="' . BRAND_NAME . ' — ' . BRAND_CITY . '">
    <meta property="og:title" content="' . htmlspecialchars($title) . '">
    <meta property="og:description" content="Especialistas en asesoría y consultoría inmobiliaria en Chiclayo.">
    ';
}

/**
 * Retorna el HTML del logo completo (imagen SVG + texto).
 * Usar en navbars, headers y footers.
 *
 * @param string $size   'sm' | 'md' | 'lg'
 * @param string $theme  'dark' | 'light'  (dark = texto oscuro, light = texto blanco)
 */
function brand_logo(string $size = 'md', string $theme = 'dark'): string {
    $heights = ['sm' => '28px', 'md' => '36px', 'lg' => '48px'];
    $h       = $heights[$size] ?? $heights['md'];
    $color   = $theme === 'light' ? 'white' : '#1c1c1e';
    $sub_color = $theme === 'light' ? 'rgba(255,255,255,0.75)' : '#4a4a52';

    return '
    <div style="display:flex;align-items:center;gap:10px;text-decoration:none;">
      <img src="' . BRAND_LOGO_SVG . '" alt="' . BRAND_SHORT . '" style="height:' . $h . ';width:auto;flex-shrink:0;">
      <div style="line-height:1.2;">
        <div style="font-family:Georgia,serif;font-weight:700;font-size:' . ($size === 'sm' ? '14px' : ($size === 'lg' ? '20px' : '16px')) . ';color:' . $color . ';">T&amp;F</div>
        <div style="font-size:' . ($size === 'sm' ? '9px' : '10px') . ';font-weight:600;color:' . $sub_color . ';text-transform:uppercase;letter-spacing:0.5px;">' . BRAND_TAGLINE . '</div>
      </div>
    </div>';
}
