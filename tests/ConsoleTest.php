<?php
namespace Sy\Test;

use PHPUnit\Framework\TestCase;

// Load the installer without running its main entry point.
define('SY_CONSOLE_TEST', true);
require_once __DIR__ . '/../bin/sy';

/**
 * The installer decides what to copy, when to rebuild and which Flyway
 * commands to run. Getting it wrong means either a needless Docker run on a
 * deploy, a missing plugin asset in production, or a migration applied to the
 * wrong schema — so each rule is pinned down here, with the command strings
 * asserted through the sy_run seam instead of being executed.
 */
class ConsoleTest extends TestCase {

	private $dir;

	protected function setUp(): void {
		$this->dir = sys_get_temp_dir() . '/sy-console-' . getmypid() . '-' . uniqid();
		mkdir($this->dir, 0777, true);
		unset($GLOBALS['sy_run'], $GLOBALS['sy_quiet'], $GLOBALS['sy_dry_run']);
		$GLOBALS['sy_quiet'] = true;
	}

	protected function tearDown(): void {
		unset($GLOBALS['sy_run'], $GLOBALS['sy_quiet'], $GLOBALS['sy_dry_run'], $GLOBALS['_composer_bin_dir']);
		$this->removeDirectory($this->dir);
	}

	public function testPluginsAreDiscoveredByNamingConvention() {
		mkdir($this->dir . '/vendor/sy/bootstrap-article', 0777, true);
		mkdir($this->dir . '/vendor/sy/bootstrap-wysiwyg', 0777, true);
		mkdir($this->dir . '/vendor/sy/other-package', 0777, true);

		$this->assertSame(['article', 'wysiwyg'], array_keys(\sy_plugins($this->dir . '/vendor')));
	}

	public function testVendorDirectoryFollowsTheComposerConfig() {
		$this->writeJson('composer.json', ['config' => ['vendor-dir' => 'protected/vendor']]);
		$this->assertSame($this->dir . '/protected/vendor', \sy_vendor($this->dir));

		$this->writeJson('composer.json', []);
		$this->assertSame($this->dir . '/vendor', \sy_vendor($this->dir));
	}

	public function testTemplatesAreCopiedOnlyWhenMissing() {
		$this->write('vendor/sy/bootstrap-article/templates/Page/a.html', 'plugin');
		$this->write('templates/Page/a.html', 'customised');
		$this->write('vendor/sy/bootstrap-article/templates/Page/b.html', 'plugin');

		$copied = \sy_copy(
			$this->dir . '/vendor/sy/bootstrap-article/templates',
			$this->dir . '/templates',
			false
		);

		$this->assertSame(['Page/b.html'], $copied);
		$this->assertSame('customised', file_get_contents($this->dir . '/templates/Page/a.html'));
	}

	public function testAssetsAreRefreshedOnlyWhenTheVendorCopyIsNewer() {
		$this->write('vendor/sy/bootstrap-wysiwyg/assets/js/engine.js', 'new');
		$this->write('assets/js/engine.js', 'old');
		touch($this->dir . '/assets/js/engine.js', time() - 3600);
		$this->write('vendor/sy/bootstrap-wysiwyg/assets/js/stale.js', 'vendor');
		$this->write('assets/js/stale.js', 'newer');
		touch($this->dir . '/assets/js/stale.js', time() + 3600);

		$copied = \sy_copy(
			$this->dir . '/vendor/sy/bootstrap-wysiwyg/assets',
			$this->dir . '/assets',
			true
		);

		$this->assertSame(['js/engine.js'], $copied);
		$this->assertSame('new', file_get_contents($this->dir . '/assets/js/engine.js'));
		$this->assertSame('newer', file_get_contents($this->dir . '/assets/js/stale.js'));
	}

	public function testSyncReportsOnlyThePluginsThatCopiedSomething() {
		$this->write('vendor/sy/bootstrap-wysiwyg/assets/js/wysiwyg.js', 'engine');
		mkdir($this->dir . '/vendor/sy/bootstrap-message', 0777, true);

		$lines = \sy_sync($this->dir, $this->dir . '/vendor');

		$this->assertSame(['sync: sy/bootstrap-wysiwyg (1 files)'], $lines);
		$this->assertFileExists($this->dir . '/assets/js/wysiwyg.js');
		$this->assertSame([], \sy_sync($this->dir, $this->dir . '/vendor'));
	}

	public function testTemplatesFollowTheVendorDirectoryAssetsStickToTheRoot() {
		$this->write('vendor/sy/bootstrap-article/templates/Page/a.html', 'template');
		$this->write('vendor/sy/bootstrap-article/assets/js/a.js', 'asset');
		mkdir($this->dir . '/protected', 0777, true);
		rename($this->dir . '/vendor', $this->dir . '/protected/vendor');

		\sy_sync($this->dir, $this->dir . '/protected/vendor');

		$this->assertFileExists($this->dir . '/protected/templates/Page/a.html');
		$this->assertFileExists($this->dir . '/assets/js/a.js');
		$this->assertDirectoryDoesNotExist($this->dir . '/templates');
	}

	public function testNeedsBuildFollowsTheScssAndCssTimestamps() {
		$this->write('vendor/sy/bootstrap-article/scss/article.scss', 'body{}');
		$css = $this->dir . '/assets/css/app.css';

		// No compiled CSS yet: build.
		$this->assertTrue(\sy_needs_build($this->dir . '/vendor', $css));

		// CSS newer than the plugin SCSS: nothing to do.
		$this->write('assets/css/app.css', 'compiled');
		touch($css, time() + 3600);
		$this->assertFalse(\sy_needs_build($this->dir . '/vendor', $css));

		// A plugin SCSS edit after the build: build again.
		touch($this->dir . '/vendor/sy/bootstrap-article/scss/article.scss', time() + 7200);
		$this->assertTrue(\sy_needs_build($this->dir . '/vendor', $css));
	}

	public function testNeedsBuildIgnoresPluginsWithoutScss() {
		mkdir($this->dir . '/vendor/sy/bootstrap-message', 0777, true);
		$this->write('assets/css/app.css', 'compiled');

		$this->assertFalse(\sy_needs_build($this->dir . '/vendor', $this->dir . '/assets/css/app.css'));
	}

	public function testInstallRebuildsWhenComposerChangedTheDependencySet() {
		$this->writeJson('composer.json', [
			'config' => ['vendor-dir' => 'vendor'],
			'extra'  => ['sy' => ['build' => 'gulp build']],
		]);
		$this->write('vendor/composer/installed.json', '[]');
		touch($this->dir . '/vendor/composer/installed.json', time() - 7200);
		$this->write('assets/css/app.css', 'compiled');
		touch($this->dir . '/assets/css/app.css', time() - 3600);

		$commands = [];
		$GLOBALS['sy_run'] = function ($command, $tty) use (&$commands) {
			$commands[] = $command;
			return 0;
		};

		// composer require: the new dependency set is newer than the build.
		touch($this->dir . '/vendor/composer/installed.json', time());
		$this->assertSame(0, \sy_install($this->dir));
		$this->assertCount(1, array_values(array_filter($commands, fn ($c) => str_contains($c, 'gulp'))));
	}

	public function testNeedsBuildCreatesTheCompiledCssOfAPluginlessProject() {
		// The skeleton ships protected/scss/app.scss: a project with no plugin
		// still links assets/css/app.css, so a missing file always builds.
		mkdir($this->dir . '/vendor/sy', 0777, true);

		$this->assertTrue(\sy_needs_build($this->dir . '/vendor', $this->dir . '/assets/css/app.css'));
	}

	public function testNeedsBuildFollowsTheDependencySetComposerWrote() {
		// A dist archive carries the dates of its entries: a package installed
		// after the last build can look older than the compiled CSS, so the
		// SCSS timestamps alone skip the rebuild and the plugin styles are
		// never compiled. installed.json is the set the build must reflect.
		$css  = $this->dir . '/assets/css/app.css';
		$this->write('vendor/sy/bootstrap-article/scss/article.scss', 'body{}');
		touch($this->dir . '/vendor/sy/bootstrap-article/scss/article.scss', time() - 7200);
		$this->write('vendor/composer/installed.json', '[]');
		touch($this->dir . '/vendor/composer/installed.json', time() - 7200);
		$this->write('assets/css/app.css', 'compiled');
		touch($css, time() - 3600);

		$this->assertFalse(\sy_needs_build($this->dir . '/vendor', $css));

		// composer require: the dependency set is newer than the last build.
		touch($this->dir . '/vendor/composer/installed.json', time());
		$this->assertTrue(\sy_needs_build($this->dir . '/vendor', $css));
	}

	public function testNeedsBuildCoversTheCoreScss() {
		// The build compiles vendor/sy/bootstrap/scss too, yet "bootstrap" is
		// not a plugin: the "bootstrap-*" convention excludes it, so it needs
		// its own scan or an update of the core package is never compiled.
		$css = $this->dir . '/assets/css/app.css';
		$this->write('assets/css/app.css', 'compiled');
		$this->assertFalse(\sy_needs_build($this->dir . '/vendor', $css));

		$this->write('vendor/sy/bootstrap/scss/toolbar.scss', '#toolbar{}');
		touch($this->dir . '/vendor/sy/bootstrap/scss/toolbar.scss', time() + 3600);
		$this->assertTrue(\sy_needs_build($this->dir . '/vendor', $css));
	}

	public function testDbCommandsCoverCoreAndEveryPluginSchema() {
		$this->writeJson('composer.json', ['config' => ['vendor-dir' => 'vendor']]);
		mkdir($this->dir . '/protected/sql', 0777, true);
		mkdir($this->dir . '/vendor/sy/bootstrap-article/sql', 0777, true);
		mkdir($this->dir . '/vendor/sy/bootstrap-wysiwyg', 0777, true);

		$commands = \sy_db_commands($this->dir, $this->dir . '/vendor', [], 'info');

		$this->assertSame(['core', 'plugin article'], array_column($commands, 'label'));
		$this->assertStringContainsString("--sql '" . $this->dir . "/protected/sql' --task 'info'", $commands[0]['command']);
		$this->assertStringContainsString('-table=flyway_article_history', $commands[1]['command']);
		$this->assertStringContainsString("--task 'info'", $commands[1]['command']);
	}

	public function testDbRefusesToRunOnAnUnconfiguredProject() {
		$this->writeJson('composer.json', []);
		$GLOBALS['sy_run'] = function ($command, $tty) {
			$this->fail('no command must run: ' . $command);
		};

		$this->assertSame(2, \sy_db_run($this->dir, $this->dir . '/vendor', [], ['migrate']));
	}

	public function testConfiguredFollowsTheDeclaredDatabaseFile() {
		$this->assertFalse(\sy_configured($this->dir, []));

		$this->write('protected/conf/database.ini', "host=localhost\n");
		$this->assertTrue(\sy_configured($this->dir, []));

		$this->assertTrue(\sy_configured($this->dir, ['ini' => ['database' => ['file' => 'protected/conf/database.ini']]]));
		$this->assertFalse(\sy_configured($this->dir, ['ini' => ['database' => ['file' => 'conf/db.ini']]]));
	}

	public function testMissingIniFilesAreTheOnlyOnesProvisioned() {
		$this->write('protected/conf/database.ini', "host=localhost\n");
		$config = ['ini' => [
			'database' => ['file' => 'protected/conf/database.ini', 'input' => ['host' => ['question' => 'Host']]],
			'partners' => ['file' => 'protected/conf/partners.ini', 'input' => ['token' => ['question' => 'Token']]],
		]];

		$this->assertSame(['partners'], array_keys(\sy_ini_missing($this->dir, $config)));
	}

	public function testWritableDirectoriesAreCreatedAndOpenedToTheWebServer() {
		// The developer runs the installer, PHP-FPM runs as www-data: a
		// directory created under the developer umask stays 0755, the log file
		// cannot be created inside it, and the first write floods the page with
		// "mkdir(): Permission denied" and its "headers already sent" cascade.
		$config = ['writable' => ['protected/log', 'upload']];

		$this->assertSame(['writable: protected/log', 'writable: upload'], \sy_writable_run($this->dir, $config));
		$this->assertSame(0777, fileperms($this->dir . '/protected/log') & 0777);
		$this->assertSame(0777, fileperms($this->dir . '/upload') & 0777);

		// Idempotent: a directory already opened is not reported again.
		$this->assertSame([], \sy_writable_run($this->dir, $config));
	}

	public function testWritableDirectoriesAreRepairedWhenTheyAlreadyExist() {
		mkdir($this->dir . '/protected/log', 0755, true);

		$this->assertSame(['writable: protected/log'], \sy_writable_run($this->dir, ['writable' => ['protected/log']]));
		$this->assertSame(0777, fileperms($this->dir . '/protected/log') & 0777);
	}

	public function testWritableResolvesTheConstantTheProjectDeclares() {
		// UPLOAD_DIR is the project's, not composer.json's: recopying the path
		// here would drift the day the project moves its uploads.
		$this->write('protected/conf/conf.php', "<?php\ndefine('UPLOAD_DIR', __DIR__ . '/../../upload');\n");

		$this->assertSame(['writable: upload'], \sy_writable_run($this->dir, ['writable' => ['@UPLOAD_DIR']]));
		$this->assertSame(0777, fileperms($this->dir . '/upload') & 0777);
	}

	public function testWritableSkipsAConstantTheProjectDoesNotDeclare() {
		$this->write('protected/conf/conf.php', "<?php\ndefine('PROJECT', 'Project');\n");

		$this->assertSame([], \sy_writable_run($this->dir, ['writable' => ['@UPLOAD_DIR']]));
		$this->assertDirectoryDoesNotExist($this->dir . '/upload');
	}

	public function testWritableIgnoresAConstantPointingOutsideTheProject() {
		$outside = sys_get_temp_dir() . '/sy-upload-' . getmypid() . '-' . uniqid();
		$this->write('protected/conf/conf.php', "<?php\ndefine('UPLOAD_DIR', " . var_export($outside, true) . ");\n");

		$this->assertSame([], \sy_writable_run($this->dir, ['writable' => ['@UPLOAD_DIR']]));
		$this->assertDirectoryDoesNotExist($outside);
	}

	public function testWritableLeavesASymlinkedDirectoryAlone() {
		mkdir($this->dir . '/shared', 0755, true);
		symlink($this->dir . '/shared', $this->dir . '/upload');

		$this->assertSame([], \sy_writable_run($this->dir, ['writable' => ['upload']]));
		$this->assertSame(0755, fileperms($this->dir . '/shared') & 0777);
	}

	public function testWritableRefusesAPathOutsideTheProject() {
		$this->assertSame([], \sy_writable_run($this->dir, ['writable' => ['../escaped', '', '/']]));
		$this->assertDirectoryDoesNotExist(dirname($this->dir) . '/escaped');
	}

	public function testWritableDryRunPrintsInsteadOfCreating() {
		unset($GLOBALS['sy_quiet']);
		$GLOBALS['sy_dry_run'] = true;

		ob_start();
		$lines = \sy_writable_run($this->dir, ['writable' => ['protected/log']]);
		$out   = ob_get_clean();

		$this->assertSame([], $lines);
		$this->assertStringContainsString('chmod 0777 ' . $this->dir . '/protected/log', $out);
		$this->assertDirectoryDoesNotExist($this->dir . '/protected/log');
	}

	public function testProvisionRunsGeniniWithATtyThenTheInstallSteps() {
		$calls = [];
		$GLOBALS['sy_run'] = function ($command, $tty) use (&$calls) {
			$calls[] = [$command, $tty];
			return 0;
		};
		$config = [
			'ini'     => ['database' => ['file' => 'protected/conf/database.ini', 'input' => ['host' => ['question' => 'Host']]]],
			'install' => ['php protected/bin/seed.php'],
		];

		$this->assertSame(0, \sy_provision($this->dir, $this->dir . '/vendor', $config));
		$this->assertCount(2, $calls);
		$this->assertStringContainsString('genini', $calls[0][0]);
		$this->assertTrue($calls[0][1], 'genini must keep the terminal');
		$this->assertStringContainsString('seed.php', $calls[1][0]);
		$this->assertFalse($calls[1][1]);
	}

	public function testExecGivesTheChildOurDescriptorsWhenTheTerminalIsRequired() {
		// passthru() pipes the child stdout, so readline() in genini drops every
		// prompt while stdin still waits for the answer: the file descriptor
		// must be the same before and after the call.
		$probe = $this->dir . '/descriptor.txt';
		$child = escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg(
			'$s = fstat(STDOUT); file_put_contents(' . var_export($probe, true) . ', $s["dev"] . ":" . $s["ino"]);'
		);
		$parent = fstat(STDOUT);

		$this->assertSame(0, \sy_exec($child, true));
		$this->assertSame($parent['dev'] . ':' . $parent['ino'], file_get_contents($probe));
	}

	public function testExecReturnsTheExitCodeOfTheCommand() {
		$this->assertSame(0, \sy_exec('exit 0'));
		$this->assertSame(3, \sy_exec('exit 3'));
		$this->assertSame(0, \sy_exec('exit 0', true));
		$this->assertSame(4, \sy_exec('exit 4', true));
	}

	public function testInstallWarnsWhenTheBuildFails() {
		// A stopped Docker or a broken npm must not block the install: the
		// migrations still run, and the next install retries the build.
		$this->writeJson('composer.json', [
			'config' => ['vendor-dir' => 'vendor'],
			'extra'  => ['sy' => ['build' => 'gulp build']],
		]);
		$this->write('protected/conf/database.ini', "host=localhost\n");

		$commands = [];
		$GLOBALS['sy_run'] = function ($command, $tty) use (&$commands) {
			$commands[] = $command;
			return strpos($command, 'gulp') !== false ? 1 : 0;
		};
		unset($GLOBALS['sy_quiet']);

		ob_start();
		$code = \sy_install($this->dir);
		$out  = ob_get_clean();

		$this->assertSame(0, $code);
		$this->assertStringContainsString(
			'warning: build failed, assets/css/app.css unchanged (run sy build)',
			$out
		);
		// repair then migrate: the schema is not hostage of the asset build.
		$this->assertCount(2, array_values(array_filter($commands, fn ($c) => strpos($c, 'flyway') !== false)));
	}

	public function testExplicitBuildStillReturnsTheFailure() {
		$this->project();
		$GLOBALS['sy_run'] = function ($command, $tty) {
			return 1;
		};

		// The verb is explicit: the caller asked for a build, so it gets the
		// failure, where sy install only warns.
		$this->assertSame(1, \sy_main(['sy', 'build']));
	}

	public function testInstallIsIdempotent() {
		$this->writeJson('composer.json', [
			'config' => ['vendor-dir' => 'vendor'],
			'extra'  => ['sy' => ['build' => 'gulp build', 'writable' => ['protected/log']]],
		]);
		$this->write('protected/conf/database.ini', "host=localhost\n");
		$this->write('vendor/sy/bootstrap-wysiwyg/assets/js/wysiwyg.js', 'engine');
		$this->write('assets/css/app.css', 'compiled');
		touch($this->dir . '/assets/css/app.css', time() + 7200);

		$commands = [];
		$GLOBALS['sy_run'] = function ($command, $tty) use (&$commands) {
			$commands[] = $command;
			return 0;
		};

		$this->assertSame(0, \sy_install($this->dir));
		$this->assertSame(0777, fileperms($this->dir . '/protected/log') & 0777);
		$first = $commands;
		$commands = [];

		$this->assertSame(0, \sy_install($this->dir));

		// No second build, only the schema pass again.
		$this->assertSame([], array_values(array_filter($commands, fn ($c) => str_contains($c, 'gulp'))));
		$this->assertCount(2, $first);
		$this->assertCount(2, $commands);
	}

	public function testDoctorWarnsWhenAWritableDirectoryIsNotOpened() {
		$this->write('vendor/sy/bootstrap-wysiwyg/assets/js/wysiwyg.js', 'engine');
		$this->write('assets/js/wysiwyg.js', 'engine');
		$this->write('assets/css/app.css', 'compiled');
		mkdir($this->dir . '/protected/log', 0755, true);

		$report = \sy_doctor($this->dir, $this->dir . '/vendor', ['writable' => ['protected/log', 'upload']]);
		$out    = implode("\n", $report['lines']);

		$this->assertStringContainsString('warning: protected/log is not writable by the web server (run sy install)', $out);
		$this->assertStringContainsString('warning: upload missing (created on the next install)', $out);
		// Repaired by the next install, like a missing INI file: not a failure.
		$this->assertTrue($report['ok']);

		\sy_writable_run($this->dir, ['writable' => ['protected/log', 'upload']]);
		$report = \sy_doctor($this->dir, $this->dir . '/vendor', ['writable' => ['protected/log', 'upload']]);
		$this->assertStringContainsString('ok: protected/log', implode("\n", $report['lines']));
	}

	public function testDoctorFailsWhenAPluginAssetIsMissing() {
		$this->write('vendor/sy/bootstrap-wysiwyg/assets/js/wysiwyg.js', 'engine');
		$this->write('assets/css/app.css', 'compiled');

		$report = \sy_doctor($this->dir, $this->dir . '/vendor', []);
		$this->assertFalse($report['ok']);
		$this->assertStringContainsString('missing: sy/bootstrap-wysiwyg -> assets/js/wysiwyg.js', implode("\n", $report['lines']));

		$this->write('assets/js/wysiwyg.js', 'engine');
		$report = \sy_doctor($this->dir, $this->dir . '/vendor', []);
		$this->assertTrue($report['ok']);
	}

	public function testDoctorFailsWhenTheCompiledCssIsMissing() {
		$this->write('vendor/sy/bootstrap-wysiwyg/assets/js/wysiwyg.js', 'engine');
		$this->write('assets/js/wysiwyg.js', 'engine');

		$report = \sy_doctor($this->dir, $this->dir . '/vendor', []);
		$this->assertFalse($report['ok']);
		$this->assertStringContainsString('missing: assets/css/app.css', implode("\n", $report['lines']));
	}

	public function testDoctorWarnsWhenTheCompiledCssIsStale() {
		$this->write('vendor/sy/bootstrap-wysiwyg/assets/js/wysiwyg.js', 'engine');
		$this->write('assets/js/wysiwyg.js', 'engine');
		$this->write('assets/css/app.css', 'compiled');
		touch($this->dir . '/assets/css/app.css', time() - 3600);

		// Installed after the build, with the older dates of its dist archive:
		// the timestamps look fine, the styles are not in the compiled CSS.
		$this->write('vendor/sy/bootstrap-article/scss/article.scss', 'body{}');
		touch($this->dir . '/vendor/sy/bootstrap-article/scss/article.scss', time() - 7200);
		$this->write('vendor/composer/installed.json', '[]');
		touch($this->dir . '/vendor/composer/installed.json', time());

		$report = \sy_doctor($this->dir, $this->dir . '/vendor', []);
		$this->assertStringContainsString(
			'warning: assets/css/app.css is older than a plugin SCSS or an installed package (run sy build)',
			implode("\n", $report['lines'])
		);
		// The next install fixes it: a warning, not a failure.
		$this->assertTrue($report['ok']);

		touch($this->dir . '/assets/css/app.css', time());
		$report = \sy_doctor($this->dir, $this->dir . '/vendor', []);
		$this->assertStringNotContainsString('warning: assets/css/app.css', implode("\n", $report['lines']));
	}

	public function testUnknownOptionIsRejected() {
		$this->assertSame(2, \sy_main(['sy', 'install', '--nope']));
	}

	public function testUnknownVerbPrintsTheUsage() {
		ob_start();
		$code = \sy_main(['sy', 'nope']);
		$out  = ob_get_clean();

		$this->assertSame(2, $code);
		$this->assertStringContainsString('sy — project installer', $out);
	}

	public function testPluginsInstalledThroughASymlinkAreDiscovered() {
		$this->write('packages/bootstrap-article/assets/js/a.js', 'asset');
		mkdir($this->dir . '/vendor/sy', 0777, true);
		symlink($this->dir . '/packages/bootstrap-article', $this->dir . '/vendor/sy/bootstrap-article');

		$this->assertSame(['article'], array_keys(\sy_plugins($this->dir . '/vendor')));
		$this->assertSame(['sync: sy/bootstrap-article (1 files)'], \sy_sync($this->dir, $this->dir . '/vendor'));
	}

	public function testRootIsFoundFromTheComposerBinDirectory() {
		$this->writeJson('composer.json', []);
		mkdir($this->dir . '/protected/vendor/bin', 0777, true);
		mkdir($this->dir . '/protected/vendor/sy/bootstrap/bin', 0777, true);
		$this->writeJson('protected/vendor/sy/bootstrap/composer.json', ['name' => 'sy/bootstrap']);

		$GLOBALS['_composer_bin_dir'] = $this->dir . '/protected/vendor/bin';

		$this->assertSame($this->dir, \sy_root());
	}

	/**
	 * Minimal project wired like eater: nested vendor, one plugin with sql,
	 * a configuration file so the project counts as configured.
	 */
	private function project(): void {
		$this->writeJson('composer.json', [
			'config' => ['vendor-dir' => 'protected/vendor'],
			'extra'  => ['sy' => ['build' => 'gulp build']],
		]);
		mkdir($this->dir . '/protected/vendor/bin', 0777, true);
		mkdir($this->dir . '/protected/vendor/sy/bootstrap-article/sql', 0777, true);
		mkdir($this->dir . '/protected/sql', 0777, true);
		$this->write('protected/conf/database.ini', "host=localhost\n");
		$GLOBALS['_composer_bin_dir'] = $this->dir . '/protected/vendor/bin';
	}

	public function testPlanPrintsTheCommandsInsteadOfRunningThem() {
		$this->project();
		unset($GLOBALS['sy_quiet']);

		ob_start();
		$code = \sy_main(['sy', 'plan']);
		$out  = ob_get_clean();

		// No flyway binary exists in this fixture: a real install would fail.
		$this->assertSame(0, $code);
		$this->assertStringContainsString('db repair: core', $out);
		$this->assertStringContainsString("--task 'migrate'", $out);
		$this->assertStringContainsString('-table=flyway_article_history', $out);
	}

	public function testModifiersAreAcceptedAsPositionalTokens() {
		$this->project();
		unset($GLOBALS['sy_quiet']);

		ob_start();
		$code = \sy_main(['sy', 'install', 'quiet', 'no-db', 'no-build', 'no-templates']);
		$out  = ob_get_clean();

		$this->assertSame(0, $code);
		$this->assertSame('', $out);
	}

	public function testDbKeepsItsPositionalTask() {
		$this->project();
		$commands = [];
		$GLOBALS['sy_run'] = function ($command, $tty) use (&$commands) {
			$commands[] = $command;
			return 0;
		};

		$this->assertSame(0, \sy_main(['sy', 'db', 'info']));

		$this->assertCount(2, $commands);
		$this->assertStringContainsString("--task 'info'", $commands[0]);
		$this->assertStringContainsString('flyway_article_history', $commands[1]);
	}

	public function testDryRunIsAModifierOfEveryVerb() {
		$this->project();
		unset($GLOBALS['sy_quiet'], $GLOBALS['sy_dry_run']);

		ob_start();
		$install = \sy_main(['sy', 'install', 'dry-run']);
		$out     = ob_get_clean();
		$this->assertSame(0, $install);
		$this->assertStringContainsString("db migrate: core", $out);

		ob_start();
		$db  = \sy_main(['sy', 'db', 'info', 'dry-run']);
		$out = ob_get_clean();
		$this->assertSame(0, $db);
		$this->assertStringContainsString("--task 'info'", $out);
		$this->assertStringContainsString('db info: plugin article', $out);
	}

	public function testPlanIsAnAbbreviationOfInstallDryRun() {
		$this->project();
		unset($GLOBALS['sy_quiet'], $GLOBALS['sy_dry_run']);

		ob_start();
		$plan = \sy_main(['sy', 'plan']);
		$out  = ob_get_clean();

		$this->assertSame(0, $plan);
		$this->assertStringContainsString('db repair: core', $out);
	}

	private function write(string $relative, string $content): void {
		$file = $this->dir . '/' . $relative;
		if (!is_dir(dirname($file))) mkdir(dirname($file), 0777, true);
		file_put_contents($file, $content);
	}

	private function writeJson(string $relative, array $data): void {
		$this->write($relative, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
	}

	private function removeDirectory(string $dir): void {
		// is_link() first: a path repository installed with symlink: true must
		// be unlinked, never followed, or the cleanup would delete the target.
		if (is_link($dir) or is_file($dir)) {
			unlink($dir);
			return;
		}
		if (!is_dir($dir)) return;

		foreach (scandir($dir) ?: [] as $entry) {
			if ($entry === '.' or $entry === '..') continue;
			$path = $dir . '/' . $entry;
			if (is_link($path) or is_file($path)) {
				unlink($path);
				continue;
			}
			$this->removeDirectory($path);
		}

		rmdir($dir);
	}

}
