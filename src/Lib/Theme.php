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
 * The component is a project convention, not a framework contract: the project
 * can name its own with `owner()` — the framework cannot discover it — and a
 * project that replaced `ThemeButton` without naming anything keeps a light
 * editor chrome instead of failing on a missing class. `auto` is passed
 * through untouched: only the browser knows the system preference, and the
 * editor driver resolves it with the same media query the page uses.
 */
class Theme {

	public const LIGHT  = 'light';
	public const DARK   = 'dark';
	public const AUTO   = 'auto';

	/** Component of `sy/project` that owns the `theme` cookie. */
	public const COMPONENT = '\\Project\\Component\\Nav\\ThemeButton';

	/**
	 * Owner read by `current()`, `COMPONENT` until the project names its own.
	 *
	 * The class name is a project convention and the framework cannot discover
	 * a replacement: a project that dropped `ThemeButton` for its own component
	 * declares it once, and every consumer — `Place`, `Cms`, `Article` — reads
	 * the theme from there without ever knowing the class.
	 */
	private static $component = self::COMPONENT;

	/**
	 * Read, or set, the component that owns the `theme` cookie.
	 *
	 * Called once by the project, before any component renders. `null` reads
	 * the current owner; an empty or non-string name is ignored, so a project
	 * that answers with a variable keeps the owner it had.
	 *
	 * @param  string|null $component Class name to use from now on
	 * @return string
	 */
	public static function owner($component = null) {
		if (is_string($component) and $component !== '') self::$component = $component;
		return self::$component;
	}

	/**
	 * Theme of the current request: `light`, `dark` or `auto`.
	 *
	 * @param  string|null $component Class name of the theme owner, `owner()` by default (tests pass a fixture)
	 * @return string
	 */
	public static function current($component = null) {
		if ($component === null) $component = self::$component;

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
