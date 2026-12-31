<?php

namespace Tests\Feature\Payments;

use App\Models\User;
use App\Modules\Payments\Models\CodSettlement;
use App\Modules\Payments\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CodSettlementRecordedByTest extends TestCase
{
    use RefreshDatabase;

    public function test_recorded_by_column_matches_integer_user_ids(): void
    {
        $type = strtolower(Schema::getColumnType('cod_settlements', 'recorded_by'));

        $this->assertStringContainsString('int', $type);
    }

    public function test_recorded_by_stores_the_admin_user_id(): void
    {
        $user = User::factory()->create();
        $payment = Payment::factory()->create();

        $settlement = CodSettlement::query()->create([
            'payment_id' => $payment->id,
            'order_id' => $payment->order_id,
            'type' => CodSettlement::TYPE_COLLECTED,
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'recorded_by' => $user->id,
            'recorded_at' => now(),
        ]);

        $this->assertSame($user->id, (int) $settlement->fresh()->recorded_by);
        $this->assertTrue($settlement->fresh()->recorder->is($user));
    }

    public function test_deleting_the_recorder_clears_recorded_by(): void
    {
        $user = User::factory()->create();
        $payment = Payment::factory()->create();
        $settlement = CodSettlement::query()->create([
            'payment_id' => $payment->id,
            'order_id' => $payment->order_id,
            'type' => CodSettlement::TYPE_COLLECTED,
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'recorded_by' => $user->id,
            'recorded_at' => now(),
        ]);

        $user->delete();

        $this->assertNull($settlement->fresh()->recorded_by);
        $this->assertDatabaseHas('cod_settlements', [
            'id' => $settlement->id,
            'recorded_by' => null,
        ]);
    }
}
