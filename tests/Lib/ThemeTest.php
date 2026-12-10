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
		Theme::owner(Theme::COMPONENT);
	}

	public function testTheProjectChoiceIsForwarded() {
		$this->assertSame('dark', Theme::current(ThemeFixture::class));

		ThemeFixture::$theme = 'auto';
		$this->assertSame('auto', Theme::current(ThemeFixture::class));
	}

	public function testTheProjectMayNameItsOwnOwner() {
		// A project that replaced `ThemeButton` declares its component once:
		// the three consumers (`Place`, `Cms`, `Article`) call `current()` with
		// no argument and read the theme from there.
		$this->assertSame(Theme::COMPONENT, Theme::owner(), 'the project default is read until something names another');

		Theme::owner(ThemeFixture::class);
		$this->assertSame(ThemeFixture::class, Theme::owner());
		$this->assertSame('dark', Theme::current(), 'current() reads the declared owner');

		// An explicit class still wins over the declared owner: that is how a
		// caller answers with something it resolved itself.
		$this->assertSame('light', Theme::current(ThemeNoMethod::class));
		$this->assertSame('dark', Theme::current(ThemeFixture::class));
	}

	public function testAnOwnerCannotBeClearedByAccident() {
		// A project that forwards a variable keeps the owner it had: an empty
		// or non-string answer must not reset the declaration.
		Theme::owner(ThemeFixture::class);
		Theme::owner('');
		Theme::owner(null);
		Theme::owner(['nope']);

		$this->assertSame(ThemeFixture::class, Theme::owner());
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
