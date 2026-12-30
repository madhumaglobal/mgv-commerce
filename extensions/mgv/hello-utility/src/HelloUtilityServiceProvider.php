<?php

namespace Mgv\HelloUtility;

use App\Extensions\ExtensionServiceProvider;
use Illuminate\Support\Facades\Route;

class HelloUtilityServiceProvider extends ExtensionServiceProvider
{
    public function extensionId(): string
    {
        return 'mgv/hello-utility';
    }

    public function register(): void
    {
        $configPath = dirname(__DIR__).'/config/hello.php';

        if (is_file($configPath)) {
            /** @var array<string, mixed> $config */
            $config = require $configPath;
            $this->mergeExtensionConfig($config);
        }

        $this->app->singleton(HelloGreeter::class, function () {
            return new HelloGreeter((string) config('extensions.mgv.hello-utility.greeting', 'Hello'));
        });
    }

    public function boot(): void
    {
        $this->loadExtensionMigrations(dirname(__DIR__).'/database/migrations');

        if (! $this->extensionIsActive()) {
            return;
        }

        if ($this->app->routesAreCached()) {
            return;
        }

        Route::middleware('web')
            ->prefix('extensions/hello-utility')
            ->group(function () {
                Route::get('/', function (HelloGreeter $greeter) {
                    return response()->json([
                        'extension' => $this->extensionId(),
                        'message' => $greeter->greet(),
                    ]);
                })->name('extensions.hello-utility.index');
            });
    }
}
