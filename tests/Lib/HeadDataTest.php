<?php
namespace Sy\Test\Lib;

use PHPUnit\Framework\TestCase;
use Sy\Bootstrap\Lib\HeadData;

class HeadDataTest extends TestCase {

	protected function setUp(): void {
		HeadData::reset();
	}

	protected function tearDown(): void {
		HeadData::reset();
	}

	public function testDefaultValues() {
		$this->assertSame('', HeadData::getTitle());
		$this->assertSame('', HeadData::getDescription());
		$this->assertSame('', HeadData::getCanonical());
		$this->assertSame([], HeadData::getBase());
		$this->assertSame([], HeadData::getMeta());
		$this->assertSame([], HeadData::getHtmlAttributes());
		$this->assertSame([], HeadData::getBodyAttributes());
		$this->assertSame([], HeadData::getJsonLd());
	}

	public function testResetClearsTitleDescriptionAndCanonical() {
		HeadData::setTitle('Article Test');
		HeadData::setDescription('A description');
		HeadData::setCanonical('https://example.com/a/article-test');

		HeadData::reset();

		$this->assertSame('', HeadData::getTitle());
		$this->assertSame('', HeadData::getDescription());
		$this->assertSame('', HeadData::getCanonical());
	}

	public function testResetClearsMeta() {
		HeadData::setTitle('Article Test');
		HeadData::addMeta('og:type', 'article');
		HeadData::setDescription('A description');

		HeadData::reset();

		$this->assertSame([], HeadData::getMeta());
	}

	public function testResetClearsBaseAttributesAndJsonLd() {
		HeadData::setBase('/base', '_self');
		HeadData::setHtmlAttribute('lang', 'fr');
		HeadData::setBodyAttribute('class', 'article');
		HeadData::addJsonLd(['@type' => 'Article']);

		HeadData::reset();

		$this->assertSame([], HeadData::getBase());
		$this->assertSame([], HeadData::getHtmlAttributes());
		$this->assertSame([], HeadData::getBodyAttributes());
		$this->assertSame([], HeadData::getJsonLd());
	}

	public function testHeadDataIsUsableAfterReset() {
		HeadData::setTitle('Article Test');
		HeadData::setCanonical('https://example.com/a/article-test');

		HeadData::reset();
		HeadData::setTitle('Page not found');

		$this->assertSame('Page not found', HeadData::getTitle());
		$this->assertSame(
			[['name' => 'og:title', 'content' => 'Page not found', 'http-equiv' => false]],
			HeadData::getMeta()
		);
	}

}
