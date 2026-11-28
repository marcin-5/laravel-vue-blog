<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateAppearanceFontsRequest;
use Illuminate\Http\RedirectResponse;

class AppearanceController extends Controller
{
    public function update(UpdateAppearanceFontsRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->validated());
        $user->save();

        return to_route('appearance');
    }
}
