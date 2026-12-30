<?php

namespace App\Modules\Reports\Support;

use App\Modules\Orders\Enums\OrderStatus;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Shared query helpers for aggregate-only commerce reporting.
 */
final class ReportQuery
{
    public static function orderDateColumn(): string
    {
        return 'COALESCE(orders.placed_at, orders.created_at)';
    }

    public static function applyPeriod(Builder $query, ReportPeriod $period, ?string $tableAlias = 'orders'): Builder
    {
        $column = $tableAlias === 'orders'
            ? self::orderDateColumn()
            : "COALESCE({$tableAlias}.placed_at, {$tableAlias}.created_at)";

        return $query
            ->whereRaw("{$column} >= ?", [$period->from->toDateTimeString()])
            ->whereRaw("{$column} <= ?", [$period->to->toDateTimeString()]);
    }

    /**
     * Orders that count toward sales volume (excludes cancelled).
     * Refunded orders remain included so gross sales reflect original bookings;
     * refunds are subtracted separately for net revenue.
     */
    public static function salesOrders(ReportPeriod $period): Builder
    {
        $query = DB::table('orders')
            ->where('orders.status', '!=', OrderStatus::Cancelled->value);

        return self::applyPeriod($query, $period);
    }

    public static function dateBucketExpression(string $granularity, string $column = 'COALESCE(orders.placed_at, orders.created_at)'): string
    {
        $driver = DB::connection()->getDriverName();

        return match ($granularity) {
            ReportPeriod::GRANULARITY_WEEK => $driver === 'sqlite'
                ? "strftime('%Y-%W', {$column})"
                : "DATE_FORMAT({$column}, '%x-%v')",
            ReportPeriod::GRANULARITY_MONTH => $driver === 'sqlite'
                ? "strftime('%Y-%m', {$column})"
                : "DATE_FORMAT({$column}, '%Y-%m')",
            default => $driver === 'sqlite'
                ? "strftime('%Y-%m-%d', {$column})"
                : "DATE({$column})",
        };
    }

    public static function decimal(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '0.0000';
        }

        return number_format((float) $value, 4, '.', '');
    }
}
