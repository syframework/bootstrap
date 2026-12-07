<?php
namespace Sy\Test\Application;

use PHPUnit\Framework\TestCase;
use Sy\Bootstrap\Application\Page;
use Sy\Bootstrap\Lib\HeadData;

class PageCanonicalUrlTest extends TestCase {

	/**
	 * Page::__construct() writes $_REQUEST[ACTION_TRIGGER], which other tests
	 * (SitemapTest) read: the superglobals are restored after each test.
	 *
	 * @var array
	 */
	private $get;

	/**
	 * @var array
	 */
	private $request;

	protected function setUp(): void {
		$this->get = $_GET;
		$this->request = $_REQUEST;
		$_GET = [];
		$_REQUEST = [];
		HeadData::reset();
	}

	protected function tearDown(): void {
		$_GET = $this->get;
		$_REQUEST = $this->request;
		HeadData::reset();
	}

	public function testErrorPageHasNoCanonical() {
		$_GET = ['controller' => 'page', 'action' => 'article', 'id' => '1'];

		$this->assertNull($this->page()->canonicalUrl('404'));
	}

	public function testCanonicalSetByAComponentIsKept() {
		HeadData::setCanonical('https://test.localhost/already-set');

		$this->assertNull($this->page()->canonicalUrl('home'));
	}

	private function page() {
		return new class('404') extends Page {

			protected function preInit() {}

			protected function postInit() {}

			public function canonicalUrl($name) {
				return parent::canonicalUrl($name);
			}

		};
	}

}
