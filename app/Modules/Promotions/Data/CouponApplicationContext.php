<?php

namespace App\Modules\Promotions\Data;

final class CouponApplicationContext
{
    /**
     * @param  list<array{product_id: string, category_ids: list<string>, line_total: string}>  $lines
     * @param  list<string>  $existingCouponCodes
     */
    public function __construct(
        public readonly array $lines = [],
        public readonly ?string $customerId = null,
        public readonly array $existingCouponCodes = [],
    ) {}
}
