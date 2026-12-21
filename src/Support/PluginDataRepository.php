<?php

namespace InterNACHI\Modular\Support;

use Illuminate\Support\Collection;
use InterNACHI\Modular\PluginRegistry;
use InterNACHI\Modular\Plugins\Plugin;

class PluginDataRepository
{
	protected static array $remembered = [];
	
	public static function forgetRemembered(): void
	{
		static::$remembered = [];
	}
	
	public function __construct(
		protected array $data,
		protected PluginRegistry $registry,
		protected FinderFactory $finders,
		protected ?string $remember_key = null,
	) {
	}
	
	public function all(): array
	{
		foreach ($this->registry->all() as $plugin) {
			$this->get($plugin);
		}
		
		return $this->data;
	}
	
	public function reset(): void
	{
		$this->data = [];
		
		static::forgetRemembered();
	}
	
	/** @param class-string<Plugin> $name */
	public function get(string $name): Collection
	{
		$this->data[$name] ??= $this->discover($name);
		
		return collect($this->data[$name]);
	}
	
	/** @param class-string<Plugin> $name */
	protected function discover(string $name): iterable
	{
		if (null === $this->remember_key) {
			return $this->registry->get($name)->discover($this->finders);
		}
		
		// Remembered discoveries are stored as arrays (just like the cache file) so that
		// lazy plugin results don't search the filesystem again on every future read
		return static::$remembered[$this->remember_key][$name] ??= Collection::make($this->registry->get($name)->discover($this->finders))->toArray();
	}
}
