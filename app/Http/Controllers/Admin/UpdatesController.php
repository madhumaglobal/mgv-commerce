<?php

namespace App\Http\Controllers\Admin;

use App\Core\Upgrade\ReleaseUpdater;
use App\Core\Version\ApplicationVersion;
use App\Exceptions\UpdateException;
use App\Http\Controllers\Controller;
use App\Services\MgOne\InstallationReport;
use App\Services\MgOne\UpdateCheck;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class UpdatesController extends Controller
{
    public function __construct(
        private readonly UpdateCheck $updates,
        private readonly InstallationReport $installations,
        private readonly ApplicationVersion $version,
        private readonly ReleaseUpdater $updater,
    ) {}

    public function index(): View
    {
        $availableUpdate = $this->updates->available();
        $installedVersion = $this->version->current();

        return view('admin.updates.index', [
            'installedVersion' => $installedVersion,
            'availableUpdate' => $availableUpdate,
            'breadcrumbs' => [
                ['label' => 'Updates'],
            ],
        ]);
    }

    public function check(): RedirectResponse
    {
        $this->updates->forget();
        $this->installations->forget();
        $this->updates->available();
        $this->installations->report();

        return redirect()
            ->route('admin.updates.index')
            ->with('status', 'Checked for a new release.');
    }

    public function install(): RedirectResponse
    {
        $update = $this->updates->available();

        if ($update === null) {
            return redirect()
                ->route('admin.updates.index')
                ->with('error', 'There is no update to install.');
        }

        try {
            $this->updater->install($update['version']);
        } catch (UpdateException $exception) {
            return redirect()
                ->route('admin.updates.index')
                ->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            Log::error('Release install failed: '.$exception->getMessage());

            return redirect()
                ->route('admin.updates.index')
                ->with('error', 'The update could not be installed. Nothing was changed.');
        }

        $this->updates->forget();
        $this->installations->forget();

        return redirect()
            ->route('admin.updates.index')
            ->with('status', 'MGV Commerce '.$update['version'].' is installed. A backup of the previous release was saved first.');
    }
}
