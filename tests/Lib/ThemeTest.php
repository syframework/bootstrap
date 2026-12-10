<?php
namespace Sy\Test\Lib;

use PHPUnit\Framework\TestCase;
use Sy\Bootstrap\Lib\Theme;

/** Theme owner fixture: the shape `ThemeButton` has in `sy/project`. */
class ThemeFixture {
	public static $theme = 'dark';
	public static function current() {
		return self::$theme;
	}
}

/** Owner without the method, to check the guard. */
class ThemeNoMethod {}

class ThemeTest extends TestCase {

	protected function tearDown(): void {
		ThemeFixture::$theme = 'dark';
	}

	public function testTheProjectChoiceIsForwarded() {
		$this->assertSame('dark', Theme::current(ThemeFixture::class));

		ThemeFixture::$theme = 'auto';
		$this->assertSame('auto', Theme::current(ThemeFixture::class));
	}

	public function testAnUnknownValueFallsBackToLight() {
		ThemeFixture::$theme = 'sepia';
		$this->assertSame('light', Theme::current(ThemeFixture::class));
	}

	public function testAMissingOwnerFallsBackToLight() {
		// The theme is a `sy/project` convention: a project that replaced the
		// component keeps a working editor, on the light skin.
		$this->assertSame('light', Theme::current('\Project\Component\Nav\ThemeButton'));
	}

	public function testAnOwnerWithoutTheMethodFallsBackToLight() {
		$this->assertSame('light', Theme::current(ThemeNoMethod::class));
	}

}
