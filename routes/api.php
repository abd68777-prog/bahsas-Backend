<?php

use Illuminate\Support\Facades\Route;

/*
| API v1 — the contract with the dashboard (Next.js) and mobile (Expo) teams.
| Every route here will sit behind VerifyClerkToken + EnsureActiveUser
| and a Policy (CLAUDE.md §3). Any change in shape is reported to them first.
*/
Route::prefix('v1')->group(function () {
    //
});
