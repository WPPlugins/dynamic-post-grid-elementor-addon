<?php
namespace DPG\Includes;

if ( ! defined( 'ABSPATH' ) ) exit;

class Layout_Loader {

	public static function get_template_path( $layout_type, $layout_style, $post_type ) {
		$basePath = realpath(plugin_dir_path(__FILE__) . '/../widgets/layouts');

		if ( ('grid' === $layout_type || 'list' === $layout_type || 'slider' === $layout_type)  && 'product' === $post_type ) {
			$subDir = 'product';
			$templateName = "product-{$layout_type}-layout-{$layout_style}.php";
		} else {
			$subDir = $layout_type;
			$templateName = "{$layout_type}-layout-{$layout_style}.php";
		}

		$path = realpath("{$basePath}/{$subDir}");

		if ($path && strpos($path, $basePath) === 0 && is_dir($path)) {
			$template_path = realpath("{$path}/{$templateName}");
			if ($template_path && strpos($template_path, $path) === 0 && file_exists($template_path)) {
				return $template_path;
			}
		}

		return false;
	}
}