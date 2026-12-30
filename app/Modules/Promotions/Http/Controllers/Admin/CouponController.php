<?php

namespace App\Modules\Promotions\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Product;
use App\Modules\Categories\Models\Category;
use App\Modules\Customers\Models\Customer;
use App\Modules\Promotions\Contracts\CouponReportContract;
use App\Modules\Promotions\Contracts\CouponRepositoryContract;
use App\Modules\Promotions\Enums\CouponType;
use App\Modules\Promotions\Http\Requests\StoreCouponRequest;
use App\Modules\Promotions\Http\Requests\UpdateCouponRequest;
use App\Modules\Promotions\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function __construct(
        private readonly CouponRepositoryContract $coupons,
        private readonly CouponReportContract $reports,
    ) {}

    public function index(Request $request): View
    {
        abort_unless(auth('web')->user()?->can('promotions.view'), 403);

        return view('admin.promotions.coupons.index', [
            'coupons' => $this->coupons->paginate(
                $request->string('q')->toString() ?: null,
                $request->string('status')->toString() ?: null,
            ),
            'filters' => [
                'q' => $request->string('q')->toString(),
                'status' => $request->string('status')->toString(),
            ],
            'breadcrumbs' => [['label' => 'Promotions']],
        ]);
    }

    public function create(): View
    {
        abort_unless(auth('web')->user()?->can('promotions.manage'), 403);

        return view('admin.promotions.coupons.create', [
            'types' => CouponType::cases(),
            'products' => Product::query()->orderBy('name')->limit(200)->get(['id', 'name']),
            'categories' => Category::query()->orderBy('name')->limit(200)->get(['id', 'name']),
            'customers' => Customer::query()->orderBy('name')->limit(200)->get(['id', 'name', 'email']),
            'breadcrumbs' => [
                ['label' => 'Promotions', 'url' => route('admin.promotions.coupons.index')],
                ['label' => 'Create coupon'],
            ],
        ]);
    }

    public function store(StoreCouponRequest $request): RedirectResponse
    {
        $coupon = $this->coupons->create($request->validated());

        return redirect()
            ->route('admin.promotions.coupons.edit', $coupon)
            ->with('status', 'Coupon created.');
    }

    public function edit(Coupon $coupon): View
    {
        abort_unless(auth('web')->user()?->can('promotions.view'), 403);

        $coupon->load(['products:id,name', 'categories:id,name', 'customers:id,name,email']);

        return view('admin.promotions.coupons.edit', [
            'coupon' => $coupon,
            'types' => CouponType::cases(),
            'products' => Product::query()->orderBy('name')->limit(200)->get(['id', 'name']),
            'categories' => Category::query()->orderBy('name')->limit(200)->get(['id', 'name']),
            'customers' => Customer::query()->orderBy('name')->limit(200)->get(['id', 'name', 'email']),
            'report' => $this->reports->summary($coupon),
            'usages' => $this->reports->usages($coupon),
            'breadcrumbs' => [
                ['label' => 'Promotions', 'url' => route('admin.promotions.coupons.index')],
                ['label' => $coupon->code],
            ],
        ]);
    }

    public function update(UpdateCouponRequest $request, Coupon $coupon): RedirectResponse
    {
        $this->coupons->update($coupon, $request->validated());

        return redirect()
            ->route('admin.promotions.coupons.edit', $coupon)
            ->with('status', 'Coupon updated.');
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        abort_unless(auth('web')->user()?->can('promotions.manage'), 403);

        $this->coupons->delete($coupon);

        return redirect()
            ->route('admin.promotions.coupons.index')
            ->with('status', 'Coupon deleted.');
    }
}
