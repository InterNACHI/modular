<?php

namespace InterNACHI\Modular\Tests;

use Illuminate\Support\Collection;
use InterNACHI\Modular\Console\Commands\ModulesCache;
use InterNACHI\Modular\Console\Commands\ModulesClear;
use InterNACHI\Modular\PluginRegistry;
use InterNACHI\Modular\Plugins\ModulesPlugin;
use InterNACHI\Modular\Plugins\Plugin;
use InterNACHI\Modular\Support\Cache;
use InterNACHI\Modular\Support\FinderFactory;
use InterNACHI\Modular\Support\PluginDataRepository;
use InterNACHI\Modular\Tests\Concerns\PreloadsAppModules;

class PluginDataRepositoryTest extends TestCase
{
	use PreloadsAppModules;
	
	protected bool $remember_discoveries = true;
	
	protected string $modules_directory = 'app-modules';
	
	protected function setUp(): void
	{
		PluginDataRepository::forgetRemembered();
		CountingPlugin::$discoveries = 0;
		
		parent::setUp();
		
		$this->beforeApplicationDestroyed(fn() => $this->app->make(Cache::class)->clear());
	}
	
	protected function tearDown(): void
	{
		parent::tearDown();
		
		PluginDataRepository::forgetRemembered();
	}
	
	public function test_discoveries_are_remembered_for_new_applications(): void
	{
		$this->assertSame(['discovery' => 1], $this->discover());
		$this->assertArrayHasKey('test-module', $this->discover(ModulesPlugin::class));
		
		$this->refreshApplication();
		
		$this->assertSame(['discovery' => 1], $this->discover());
		$this->assertArrayHasKey('test-module', $this->discover(ModulesPlugin::class));
		$this->assertSame(1, CountingPlugin::$discoveries);
	}
	
	public function test_discoveries_are_not_remembered_unless_enabled(): void
	{
		$this->remember_discoveries = false;
		$this->refreshApplication();
		
		$this->assertSame(['discovery' => 1], $this->discover());
		
		$this->refreshApplication();
		
		$this->assertSame(['discovery' => 2], $this->discover());
	}
	
	public function test_discoveries_are_remembered_per_modules_directory(): void
	{
		$this->assertSame(['discovery' => 1], $this->discover());
		
		$this->modules_directory = 'other-modules';
		$this->refreshApplication();
		
		$this->assertSame(['discovery' => 2], $this->discover());
		
		$this->modules_directory = 'app-modules';
		$this->refreshApplication();
		
		$this->assertSame(['discovery' => 1], $this->discover());
	}
	
	public function test_modules_clear_forgets_remembered_discoveries(): void
	{
		$this->assertSame(['discovery' => 1], $this->discover());
		
		$this->artisan(ModulesClear::class);
		
		$this->assertSame(['discovery' => 2], $this->discover());
		
		$this->refreshApplication();
		
		$this->assertSame(['discovery' => 2], $this->discover());
	}
	
	public function test_modules_cache_discovers_again(): void
	{
		$this->assertSame(['discovery' => 1], $this->discover());
		
		$this->registerCountingPlugin();
		$this->artisan(ModulesCache::class);
		
		$cache = require $this->app->bootstrapPath('cache/app-modules.php');
		
		$this->assertSame(['discovery' => 2], $cache[CountingPlugin::class]);
	}
	
	public function test_cache_file_takes_precedence_over_remembered_discoveries(): void
	{
		$this->assertSame(['discovery' => 1], $this->discover());
		
		$this->app->make(Cache::class)->write([CountingPlugin::class => ['discovery' => 'cached']]);
		$this->refreshApplication();
		
		$this->assertSame(['discovery' => 'cached'], $this->discover());
		$this->assertSame(1, CountingPlugin::$discoveries);
	}
	
	protected function resolveApplicationConfiguration($app)
	{
		parent::resolveApplicationConfiguration($app);
		
		$app['config']['app-modules.remember_discoveries'] = $this->remember_discoveries;
		$app['config']['app-modules.modules_directory'] = $this->modules_directory;
	}
	
	protected function registerCountingPlugin(): void
	{
		$this->app->make(PluginRegistry::class)->add(CountingPlugin::class);
	}
	
	/** @param class-string<Plugin> $plugin */
	protected function discover(string $plugin = CountingPlugin::class): array
	{
		$this->registerCountingPlugin();
		
		return $this->app->make(PluginDataRepository::class)->get($plugin)->all();
	}
}

class CountingPlugin extends Plugin
{
	public static int $discoveries = 0;
	
	public function discover(FinderFactory $finders): iterable
	{
		return ['discovery' => ++static::$discoveries];
	}
	
	public function handle(Collection $data): void
	{
	}
}
