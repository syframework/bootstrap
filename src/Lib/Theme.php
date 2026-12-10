<?php
namespace Sy\Bootstrap\Lib;

/**
 * UI theme of the host page, as the project resolves it.
 *
 * `sy/project` owns the choice: `ThemeButton` reads the `theme` cookie
 * (`light`, `dark`, `auto`) and `Page::initTheme()` turns it into the
 * `data-bs-theme` attribute of `<html>` before the stylesheet, so a page is
 * painted on the right theme. The editor needs the same value at the moment it
 * builds its configuration — HugeRTE reads `skin` once, at init, and switching
 * it means re-creating the editor — which is why consumers pass this through
 * the `theme` option instead of letting the browser decide afterwards.
 *
 * The component is a project convention, not a framework contract: a project
 * that replaced it keeps a light editor chrome instead of failing on a missing
 * class, and `auto` is passed through untouched — only the browser knows the
 * system preference, and the editor driver resolves it with the same media
 * query the page uses.
 */
class Theme {

	public const LIGHT  = 'light';
	public const DARK   = 'dark';
	public const AUTO   = 'auto';

	/** Component of `sy/project` that owns the `theme` cookie. */
	public const COMPONENT = '\\Project\\Component\\Nav\\ThemeButton';

	/**
	 * Theme of the current request: `light`, `dark` or `auto`.
	 *
	 * @param  string $component Class name of the theme owner (tests pass a fixture)
	 * @return string
	 */
	public static function current($component = self::COMPONENT) {
		if (!is_string($component) or !class_exists($component)) return self::LIGHT;
		if (!method_exists($component, 'current')) return self::LIGHT;

		$theme = call_user_func([$component, 'current']);
		if (!is_string($theme)) return self::LIGHT;

		// Explicit early return: `and` binds looser than `?:`, and a ternary
		// written over it silently returns a boolean.
		$allowed = [self::LIGHT, self::DARK, self::AUTO];
		if (!in_array($theme, $allowed, true)) return self::LIGHT;

		return $theme;
	}

}
