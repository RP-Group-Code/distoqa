<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    public function test_web_errors_show_recovery_actions_and_keep_their_status(): void
    {
        Route::get('/test-errors/{status}', fn (int $status) => abort($status, 'Internal detail'));

        foreach ([400, 404, 419, 429, 500, 503] as $status) {
            $this->get("/test-errors/$status")->assertStatus($status)
                ->assertSeeText("DistoQA · $status")->assertSeeText('Kembali ke menu')
                ->assertSeeText('Muat data terbaru')->assertDontSeeText('Internal detail');
        }

        Route::get('/test-failure', fn () => throw new \RuntimeException('Private diagnostic'));
        $this->get('/test-failure')->assertStatus(500)->assertSeeText('Terjadi gangguan sistem')
            ->assertDontSee('Private diagnostic');
    }

    public function test_locked_update_links_to_list_and_json_keeps_its_format(): void
    {
        Route::put('/test-lock', fn () => abort(403, 'Transaksi berstatus Approved atau Post tidak dapat diedit.'))
            ->name('sales-orders.test-lock');

        $this->put('/test-lock')->assertForbidden()->assertSeeText('Transaksi berstatus Approved atau Post tidak dapat diedit.')
            ->assertSee('href="'.route('sales-orders.index').'"', false)->assertDontSee('href="'.url('/test-lock').'"', false);
        $this->putJson('/test-lock')->assertForbidden()->assertJsonStructure(['message']);
    }
}
