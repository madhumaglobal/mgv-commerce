<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MgOne\VendorOfferCatalog;
use App\Services\MgOne\VendorSupportAccount;
use App\Services\MgOne\VendorSupportClient;
use App\Services\MgOne\VendorSupportException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupportController extends Controller
{
    public function __construct(
        protected VendorSupportClient $client,
        protected VendorSupportAccount $account,
        protected VendorOfferCatalog $offers,
    ) {}

    public function index(): View|RedirectResponse
    {
        $vendor = $this->vendor();

        if (! $this->client->portalApiReady()) {
            return view('admin.support.fallback', compact('vendor'));
        }

        if (! $this->account->isConnected()) {
            return view('admin.support.login', compact('vendor'));
        }

        $tickets = [];
        $loadError = null;

        try {
            $tickets = $this->account->tickets();
        } catch (VendorSupportException $e) {
            if ($e->isUnauthorized()) {
                return redirect()->route('admin.support.index')->with('error', $e->getMessage());
            }
            $loadError = $e->getMessage();
        }

        return view('admin.support.index', [
            'vendor' => $vendor,
            'account' => $this->account->user() ?? ['name' => 'Support account', 'email' => null],
            'tickets' => $tickets,
            'loadError' => $loadError,
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:191'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        try {
            $this->account->login($validated['email'], $validated['password']);
        } catch (VendorSupportException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.support.index')->with('status', 'You are signed in with your support account.');
    }

    public function connect(): RedirectResponse
    {
        return redirect()->away($this->account->startConnect());
    }

    public function callback(Request $request): RedirectResponse
    {
        $code = trim((string) $request->query('code', ''));
        $state = trim((string) $request->query('state', ''));

        if ($code === '' || $state === '') {
            return redirect()->route('admin.support.index')
                ->with('error', 'The support service did not return a sign-in code. Please try again.');
        }

        try {
            $this->account->completeConnect($code, $state);
        } catch (VendorSupportException $e) {
            return redirect()->route('admin.support.index')->with('error', $e->getMessage());
        }

        return redirect()->route('admin.support.index')->with('status', 'You are signed in with your support account.');
    }

    public function logout(): RedirectResponse
    {
        $this->account->disconnect();

        return redirect()->route('admin.support.index')->with('status', 'You are signed out of your support account.');
    }

    public function create(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->requireAccount()) {
            return $redirect;
        }

        $serviceSlug = trim((string) $request->query('service', ''));
        $service = $serviceSlug !== '' ? $this->offers->findService($serviceSlug) : null;

        return view('admin.support.create', [
            'vendor' => $this->vendor(),
            'account' => $this->account->user(),
            'service' => $service,
            'prefillSubject' => $service['name'] ?? '',
            'prefillBody' => isset($service['summary']) ? $service['summary']."\n\nPlease contact me about this for MGV Commerce." : '',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($redirect = $this->requireAccount()) {
            return $redirect;
        }

        $validated = $request->validate([
            'subject' => ['required', 'string', 'min:4', 'max:150'],
            'body' => ['required', 'string', 'min:10', 'max:5000'],
            'service' => ['nullable', 'string', 'max:64'],
        ]);

        $service = filled($validated['service'] ?? null)
            ? $this->offers->findService($validated['service'])
            : null;

        try {
            $ticket = $this->account->createTicket([
                'subject' => $validated['subject'],
                'body' => $validated['body'],
                'category' => $service ? 'service' : 'technical',
                'product_code' => config('mgone.product_code'),
                'metadata' => [
                    'site_url' => config('app.url'),
                    'product' => 'MGV Commerce',
                    'service' => $service['slug'] ?? null,
                    'service_name' => $service['name'] ?? null,
                ],
            ]);
        } catch (VendorSupportException $e) {
            if ($e->isUnauthorized()) {
                return redirect()->route('admin.support.index')->with('error', $e->getMessage());
            }

            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.support.show', $ticket['id'])
            ->with('status', 'Ticket '.($ticket['reference'] ?? '').' was created.');
    }

    public function show(string $ticket): View|RedirectResponse
    {
        if ($redirect = $this->requireAccount()) {
            return $redirect;
        }

        try {
            $record = $this->account->ticket($ticket);
        } catch (VendorSupportException $e) {
            return redirect()->route('admin.support.index')->with('error', $e->getMessage());
        }

        return view('admin.support.show', [
            'vendor' => $this->vendor(),
            'account' => $this->account->user(),
            'ticket' => $record,
        ]);
    }

    public function reply(Request $request, string $ticket): RedirectResponse
    {
        if ($redirect = $this->requireAccount()) {
            return $redirect;
        }

        $validated = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:5000'],
        ]);

        try {
            $this->account->reply($ticket, $validated['body']);
        } catch (VendorSupportException $e) {
            if ($e->isUnauthorized()) {
                return redirect()->route('admin.support.index')->with('error', $e->getMessage());
            }

            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.support.show', $ticket)->with('status', 'Your reply was added to the ticket.');
    }

    protected function requireAccount(): ?RedirectResponse
    {
        if (! $this->client->portalApiReady() || ! $this->account->isConnected()) {
            return redirect()->route('admin.support.index')
                ->with('error', 'Sign in with your support account to create tickets and see their progress.');
        }

        return null;
    }

    /**
     * @return array{name: string, login_url: string, tickets_url: string}
     */
    protected function vendor(): array
    {
        return [
            'name' => (string) config('mgone.vendor_name'),
            'login_url' => $this->client->portalLoginUrl(),
            'tickets_url' => $this->client->portalTicketsUrl(),
        ];
    }
}
