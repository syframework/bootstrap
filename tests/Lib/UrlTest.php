<?php
namespace Sy\Test\Lib;

use PHPUnit\Framework\Attributes\BackupStaticProperties;
use PHPUnit\Framework\TestCase;
use Sy\Bootstrap\Lib\Url;

/**
 * The converter registry is static: every test starts from a clean one.
 */
#[BackupStaticProperties(true)]
class UrlTest extends TestCase {

	public function testBuildWithoutConverter() {
		$_SERVER['PHP_SELF'] = WEB_ROOT . '/index.php';
		$this->assertEquals(
			WEB_ROOT . '/index.php?' . CONTROLLER_TRIGGER . '=controller',
			Url::build('controller')
		);
		$this->assertEquals(
			WEB_ROOT . '/index.php?' . CONTROLLER_TRIGGER . '=controller&' . ACTION_TRIGGER . '=action',
			Url::build('controller', 'action')
		);
		$this->assertEquals(
			WEB_ROOT . '/index.php?' . CONTROLLER_TRIGGER . '=controller&' . ACTION_TRIGGER . '=action&param1=value1&param2=value2',
			Url::build('controller', 'action', ['param1' => 'value1', 'param2' => 'value2'])
		);
		$this->assertEquals(
			WEB_ROOT . '/index.php?' . CONTROLLER_TRIGGER . '=controller&' . ACTION_TRIGGER . '=action&param1=value1&param2=value2#anchor',
			Url::build('controller', 'action', ['param1' => 'value1', 'param2' => 'value2'], 'anchor')
		);
		$this->assertEquals(
			WEB_ROOT . '/index.php?' . CONTROLLER_TRIGGER . '=controller&' . ACTION_TRIGGER . '=action&' . ACTION_PARAM . '%5B0%5D=method&' . ACTION_PARAM . '%5B1%5D=param1&' . ACTION_PARAM . '%5B2%5D=param2',
			Url::build('controller', ['action', 'method', 'param1', 'param2'])
		);
		$this->assertEquals(
			WEB_ROOT . '/index.php?' . CONTROLLER_TRIGGER . '=controller&' . ACTION_TRIGGER . '=action&' . ACTION_PARAM . '%5B0%5D=method&' . ACTION_PARAM . '%5B1%5D=param1&' . ACTION_PARAM . '%5B2%5D=param2',
			Url::build('controller', 'action/method/param1/param2')
		);
		$this->assertEquals(
			WEB_ROOT . '/index.php?' . CONTROLLER_TRIGGER . '=controller&' . ACTION_TRIGGER . '=action&' . ACTION_PARAM . '%5B0%5D=method&' . ACTION_PARAM . '%5B1%5D=param1&' . ACTION_PARAM . '%5B2%5D=param2&param1=value1&param2=value2#anchor',
			Url::build('controller', ['action', 'method', 'param1', 'param2'], ['param1' => 'value1', 'param2' => 'value2'], 'anchor')
		);
		$this->assertEquals(
			WEB_ROOT . '/index.php?' . CONTROLLER_TRIGGER . '=controller&' . ACTION_TRIGGER . '=action&' . ACTION_PARAM . '%5B0%5D=method&' . ACTION_PARAM . '%5B1%5D=param1&' . ACTION_PARAM . '%5B2%5D=param2&param1=value1&param2=value2#anchor',
			Url::build('controller', 'action/method/param1/param2', ['param1' => 'value1', 'param2' => 'value2'], 'anchor')
		);
	}

	public function testBuildWithControllerActionConverter() {
		Url::addConverter(new Url\ControllerActionConverter());
		$this->assertEquals(
			WEB_ROOT . '/controller',
			Url::build('controller')
		);
		$this->assertEquals(
			WEB_ROOT . '/controller/action',
			Url::build('controller', 'action')
		);
		$this->assertEquals(
			WEB_ROOT . '/controller/action?param1=value1&param2=value2',
			Url::build('controller', 'action', ['param1' => 'value1', 'param2' => 'value2'])
		);
		$this->assertEquals(
			WEB_ROOT . '/controller/action?param1=value1&param2=value2#anchor',
			Url::build('controller', 'action', ['param1' => 'value1', 'param2' => 'value2'], 'anchor')
		);
		$this->assertEquals(
			WEB_ROOT . '/controller/action/method/param1/param2',
			Url::build('controller', ['action', 'method', 'param1', 'param2'])
		);
		$this->assertEquals(
			WEB_ROOT . '/controller/action/method/param1/param2',
			Url::build('controller', 'action/method/param1/param2')
		);
		$this->assertEquals(
			WEB_ROOT . '/controller/action/method/param1/param2?param1=value1&param2=value2#anchor',
			Url::build('controller', ['action', 'method', 'param1', 'param2'], ['param1' => 'value1', 'param2' => 'value2'], 'anchor')
		);
		$this->assertEquals(
			WEB_ROOT . '/controller/action/method/param1/param2?param1=value1&param2=value2#anchor',
			Url::build('controller', 'action/method/param1/param2', ['param1' => 'value1', 'param2' => 'value2'], 'anchor')
		);
	}

	public function testBuildPageWithoutConverter() {
		$_SERVER['PHP_SELF'] = WEB_ROOT . '/index.php';
		$this->assertEquals(
			WEB_ROOT . '/index.php?' . CONTROLLER_TRIGGER . '=page&lang=' . LANG,
			Url::build('page')
		);
		$this->assertEquals(
			WEB_ROOT . '/index.php?' . CONTROLLER_TRIGGER . '=page&' . ACTION_TRIGGER . '=action&lang=' . LANG,
			Url::build('page', 'action')
		);
		$this->assertEquals(
			WEB_ROOT . '/index.php?' . CONTROLLER_TRIGGER . '=page&' . ACTION_TRIGGER . '=action&lang=' . LANG . '&param1=value1&param2=value2',
			Url::build('page', 'action', ['param1' => 'value1', 'param2' => 'value2'])
		);
		$this->assertEquals(
			WEB_ROOT . '/index.php?' . CONTROLLER_TRIGGER . '=page&' . ACTION_TRIGGER . '=action&lang=' . LANG . '&param1=value1&param2=value2#anchor',
			Url::build('page', 'action', ['param1' => 'value1', 'param2' => 'value2'], 'anchor')
		);
		$this->assertEquals(
			WEB_ROOT . '/index.php?' . CONTROLLER_TRIGGER . '=page&' . ACTION_TRIGGER . '=action&lang=' . LANG . '&' . ACTION_PARAM . '%5B0%5D=method&' . ACTION_PARAM . '%5B1%5D=param1&' . ACTION_PARAM . '%5B2%5D=param2',
			Url::build('page', ['action', 'method', 'param1', 'param2'])
		);
		$this->assertEquals(
			WEB_ROOT . '/index.php?' . CONTROLLER_TRIGGER . '=page&' . ACTION_TRIGGER . '=action&lang=' . LANG . '&' . ACTION_PARAM . '%5B0%5D=method&' . ACTION_PARAM . '%5B1%5D=param1&' . ACTION_PARAM . '%5B2%5D=param2',
			Url::build('page', 'action/method/param1/param2')
		);
		$this->assertEquals(
			WEB_ROOT . '/index.php?' . CONTROLLER_TRIGGER . '=page&' . ACTION_TRIGGER . '=action&lang=' . LANG . '&' . ACTION_PARAM . '%5B0%5D=method&' . ACTION_PARAM . '%5B1%5D=param1&' . ACTION_PARAM . '%5B2%5D=param2&param1=value1&param2=value2#anchor',
			Url::build('page', ['action', 'method', 'param1', 'param2'], ['param1' => 'value1', 'param2' => 'value2'], 'anchor')
		);
		$this->assertEquals(
			WEB_ROOT . '/index.php?' . CONTROLLER_TRIGGER . '=page&' . ACTION_TRIGGER . '=action&lang=' . LANG . '&' . ACTION_PARAM . '%5B0%5D=method&' . ACTION_PARAM . '%5B1%5D=param1&' . ACTION_PARAM . '%5B2%5D=param2&param1=value1&param2=value2#anchor',
			Url::build('page', 'action/method/param1/param2', ['param1' => 'value1', 'param2' => 'value2'], 'anchor')
		);
	}

	public function testBuildPageWithControllerActionConverter() {
		Url::addConverter(new Url\ControllerActionConverter());
		$this->assertEquals(
			WEB_ROOT . '/' . LANG . '/page',
			Url::build('page')
		);
		$this->assertEquals(
			WEB_ROOT . '/' . LANG . '/page/action',
			Url::build('page', 'action')
		);
		$this->assertEquals(
			WEB_ROOT . '/' . LANG . '/page/action?param1=value1&param2=value2',
			Url::build('page', 'action', ['param1' => 'value1', 'param2' => 'value2'])
		);
		$this->assertEquals(
			WEB_ROOT . '/' . LANG . '/page/action?param1=value1&param2=value2#anchor',
			Url::build('page', 'action', ['param1' => 'value1', 'param2' => 'value2'], 'anchor')
		);
		$this->assertEquals(
			WEB_ROOT . '/' . LANG . '/page/action/method/param1/param2',
			Url::build('page', ['action', 'method', 'param1', 'param2'])
		);
		$this->assertEquals(
			WEB_ROOT . '/' . LANG . '/page/action/method/param1/param2',
			Url::build('page', 'action/method/param1/param2')
		);
		$this->assertEquals(
			WEB_ROOT . '/' . LANG . '/page/action/method/param1/param2?param1=value1&param2=value2#anchor',
			Url::build('page', ['action', 'method', 'param1', 'param2'], ['param1' => 'value1', 'param2' => 'value2'], 'anchor')
		);
		$this->assertEquals(
			WEB_ROOT . '/' . LANG . '/page/action/method/param1/param2?param1=value1&param2=value2#anchor',
			Url::build('page', 'action/method/param1/param2', ['param1' => 'value1', 'param2' => 'value2'], 'anchor')
		);
	}

	public function testBuildWithAliasConverter() {
		Url\AliasManager::setAliasFile(__DIR__ . '/alias.php');
		Url::addConverter(new Url\AliasConverter('fr'));
		$this->assertEquals(
			WEB_ROOT . '/first/alias/in/french',
			Url::build('first', 'realpath')
		);
		$this->assertEquals(
			WEB_ROOT . '/first/alias/in/french?param1=value1&param2=value2',
			Url::build('first', 'realpath', ['param1' => 'value1', 'param2' => 'value2'])
		);
		$this->assertEquals(
			WEB_ROOT . '/third/alias/in/french',
			Url::build('third', 'realpath', ['hello' => 'world'])
		);
	}


	/**
	 * Stamped asset URLs.
	 *
	 * `PROJECT_VERSION` / `PROJECT_DIR` belong to a project, so the cases that
	 * need a root pass it explicitly and the version is left to the project.
	 */
	public function testAssetUrlWithoutAnythingToStamp() {
		// No version constant and no readable file: the URL comes back as is,
		// so a project that has not adopted PROJECT_DIR keeps working.
		$this->assertSame('/webroot/assets/css/missing.css', Url::asset('assets/css/missing.css', sys_get_temp_dir()));
	}

	public function testAssetUrlIsStampedWithTheMtime() {
		$dir = $this->assetDir();
		$url = Url::asset('assets/css/app.css', $dir);

		$this->assertSame('/webroot/assets/css/app.css?v=' . filemtime($dir . '/assets/css/app.css'), $url);
		$this->assertSame($url, Url::asset('assets/css/app.css', $dir . '/'));
	}

	public function testAssetPathIsStatEdWithoutItsQueryString() {
		$dir  = $this->assetDir();
		$url  = Url::asset('assets/css/app.css?theme=dark', $dir);

		// The query belongs to the URL, not to the file, and the separator
		// must be `&`.
		$this->assertStringContainsString('?theme=dark&v=', $url);
		$this->assertStringEndsWith((string) filemtime($dir . '/assets/css/app.css'), $url);
	}

	public function testAssetVersionIsEmptyWithoutAFile() {
		$this->assertSame('', Url::assetVersion(''));
		$this->assertSame('', Url::assetVersion(sys_get_temp_dir() . '/nope.css'));
	}

	/** Temp tree holding `assets/css/app.css`, removed on teardown. */
	private function assetDir(): string {
		$dir = sys_get_temp_dir() . '/sy-asset-' . bin2hex(random_bytes(4));
		mkdir($dir . '/assets/css', 0777, true);
		file_put_contents($dir . '/assets/css/app.css', 'body{}');
		return $dir;
	}

	public function tearDown(): void {
		foreach (glob(sys_get_temp_dir() . '/sy-asset-*') as $dir) {
			@unlink($dir . '/assets/css/app.css');
			@rmdir($dir . '/assets/css');
			@rmdir($dir . '/assets');
			@rmdir($dir);
		}
	}


	/**
	 * Avatars.
	 *
	 * The local file wins over libravatar, and it carries the stamp of its
	 * mtime — alone, without `PROJECT_VERSION`: an avatar is not built by a
	 * release, so a deployment must not invalidate every avatar URL.
	 */
	public function testAvatarFallsBackToLibravatar() {
		$url = Url::avatar('nobody@example.test');

		$this->assertStringStartsWith('https://seccdn.libravatar.org/avatar/', $url);
		$this->assertStringContainsString(md5('nobody@example.test'), $url);
	}

	public function testAvatarWithoutEmailIsThePlaceholder() {
		$this->assertStringStartsWith('data:image/svg+xml;base64,', Url::avatar(''));
	}

	public function testUploadedAvatarIsStampedWithItsMtime() {
		$email = 'stamped@example.test';
		$md5   = md5($email);
		$file  = AVATAR_DIR . "/$md5.webp";
		$dir   = dirname($file);
		if (!is_dir($dir)) mkdir($dir, 0777, true);
		file_put_contents($file, 'webp');
		touch($file, 1700000000);

		try {
			$this->assertSame(
				PROJECT_URL . AVATAR_ROOT . "/$md5.webp?v=1700000000",
				Url::avatar($email)
			);

			// A re-upload moves the URL: neither the browser nor the service
			// worker keeps the previous picture.
			touch($file, 1700000100);
			$this->assertSame(
				PROJECT_URL . AVATAR_ROOT . "/$md5.webp?v=1700000100",
				Url::avatar($email)
			);
		} finally {
			unlink($file);
		}
	}

}
