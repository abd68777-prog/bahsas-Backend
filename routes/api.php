<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/*
| API v1 — the contract with the dashboard (Next.js) and mobile (Expo) teams.
| Every route here will sit behind VerifyClerkToken + EnsureActiveUser
| and a Policy (CLAUDE.md §3). Any change in shape is reported to them first.
*/
Route::prefix('v1')->group(function () {
    /**
     * فحص الخادم
     *
     * يتأكد أن الخادم يعمل وأن قاعدة البيانات تستجيب. لا يحتاج توكن.
     *
     * @group النظام
     *
     * @unauthenticated
     *
     * @response 200 {"status": "ok"}
     */
    Route::get('health', function () {
        DB::select('SELECT 1');

        return response()->json(['status' => 'ok']);
    })->name('health');

    // Signed-in, registered and active accounts only (CLAUDE.md §3).
    // Each route also gets a Policy. POST /me/register uses `clerk` alone.
    Route::middleware(['clerk', 'active'])->group(function () {
        //
    });
});
