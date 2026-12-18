<?php

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\Webhook;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** Settings → API & webhooks: REST API tokens, outgoing webhooks and the API reference. */
class IntegrationController extends Controller
{
    public function index()
    {
        return view('studio.integrations.index', [
            'tokens' => ApiToken::query()->with('creator')->latest('id')->get(),
            'webhooks' => Webhook::query()->latest('id')->get(),
        ]);
    }

    public function storeToken(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'abilities' => ['required', 'array', 'min:1'],
            'abilities.*' => ['string', Rule::in(ApiToken::ABILITIES)],
            'expires_at' => ['nullable', 'date', 'after:today'],
        ], ['abilities.required' => __('Choose at least one permission.')]);

        [, $plain] = ApiToken::issue(
            $data['name'],
            $data['abilities'],
            isset($data['expires_at']) ? Carbon::parse($data['expires_at'])->endOfDay() : null,
            $request->user(),
        );

        // The plain token is shown once, on the next page only.
        return redirect()->route('studio.integrations.index')
            ->with('success', __('API token created.'))
            ->with('new_token', ['name' => $data['name'], 'token' => $plain]);
    }

    public function revokeToken(ApiToken $token)
    {
        if (! $token->isRevoked()) {
            $token->forceFill(['revoked_at' => now()])->save();
        }

        return back()->with('success', __('API token revoked. Requests using it are now refused.'));
    }

    public function docs()
    {
        return view('studio.integrations.docs', ['events' => Webhook::eventOptions()]);
    }
}
