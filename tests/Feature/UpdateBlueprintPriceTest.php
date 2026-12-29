<?php

use App\Jobs\UpdateBlueprintPrice;
use App\Models\TrackedBlueprint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

it('registers a notification reading the price from the marketplace price object', function () {
    $this->actingAs(User::factory()->create(['ct_api_key' => 'test-key']));

    $listing = fn (int $id, int $cents): array => [
        'id' => $id,
        'blueprint_id' => 413201,
        'quantity' => 1,
        'price' => ['cents' => $cents, 'currency' => 'EUR'],
        'properties_hash' => ['condition' => 'Near Mint'],
        'user' => ['username' => 'seller', 'country_code' => 'IT', 'can_sell_sealed_with_ct_zero' => true],
    ];

    Http::fake([
        'api.cardtrader.com/*' => Http::response(['413201' => [$listing(1, 3990), $listing(2, 6000)]]),
    ]);

    $trackedBlueprint = TrackedBlueprint::create([
        'blueprint_id' => 413201,
        'blueprint_url' => 'https://www.cardtrader.com/it-IT/cards/413201',
        'price' => 45.00,
        'minimum_quantity' => 1,
        'conditions' => ['nm'],
        'languages' => ['it'],
        'ct_zero_only' => false,
    ]);

    (new UpdateBlueprintPrice($trackedBlueprint))->handle();

    $notifications = $trackedBlueprint->trackedBlueprintNotifications()->get();

    expect($notifications)->toHaveCount(1)
        ->and($notifications->first()->product_id)->toEqual(1)
        ->and($notifications->first()->price)->toEqual(39.9);
});
