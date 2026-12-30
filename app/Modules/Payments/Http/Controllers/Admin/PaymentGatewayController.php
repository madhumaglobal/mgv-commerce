<?php

namespace App\Modules\Payments\Http\Controllers\Admin;

use App\Core\Support\Money;
use App\Http\Controllers\Controller;
use App\Modules\Payments\Contracts\PaymentGatewayRegistryContract;
use App\Modules\Payments\Enums\PaymentMode;
use App\Modules\Payments\Services\PaymentGatewaySettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentGatewayController extends Controller
{
    public function __construct(
        private readonly PaymentGatewayRegistryContract $registry,
        private readonly PaymentGatewaySettingsService $settings,
    ) {}

    public function index(): View
    {
        abort_unless(auth('web')->user()?->can('payments.view'), 403);

        return view('admin.payments.gateways.index', [
            'gateways' => $this->settings->catalog(),
            'breadcrumbs' => [['label' => 'Payment gateways']],
        ]);
    }

    public function edit(string $gateway): View
    {
        abort_unless(auth('web')->user()?->can('payments.view'), 403);
        abort_unless($this->registry->has($gateway), 404);

        $instance = $this->registry->get($gateway);
        $setting = $this->settings->for($gateway);
        $gatewaySettings = $setting->settings ?? [];

        if (isset($gatewaySettings['max_order_amount']) && $gatewaySettings['max_order_amount'] !== '' && $gatewaySettings['max_order_amount'] !== null) {
            $gatewaySettings['max_order_amount'] = Money::input((string) $gatewaySettings['max_order_amount']);
        }

        return view('admin.payments.gateways.edit', [
            'gateway' => $instance,
            'setting' => $setting,
            'schema' => $instance->configurationSchema(),
            'credentials' => $setting->maskedCredentials($instance->configurationSchema()->secretKeys()),
            'gatewaySettings' => $gatewaySettings,
            'breadcrumbs' => [
                ['label' => 'Payment gateways', 'url' => route('admin.payments.gateways.index')],
                ['label' => $instance->name()],
            ],
        ]);
    }

    public function update(Request $request, string $gateway): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('payments.manage'), 403);
        abort_unless($this->registry->has($gateway), 404);

        $instance = $this->registry->get($gateway);
        $fieldKeys = array_map(fn ($field) => $field->key, $instance->configurationSchema()->fields);
        $settingsKeys = array_map(fn ($field) => $field->key, $instance->configurationSchema()->settingsFields);

        $validated = $request->validate([
            'is_enabled' => ['sometimes', 'boolean'],
            'mode' => ['required', Rule::enum(PaymentMode::class)],
            'credentials' => ['nullable', 'array'],
            'credentials.*' => ['nullable', 'string', 'max:2000'],
            'settings' => ['nullable', 'array'],
            'settings.*' => ['nullable', 'string', 'max:2000'],
            'settings.max_order_amount' => ['nullable', 'regex:'.Money::INPUT_PATTERN],
        ]);

        $credentials = [];
        foreach ($fieldKeys as $key) {
            if ($request->has("credentials.$key")) {
                $credentials[$key] = $request->input("credentials.$key");
            }
        }

        $settings = [];
        foreach ($settingsKeys as $key) {
            if ($request->has("settings.$key")) {
                $settings[$key] = $request->input("settings.$key");
            }
        }

        $this->settings->update($gateway, [
            'is_enabled' => $request->boolean('is_enabled'),
            'mode' => $validated['mode'],
            'credentials' => $credentials,
            'settings' => $settings,
        ]);

        return redirect()
            ->route('admin.payments.gateways.edit', $gateway)
            ->with('status', 'Payment gateway settings saved.');
    }
}
