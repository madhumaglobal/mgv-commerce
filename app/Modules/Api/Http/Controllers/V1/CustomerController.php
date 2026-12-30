<?php

namespace App\Modules\Api\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Api\Http\Resources\CustomerResource;
use App\Modules\Api\Support\ApiQuery;
use App\Modules\Api\Support\ApiResponse;
use App\Modules\Customers\Contracts\CustomerRepositoryContract;
use App\Modules\Customers\Models\Customer;
use App\Modules\Customers\Support\UniqueCustomerPhone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class CustomerController extends Controller
{
    public function __construct(private readonly CustomerRepositoryContract $customers) {}

    public function index(Request $request): JsonResponse
    {
        if (! $request->user() instanceof User) {
            return ApiResponse::error('Forbidden.', 403, code: 'forbidden');
        }

        $filters = [
            'q' => $request->string('q')->toString() ?: null,
        ];

        $paginator = $this->customers->paginate(
            $filters,
            ApiQuery::perPage($request),
        );

        return ApiResponse::success(CustomerResource::collection($paginator));
    }

    public function show(Request $request, Customer $customer): JsonResponse
    {
        $actor = $request->user();

        if ($actor instanceof Customer && (string) $actor->id !== (string) $customer->id) {
            return ApiResponse::error('Customer not found.', 404, code: 'not_found');
        }

        if (! $actor instanceof User && ! $actor instanceof Customer) {
            return ApiResponse::error('Forbidden.', 403, code: 'forbidden');
        }

        $customer->load('addresses');

        return ApiResponse::success(new CustomerResource($customer));
    }

    public function store(Request $request): JsonResponse
    {
        if (! $request->user() instanceof User) {
            return ApiResponse::error('Forbidden.', 403, code: 'forbidden');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:customers,email'],
            'phone' => ['nullable', 'string', 'max:50', new UniqueCustomerPhone],
            'password' => ['required', 'string', Password::defaults()],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $customer = $this->customers->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => $validated['password'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return ApiResponse::created(new CustomerResource($customer));
    }

    public function update(Request $request, Customer $customer): JsonResponse
    {
        if (! $request->user() instanceof User) {
            return ApiResponse::error('Forbidden.', 403, code: 'forbidden');
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('customers', 'email')->ignore($customer->id)],
            'phone' => ['nullable', 'string', 'max:50', new UniqueCustomerPhone($customer->id)],
            'password' => ['nullable', 'string', Password::defaults()],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $payload = $validated;
        if ($request->has('is_active')) {
            $payload['is_active'] = $request->boolean('is_active');
        }

        if (empty($payload['password'] ?? null)) {
            unset($payload['password']);
        }

        $customer = $this->customers->update($customer, $payload);

        return ApiResponse::success(new CustomerResource($customer));
    }
}
