<?php

namespace App\Core\Install\Http\Controllers;

use App\Core\Install\Http\Requests\AdminAccountRequest;
use App\Core\Install\Http\Requests\ApplicationConfigRequest;
use App\Core\Install\Http\Requests\DatabaseConfigRequest;
use App\Core\Install\Http\Requests\StoreConfigRequest;
use App\Core\Install\InstallationState;
use App\Core\Install\Installer;
use App\Core\Install\InstallException;
use App\Core\Install\InstallSteps;
use App\Http\Controllers\Controller;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class InstallController extends Controller
{
    public function __construct(
        private readonly Installer $installer,
        private readonly InstallationState $state,
    ) {}

    public function welcome(): View
    {
        return $this->stepView(InstallSteps::WELCOME);
    }

    public function acceptWelcome(): RedirectResponse
    {
        return $this->runStep(function () {
            $this->installer->acceptWelcome();
        }, InstallSteps::REQUIREMENTS);
    }

    public function requirements(): View
    {
        $this->assertCanAccess(InstallSteps::REQUIREMENTS);

        return $this->stepView(InstallSteps::REQUIREMENTS, [
            'report' => $this->installer->serverRequirements(),
        ]);
    }

    public function passRequirements(): RedirectResponse
    {
        return $this->runStep(function () {
            $this->installer->passRequirements();
        }, InstallSteps::EXTENSIONS);
    }

    public function extensions(): View
    {
        $this->assertCanAccess(InstallSteps::EXTENSIONS);

        return $this->stepView(InstallSteps::EXTENSIONS, [
            'report' => $this->installer->extensionRequirements(),
        ]);
    }

    public function passExtensions(): RedirectResponse
    {
        return $this->runStep(function () {
            $this->installer->passExtensions();
        }, InstallSteps::PERMISSIONS);
    }

    public function permissions(): View
    {
        $this->assertCanAccess(InstallSteps::PERMISSIONS);

        return $this->stepView(InstallSteps::PERMISSIONS, [
            'report' => $this->installer->permissionRequirements(),
        ]);
    }

    public function passPermissions(): RedirectResponse
    {
        return $this->runStep(function () {
            $this->installer->passPermissions();
        }, InstallSteps::DATABASE);
    }

    public function database(): View
    {
        $this->assertCanAccess(InstallSteps::DATABASE);

        return $this->stepView(InstallSteps::DATABASE, [
            'database' => $this->state->publicSnapshot()['database'] ?? [
                'connection' => 'mysql',
                'host' => '127.0.0.1',
                'port' => '3306',
                'database' => '',
            ],
        ]);
    }

    public function saveDatabase(DatabaseConfigRequest $request): RedirectResponse
    {
        return $this->runStep(function () use ($request) {
            $this->installer->saveDatabaseConfig($request->validated());
        }, InstallSteps::DATABASE_TEST);
    }

    public function databaseTest(): View
    {
        $this->assertCanAccess(InstallSteps::DATABASE_TEST);

        return $this->stepView(InstallSteps::DATABASE_TEST, [
            'database' => $this->state->publicSnapshot()['database'] ?? [],
        ]);
    }

    public function runDatabaseTest(Request $request): RedirectResponse|JsonResponse
    {
        try {
            $result = $this->installer->testDatabaseConnection();
        } catch (InstallException $exception) {
            return $this->failure($request, $exception->getMessage());
        }

        // Never include credentials in the response payload.
        $payload = [
            'ok' => $result['ok'],
            'message' => $result['message'],
        ];

        if ($request->expectsJson()) {
            return response()->json($payload, $result['ok'] ? 200 : 422);
        }

        if (! $result['ok']) {
            return back()->withErrors(['database' => $result['message']]);
        }

        return redirect()->route('install.migrate')->with('status', $result['message']);
    }

    public function migrate(): View
    {
        $this->assertCanAccess(InstallSteps::MIGRATE);

        return $this->stepView(InstallSteps::MIGRATE);
    }

    public function runMigrations(): RedirectResponse
    {
        return $this->runStep(function () {
            $this->installer->runMigrations();
        }, InstallSteps::STORE);
    }

    public function store(): View
    {
        $this->assertCanAccess(InstallSteps::STORE);

        return $this->stepView(InstallSteps::STORE, [
            'store' => $this->state->get('store', [
                'name' => config('mgv.store.name'),
                'email' => config('mgv.store.email'),
                'currency' => config('mgv.store.currency'),
                'locale' => config('mgv.store.locale'),
                'timezone' => config('mgv.store.timezone'),
                'country' => config('mgv.store.country'),
            ]),
        ]);
    }

    public function saveStore(StoreConfigRequest $request): RedirectResponse
    {
        return $this->runStep(function () use ($request) {
            $this->installer->configureStore($request->validated());
        }, InstallSteps::ADMIN);
    }

    public function admin(): View
    {
        $this->assertCanAccess(InstallSteps::ADMIN);

        return $this->stepView(InstallSteps::ADMIN);
    }

    public function saveAdmin(AdminAccountRequest $request): RedirectResponse
    {
        return $this->runStep(function () use ($request) {
            $this->installer->createAdmin($request->validated());
        }, InstallSteps::APPLICATION);
    }

    public function application(): View
    {
        $this->assertCanAccess(InstallSteps::APPLICATION);

        return $this->stepView(InstallSteps::APPLICATION, [
            'application' => $this->state->get('application', [
                'app_name' => config('app.name', 'MGV Commerce'),
                'app_url' => config('app.url'),
                'debug' => false,
            ]),
        ]);
    }

    public function saveApplication(ApplicationConfigRequest $request): RedirectResponse
    {
        return $this->runStep(function () use ($request) {
            $this->installer->configureApplication($request->validated());
        }, InstallSteps::COMPLETE);
    }

    public function complete(): View
    {
        $this->assertCanAccess(InstallSteps::COMPLETE);

        return $this->stepView(InstallSteps::COMPLETE);
    }

    public function finish(): RedirectResponse
    {
        try {
            $summary = $this->installer->complete();
        } catch (InstallException $exception) {
            return back()->withErrors(['install' => $exception->getMessage()]);
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors(['install' => 'Installation could not be completed. Check the logs and try again.']);
        }

        return redirect('/')
            ->with('status', 'MGV Commerce installed successfully.')
            ->with('install_summary', $summary);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function stepView(string $step, array $data = []): View
    {
        return view('install.'.$step, array_merge([
            'steps' => InstallSteps::all(),
            'currentStep' => $step,
            'state' => $this->state->publicSnapshot(),
            'appName' => config('mgv.name', 'MGV Commerce'),
            'version' => config('mgv.version'),
        ], $data));
    }

    private function assertCanAccess(string $step): void
    {
        if ($this->state->isCompleted($step) || $this->state->canAccess($step)) {
            return;
        }

        $fallback = $this->state->currentStep() ?: InstallSteps::WELCOME;

        throw new HttpResponseException(
            redirect()->route('install.'.$this->routeName($fallback))
        );
    }

    /**
     * @param  callable(): void  $callback
     */
    private function runStep(callable $callback, string $nextRoute): RedirectResponse
    {
        try {
            $callback();
        } catch (InstallException $exception) {
            return back()->withErrors(['install' => $exception->getMessage()]);
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors(['install' => 'This installation step failed. Please review the error logs.']);
        }

        return redirect()->route('install.'.$this->routeName($nextRoute));
    }

    private function failure(Request $request, string $message): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'message' => $message], 422);
        }

        return back()->withErrors(['database' => $message]);
    }

    private function routeName(string $step): string
    {
        return match ($step) {
            InstallSteps::DATABASE_TEST => 'database-test',
            default => $step,
        };
    }
}
