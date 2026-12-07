<?php

use App\Models\Customer;
use App\Models\Level;
use App\Models\Setting;
use App\Models\TransLaundryPickup;
use App\Models\TransOrder;
use App\Models\TransOrderDetail;
use App\Models\TypeOfService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createTrackingActor(string $roleName = 'Administrator', string $email = 'admin-track@test.com'): User
{
    $level = Level::firstOrCreate(['level_name' => $roleName]);

    return User::create([
        'id_level' => $level->id,
        'name' => $roleName.' User',
        'email' => $email,
        'password' => bcrypt('password123'),
    ]);
}

function createSampleOrderForTracking(array $overrides = []): TransOrder
{
    $customer = Customer::create([
        'customer_name' => $overrides['customer_name'] ?? 'Rian Hidayat',
        'phone' => $overrides['phone'] ?? '081234567890',
        'address' => $overrides['address'] ?? 'Jl. Rahasia Pelanggan No. 99',
    ]);

    $service = TypeOfService::create([
        'service_name' => $overrides['service_name'] ?? 'Cuci dan Gosok',
        'price' => 5500,
    ]);

    $order = TransOrder::create([
        'id_customer' => $customer->id,
        'order_code' => $overrides['order_code'] ?? 'LAUNDRY-20261207-0093',
        'order_date' => $overrides['order_date'] ?? '2026-12-07',
        'order_end_date' => $overrides['order_end_date'] ?? '2026-12-09',
        'order_status' => $overrides['order_status'] ?? 1,
        'order_pay' => $overrides['order_pay'] ?? null,
        'order_change' => $overrides['order_change'] ?? null,
        'payment_method' => $overrides['payment_method'] ?? null,
        'tax_percentage' => $overrides['tax_percentage'] ?? 10,
        'tax_amount' => $overrides['tax_amount'] ?? 720,
        'total' => $overrides['total'] ?? 7900,
    ]);

    TransOrderDetail::create([
        'id_order' => $order->id,
        'id_service' => $service->id,
        'qty' => $overrides['qty'] ?? 1.3,
        'subtotal' => $overrides['subtotal'] ?? 7200,
        'notes' => $overrides['item_notes'] ?? 'Catatan internal kasir rahasia',
    ]);

    if (($overrides['order_status'] ?? 1) === 4) {
        TransLaundryPickup::create([
            'id_order' => $order->id,
            'id_customer' => $customer->id,
            'pickup_date' => '2026-12-09',
            'notes' => 'Catatan pickup internal',
        ]);
    }

    return $order->fresh(['customer', 'details.service', 'pickup']);
}

test('tracking api returns sanitized order payload across all statuses and preserves db rounding', function (int $statusCode, string $expectedLabel, int $expectedStep, bool $expectedCompleted) {
    createSampleOrderForTracking([
        'order_code' => 'LAUNDRY-20261207-010'.$statusCode,
        'order_status' => $statusCode,
        'order_pay' => $statusCode === 4 ? 10000 : null,
        'order_change' => $statusCode === 4 ? 2100 : null,
        'payment_method' => $statusCode === 4 ? 'QRIS' : null,
    ]);

    $response = $this->getJson('/api/v1/orders/laundry-20261207-010'.$statusCode);

    $response->assertSuccessful()
        ->assertHeader('Pragma', 'no-cache')
        ->assertJsonPath('data.order_code', 'LAUNDRY-20261207-010'.$statusCode)
        ->assertJsonPath('data.customer_name_masked', 'R*** H******')
        ->assertJsonPath('data.status.code', $statusCode)
        ->assertJsonPath('data.status.label', $expectedLabel)
        ->assertJsonPath('data.status.step', $expectedStep)
        ->assertJsonPath('data.status.total_steps', 5)
        ->assertJsonPath('data.status.is_completed', $expectedCompleted)
        ->assertJsonPath('data.summary.subtotal', 7200)
        ->assertJsonPath('data.summary.tax_percentage', 10)
        ->assertJsonPath('data.summary.tax_amount', 720)
        ->assertJsonPath('data.summary.total', 7900)
        ->assertJsonPath('data.items.0.service_name', 'Cuci dan Gosok')
        ->assertJsonPath('data.items.0.qty', 1.3)
        ->assertJsonPath('data.items.0.subtotal', 7200)
        ->assertJsonMissingPath('data.items.0.notes')
        ->assertDontSee('081234567890')
        ->assertDontSee('Jl. Rahasia Pelanggan No. 99')
        ->assertDontSee('Catatan internal kasir rahasia')
        ->assertDontSee('Catatan pickup internal');

    expect((string) $response->headers->get('Cache-Control'))->toContain('no-store');
})->with([
    'baru' => [0, 'Baru', 1, false],
    'dicuci' => [1, 'Dicuci', 2, false],
    'disetrika' => [2, 'Disetrika', 3, false],
    'siap diambil' => [3, 'Siap Diambil', 4, false],
    'sudah diambil' => [4, 'Sudah Diambil', 5, true],
]);

test('tracking api treats partial payment below total as unpaid', function () {
    createSampleOrderForTracking([
        'order_code' => 'LAUNDRY-20261207-0201',
        'order_pay' => 5000,
        'total' => 7900,
        'payment_method' => 'Cash',
    ]);

    $this->getJson('/api/v1/orders/LAUNDRY-20261207-0201')
        ->assertSuccessful()
        ->assertJsonPath('data.payment.is_paid', false)
        ->assertJsonPath('data.payment.status_label', 'Belum Lunas')
        ->assertJsonPath('data.payment.method', null);
});

test('tracking api returns 404 json for missing, invalid, or soft-deleted orders', function () {
    $softDeleted = createSampleOrderForTracking([
        'order_code' => 'LAUNDRY-20261207-0301',
    ]);
    $softDeleted->delete();

    $this->get('/api/v1/orders/LAUNDRY-20261207-9999')
        ->assertNotFound()
        ->assertHeader('Content-Type', 'application/json')
        ->assertJsonStructure(['message']);

    $this->get('/api/v1/orders/LAUNDRY-20261207-0301')
        ->assertNotFound()
        ->assertHeader('Content-Type', 'application/json');

    $this->get('/api/v1/orders/ab')
        ->assertNotFound()
        ->assertHeader('Content-Type', 'application/json');
});

test('tracking api enforces rate limit with 429 json', function () {
    createSampleOrderForTracking(['order_code' => 'LAUNDRY-20261207-0401']);

    for ($i = 0; $i < 20; $i++) {
        $this->getJson('/api/v1/orders/LAUNDRY-20261207-0401')->assertSuccessful();
    }

    $this->getJson('/api/v1/orders/LAUNDRY-20261207-0401')->assertTooManyRequests();
});

test('store profile api returns public store identity and cors restricts origins', function () {
    Setting::updateOrCreate(['key' => 'store_name'], ['value' => 'Aqua Express']);
    Setting::updateOrCreate(['key' => 'store_phone'], ['value' => '0812-0000-9999']);

    $allowedResponse = $this->withHeaders([
        'Origin' => 'https://imamramahermawan.my.id',
    ])->getJson('/api/v1/store-profile');

    $allowedResponse->assertSuccessful()
        ->assertHeader('Access-Control-Allow-Origin', 'https://imamramahermawan.my.id')
        ->assertJsonPath('data.store_name', 'Aqua Express')
        ->assertJsonPath('data.store_phone', '0812-0000-9999')
        ->assertJsonStructure(['data' => ['store_name', 'store_address', 'store_phone', 'store_city', 'logo_url']]);

    $blockedResponse = $this->withHeaders([
        'Origin' => 'https://evil.example',
    ])->getJson('/api/v1/store-profile');

    $blockedResponse->assertSuccessful();
    expect($blockedResponse->headers->get('Access-Control-Allow-Origin'))->toBeNull();
});

test('public track page renders cleanly without auth, staff login button, or demo chips', function () {
    createSampleOrderForTracking([
        'order_code' => 'LAUNDRY-20261207-0501',
        'order_status' => 3,
    ]);

    config(['app.demo_mode' => true]);
    $this->get('/track')
        ->assertSuccessful()
        ->assertSee('Lacak Status Cucian')
        ->assertDontSee('Login Staf')
        ->assertDontSee('Contoh kode:')
        ->assertDontSee('LAUNDRY-20261207-0501');

    $this->get('/track?code=LAUNDRY-20261207-0501')
        ->assertSuccessful()
        ->assertSee('LAUNDRY-20261207-0501')
        ->assertSee('R*** H******')
        ->assertSee('Siap Diambil')
        ->assertSee('Cuci dan Gosok')
        ->assertSee('7.900')
        ->assertDontSee('081234567890')
        ->assertDontSee('Jl. Rahasia Pelanggan No. 99')
        ->assertDontSee('Catatan internal kasir rahasia');

    $this->get('/track?code=TIDAK-ADA-999')
        ->assertSuccessful()
        ->assertSee('Pesanan Tidak Ditemukan');

    $this->get('/')->assertSuccessful()->assertSee(route('track.index'));
});

test('whatsapp links and thermal print receipt include tracking link, qr code, and store identity', function () {
    $admin = createTrackingActor('Administrator', 'admin-wa-qr@test.com');

    Setting::updateOrCreate(['key' => 'store_name'], ['value' => 'Aqua Laundry Pusat']);
    Setting::updateOrCreate(['key' => 'store_address'], ['value' => 'Jl. Sudirman No. 88, Jakarta']);
    Setting::updateOrCreate(['key' => 'store_phone'], ['value' => '0812-8888-7777']);
    Setting::clearStoreProfileCache();

    $order = createSampleOrderForTracking([
        'order_code' => 'LAUNDRY-20261207-0601',
        'order_status' => 3,
    ]);

    $expectedTrackUrl = route('track.index', ['code' => $order->order_code]);
    $encodedTrackUrl = urlencode($expectedTrackUrl);

    $this->actingAs($admin)->get('/transaction')
        ->assertSuccessful()
        ->assertSee($encodedTrackUrl, false)
        ->assertSee(urlencode('Aqua Laundry Pusat'), false)
        ->assertSee(urlencode('0812-8888-7777'), false);

    $this->actingAs($admin)->get('/pickup')
        ->assertSuccessful()
        ->assertSee($encodedTrackUrl, false)
        ->assertSee(urlencode('Siap Diambil'), false);

    $this->actingAs($admin)->get("/transaction/{$order->id}/print")
        ->assertSuccessful()
        ->assertSee('nota-qr-code')
        ->assertSee($expectedTrackUrl)
        ->assertSee('qrcode-generator');
});
