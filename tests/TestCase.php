<?php

namespace Tests;

use App\Models\Community;
use App\Models\IncomingReceipt;
use App\Models\User;
use App\Services\IncomingReceiptService;
use Database\Seeders\AchievementRuleSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function centralReviewer(): User
    {
        return User::factory()->create()->assignRole('super-admin');
    }

    /** Snapshot of a pending receipt submitted before all new top ups moved to CEO. */
    protected function nextReceiptUsesHistoricalBank(Community $community): void
    {
        $armed = true;
        IncomingReceipt::creating(static function (IncomingReceipt $receipt) use ($community, &$armed): void {
            if (! $armed || $receipt->community_id !== $community->id) {
                return;
            }
            $armed = false;
            $service = app(IncomingReceiptService::class);
            $receipt->custodian_key = $service->custodianKey($community, 'member');
            $receipt->collector_snapshot = $service->collectorSnapshot($community, 'member');
        });
    }

    // Restore migration-owned reference data after DatabaseTruncation as well as migrate:fresh.
    protected $seeder = AchievementRuleSeeder::class;
}
