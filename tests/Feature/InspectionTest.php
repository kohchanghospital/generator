<?php

use App\Models\Checklist;
use App\Models\Generator;
use App\Models\Inspection;
use App\Models\InspectionChecklist;
use App\Models\User;

function makeGenerator(array $attrs = []): Generator
{
    return Generator::create($attrs + [
        'machine_code' => 'GEN-' . uniqid(),
        'asset_no' => 'A-1',
        'asset_name' => "เครื่อง O'Brien\nบรรทัดสอง",
        'brand' => 'X',
        'detail' => "line1\nline2 'quote'",
        'is_active' => 1,
    ]);
}

function resultsPayload(int $status = 1): array
{
    return Checklist::pluck('id')->mapWithKeys(fn ($id) => [$id => ['status' => $status, 'remark' => null]])->all();
}

test('guests are redirected from protected pages', function () {
    foreach (['/dashboard', '/inspection', '/inspection/exception', '/generator', '/checklist', '/inspection/calendar'] as $url) {
        $this->get($url)->assertRedirect('/login');
    }
    $this->get('/calendar')->assertNotFound();
});

test('all main pages render for a logged in user', function () {
    $user = User::factory()->create();
    $generator = makeGenerator();
    $inspection = Inspection::create([
        'inspection_date' => now()->toDateString(),
        'inspection_time' => '08:00',
        'generator_id' => $generator->id,
        'user_id' => $user->id,
    ]);
    InspectionChecklist::create(['inspection_id' => $inspection->id, 'checklist_id' => Checklist::first()->id, 'status' => 2]);

    $this->actingAs($user);
    foreach (['/dashboard', '/inspection', '/inspection/exception', '/generator', '/checklist', '/inspection/calendar', "/inspection/{$inspection->id}/view"] as $url) {
        $this->get($url)->assertOk();
    }
    $this->getJson("/inspection/{$inspection->id}")->assertOk()->assertJsonPath('id', $inspection->id);
});

test('generator values with quotes and newlines are safely encoded for Alpine', function () {
    $user = User::factory()->create();
    makeGenerator();

    $html = $this->actingAs($user)->get('/generator')->assertOk()->getContent();

    // @js เข้ารหัส ' และขึ้นบรรทัดใหม่ ไม่ให้หลุดออกจาก string ของ JavaScript
    expect($html)->not->toContain("detail: 'line1")
        ->and($html)->not->toContain("line2 'quote'")
        ->and($html)->toContain('JSON.parse(');
});

test('an inspection can be created with a generated number', function () {
    $user = User::factory()->create();
    $generator = makeGenerator();

    $this->actingAs($user)->post('/inspection', [
        'inspection_date' => now()->toDateString(),
        'inspection_time' => '09:30',
        'generator_id' => $generator->id,
        'results' => resultsPayload(1),
    ])->assertRedirect('/inspection')->assertSessionHas('toast_type', 'create');

    $inspection = Inspection::first();
    expect($inspection->inspection_no)->toStartWith('INS-' . now()->year . '-')
        ->and($inspection->checklistResults()->count())->toBe(Checklist::count());
});

test('invalid inspection input returns validation errors instead of a generic toast', function () {
    $user = User::factory()->create();
    $generator = makeGenerator();

    $this->actingAs($user)->from('/inspection')->post('/inspection', [
        'inspection_date' => now()->addDays(3)->toDateString(),
        'inspection_time' => '09:30',
        'generator_id' => $generator->id,
        'results' => [999999 => ['status' => 1]],
    ])->assertRedirect('/inspection')->assertSessionHasErrors(['inspection_date']);

    $this->actingAs($user)->from('/inspection')->post('/inspection', [
        'inspection_date' => now()->toDateString(),
        'inspection_time' => '09:30',
        'generator_id' => $generator->id,
        'results' => [999999 => ['status' => 1]],
    ])->assertSessionHasErrors(['results']);

    expect(Inspection::count())->toBe(0);
});

test('inspection list can be filtered', function () {
    $user = User::factory()->create();
    $g1 = makeGenerator(['machine_code' => 'AAA']);
    $g2 = makeGenerator(['machine_code' => 'BBB']);
    $i1 = Inspection::create(['inspection_date' => '2026-01-10', 'inspection_time' => '08:00', 'generator_id' => $g1->id, 'user_id' => $user->id]);
    $i2 = Inspection::create(['inspection_date' => '2026-02-10', 'inspection_time' => '08:00', 'generator_id' => $g2->id, 'user_id' => $user->id]);

    $this->actingAs($user)->get('/inspection?generator_id=' . $g2->id)
        ->assertOk()->assertSee($i2->inspection_no)->assertDontSee($i1->inspection_no);

    $this->actingAs($user)->get('/inspection?date_from=2026-01-01&date_to=2026-01-31')
        ->assertOk()->assertSee($i1->inspection_no)->assertDontSee($i2->inspection_no);
});

test('per_page is limited to allowed values', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/inspection?per_page=1000000')
        ->assertOk()
        ->assertViewHas('lists', fn ($lists) => $lists->perPage() === 20);
});

test('calendar pdf rejects an invalid month', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->from('/inspection/calendar')
        ->get('/inspection/calendar/report?mode=custom&month=13&year=2026')
        ->assertSessionHasErrors('month');
});

test('duplicate generator machine code is rejected', function () {
    $user = User::factory()->create();
    makeGenerator(['machine_code' => 'DUP']);

    $this->actingAs($user)->from('/generator')->post('/generator', [
        'machine_code' => 'DUP', 'asset_no' => 'A', 'asset_name' => 'B', 'brand' => 'C', 'is_active' => 1,
    ])->assertSessionHasErrors('machine_code');
});
