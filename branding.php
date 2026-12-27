<?php
namespace DRP\WPMaint;

defined('ABSPATH') || exit;

const DISPLAY = 'drp_maint_display';
const FEATURES = ['name' => 'Company name', 'logo' => 'Company logo', 'colors' => 'LibreNMS colors'];
const COLORS = ['background', 'card', 'text', 'secondary', 'accent', 'company', 'border', 'link', 'timeline'];

function display_options(mixed $input): array
{
    $result = [];
    foreach (FEATURES as $key => $label) {
        $result[$key] = is_array($input) && !empty($input[$key]);
    }
    return $result;
}

function branding(mixed $source): array
{
    $name = $source['company_name'] ?? '';
    $logo = $source['logo'] ?? '';
    $prefix = 'data:image/png;base64,';
    $image = '';
    if (is_string($logo) && strlen($logo) <= 524288 && str_starts_with($logo, $prefix)) {
        $bytes = base64_decode(substr($logo, strlen($prefix)), true);
        $size = $bytes ? @getimagesizefromstring($bytes) : false;
        if ($size && $size[2] === IMAGETYPE_PNG && $size[0] <= 480 && $size[1] <= 160) {
            $image = $prefix . base64_encode($bytes);
        }
    }
    $colors = [];
    foreach (COLORS as $key) {
        $value = $source['colors'][$key] ?? null;
        if (is_string($value) && preg_match('/^#[0-9a-f]{6}$/iD', $value)) {
            $colors[$key] = $value;
        }
    }

    return ['name' => is_string($name) ? trim($name) : '', 'logo' => $image, 'colors' => $colors];
}

function display_brand(array $feed): array
{
    $brand = $feed['branding'] ?? branding([]);
    $options = display_options(get_option(DISPLAY, FEATURES));
    $style = '';
    if ($options['colors']) {
        foreach ($brand['colors'] as $key => $color) {
            $style .= '--dm-' . $key . ':' . $color . ';';
        }
    }

    return [$options['name'] ? $brand['name'] : '', $options['logo'] ? $brand['logo'] : '', $style];
}
