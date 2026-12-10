<?php
namespace Sy\Bootstrap\Lib;

class Url {

	/**
	 * @var Url\IConverter[]
	 */
	private static $converters = array();

	/**
	 * Analyse the request URI with converters.
	 * Fill $_REQUEST and $_GET with the first converter match.
	 */
	public static function analyse() {
		$params = self::convertToParams($_SERVER['REQUEST_URI']);
		if (!$params) return;
		foreach ($params as $k => $v) {
			$_REQUEST[$k] = $v;
			$_GET[$k] = $v;
		}
	}

	/**
	 * Try to match a converter pattern and return the parameters array
	 * Return false if no pattern match found
	 *
	 * @param  string $url
	 * @return array|false
	 */
	public static function convertToParams($url) {
		foreach (self::$converters as $converter) {
			$params = $converter->urlToParams($url);
			if (is_array($params)) return $params;
		}
		return false;
	}

	/**
	 * Try to match a converter pattern and return the URL
	 * Return false if no pattern match found
	 *
	 * @param  array $params
	 * @return string|false
	 */
	public static function convertToUrl(array $params) {
		foreach (self::$converters as $converter) {
			$url = $converter->paramsToUrl($params);
			if (is_string($url)) return $url;
		}
		return false;
	}

	/**
	 * Add a converter in the converter array
	 *
	 * @param Url\IConverter $converter
	 */
	public static function addConverter(Url\IConverter $converter) {
		self::$converters[] = $converter;
	}

	/**
	 * Build an URL. See examples: https://syframework.alwaysdata.net/url-build
	 *
	 * @param  string $controller Controller name.
	 * @param  string|array $action Action name. Can be a string like 'a/b/c' or an array like ['a', 'b', 'c']
	 * @param  array $parameters Associative array representing URL parameters
	 * @param  string $anchor URL anchor.
	 * @return string
	 */
	public static function build($controller, $action = null, array $parameters = array(), $anchor = null) {
		$params = [];
		$params[CONTROLLER_TRIGGER] = $controller;
		if (!is_null($action)) {
			$params[ACTION_TRIGGER] = is_array($action) ? implode('/', $action) : $action;
		}

		// Lang parameter
		if ($controller === 'page' and empty($parameters['lang'])) {
			$service = \Project\Service\Container::getInstance();
			$params['lang'] = $service->lang->getLang();
		}

		$url = self::convertToUrl($params + $parameters);
		if (is_string($url)) return $url . (empty($anchor) ? '' : "#$anchor");
		if (!is_null($action)) {
			$action = is_array($action) ? $action : explode('/', $action);
			$a = array_shift($action);
			$params[ACTION_TRIGGER] = $a;
			$params[ACTION_PARAM] = $action;
		}
		return $_SERVER['PHP_SELF'] . '?' . http_build_query($params + $parameters) . (empty($anchor) ? '' : "#$anchor");
	}

	/**
	 * URL of a static asset, stamped so a new build reaches the browser.
	 *
	 * The browser keeps `app.css` / `app.js` for a long time, and a service
	 * worker that answers `StaleWhileRevalidate` on styles and scripts serves
	 * the cached copy whatever the server says: only a new URL delivers a new
	 * build. `EditorAssets::version()` does the same for the engine files.
	 *
	 * The stamp is `PROJECT_VERSION`, then the file mtime — the release number
	 * is the readable part, the mtime guarantees that a build which forgot to
	 * bump the version still breaks the cache. It costs a `stat` (0.1 µs),
	 * never a read, never a content hash (`sha1_file()` on a 250 KB bundle is
	 * 369 µs). Both halves are optional: without `PROJECT_VERSION` and without
	 * a readable file the URL is returned untouched, so a project that has not
	 * adopted `PROJECT_DIR` keeps working.
	 *
	 * @param  string      $path Path below the project root: `assets/css/app.css`
	 * @param  string|null $root Server path of the project root; `PROJECT_DIR`
	 *                           when omitted, no stamp on disk otherwise
	 * @return string
	 */
	public static function asset($path, $root = null) {
		$path = '/' . ltrim((string) $path, '/');
		$url  = (defined('WEB_ROOT') ? (string) WEB_ROOT : '') . $path;

		// A query string belongs to the URL, not to the file: `/app.css?x=1`
		// must be stat-ed as `/app.css` and stamped with `&v=`.
		$version = self::assetVersion(self::assetRoot($root) . explode('?', $path, 2)[0]);
		if ($version === '') return $url;

		return $url . (strpos($url, '?') === false ? '?' : '&') . 'v=' . rawurlencode($version);
	}

	/**
	 * Version appended to the URL of one asset.
	 *
	 * @param  string $file Server path of the served file, `''` when unknown
	 * @return string       Empty when there is nothing to stamp
	 */
	public static function assetVersion($file) {
		$version = defined('PROJECT_VERSION') ? trim((string) PROJECT_VERSION) : '';

		// `is_file()` before `filemtime()`: the stamp must survive a project
		// that serves its assets from a CDN and keeps no copy on disk.
		if (is_string($file) and $file !== '' and is_file($file)) {
			$mtime = (string) filemtime($file);
			$version = $version === '' ? $mtime : $version . '.' . $mtime;
		}

		return $version;
	}

	/**
	 * Server path of the project root: the argument, then `PROJECT_DIR`.
	 *
	 * The framework cannot guess it — it lives in `vendor/`, whose directory is
	 * a Composer setting, and a `path` repository installs it elsewhere through
	 * a symlink — so the project names it once in its `conf.php`.
	 *
	 * @param  string|null $root
	 * @return string      Empty when the root is unknown
	 */
	private static function assetRoot($root) {
		if (is_string($root) and $root !== '') return rtrim($root, '/');
		return defined('PROJECT_DIR') ? rtrim((string) PROJECT_DIR, '/') : '';
	}

	/**
	 * Create a referer in session
	 *
	 * @param string $referer
	 */
	public static function setReferer($referer) {
		if (!session_id()) session_start();
		$_SESSION['http_referer'] = $referer;
	}

	/**
	 * Retrive the referer from session
	 *
	 * @return string
	 */
	public static function getReferer() {
		if (!session_id()) session_start();
		$referer = isset($_SESSION['http_referer']) ? $_SESSION['http_referer'] : null;
		unset($_SESSION['http_referer']);
		return $referer;
	}

	/**
	 * Get the avatar url
	 *
	 * @param string $email the user email
	 */
	public static function avatar($email) {
		if (empty($email)) return 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxNiIgaGVpZ2h0PSIxNiIgZmlsbD0iY3VycmVudENvbG9yIiBjbGFzcz0iYmkgYmktcGVyc29uLWNpcmNsZSIgdmlld0JveD0iMCAwIDE2IDE2Ij4KICA8cGF0aCBkPSJNMTEgNmEzIDMgMCAxIDEtNiAwIDMgMyAwIDAgMSA2IDB6Ii8+CiAgPHBhdGggZmlsbC1ydWxlPSJldmVub2RkIiBkPSJNMCA4YTggOCAwIDEgMSAxNiAwQTggOCAwIDAgMSAwIDh6bTgtN2E3IDcgMCAwIDAtNS40NjggMTEuMzdDMy4yNDIgMTEuMjI2IDQuODA1IDEwIDggMTBzNC43NTcgMS4yMjUgNS40NjggMi4zN0E3IDcgMCAwIDAgOCAxeiIvPgo8L3N2Zz4=';
		$md5 = md5(strtolower(trim($email)));
		if (file_exists(AVATAR_DIR . "/$md5.webp")) {
			return PROJECT_URL . AVATAR_ROOT . "/$md5.webp";
		} else {
			// TODO: libravatar federated servers
			return "https://seccdn.libravatar.org/avatar/$md5?d=" . urlencode("https://api.dicebear.com/9.x/avataaars/svg?seed=$md5");
		}
	}

}