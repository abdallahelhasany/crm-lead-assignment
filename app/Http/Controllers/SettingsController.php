<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSettingsRequest;
use App\Models\ApiKey;
use App\Services\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(Settings $settings): View
    {
        $this->authorize('manage-settings');

        return view('settings.edit', [
            'settings' => $settings->all(),
            'apiKeys' => ApiKey::query()->with('creator')->latest('id')->get(),
        ]);
    }

    public function update(UpdateSettingsRequest $request, Settings $settings): RedirectResponse
    {
        $this->authorize('manage-settings');

        $settings->put($request->validated());

        return back()->with('status', 'Routing settings saved. New assignments use them straight away.');
    }

    public function storeKey(Request $request): RedirectResponse
    {
        $this->authorize('manage-settings');

        $data = $request->validate(['name' => ['required', 'string', 'max:80']]);

        [$key, $plain] = ApiKey::issue($data['name'], $request->user());

        return back()
            ->with('status', 'API key "'.$key->name.'" created. Copy it now, it is shown only once.')
            ->with('new_api_key', $plain);
    }

    public function destroyKey(ApiKey $apiKey): RedirectResponse
    {
        $this->authorize('manage-settings');

        $name = $apiKey->name;
        $apiKey->delete();

        return back()->with('status', 'API key "'.$name.'" revoked.');
    }
}
