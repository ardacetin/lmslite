<?php

namespace App\Http\Controllers\Studio;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LifecycleMailer;
use App\Services\UserImport;
use App\Support\MailSettings;
use App\Support\Spreadsheet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Add many users at once from pasted text or an Excel/CSV file. */
class UserImportController extends Controller
{
    public function create()
    {
        return view('studio.users.import', ['tab' => request('tab') === 'file' ? 'file' : 'paste']);
    }

    /** Empty .xlsx with the expected columns. */
    public function template()
    {
        return Spreadsheet::download('kullanici-sablonu.xlsx', [
            __('Users') => [
                'headers' => [__('Full name'), __('Email')],
                'widths' => [32, 36],
                'rows' => [],
            ],
        ]);
    }

    public function preview(Request $request, UserImport $import)
    {
        $request->validate([
            'source' => ['required', Rule::in(['paste', 'file'])],
            'text' => ['nullable', 'required_if:source,paste', 'string', 'max:200000'],
            'file' => ['nullable', 'required_if:source,file', 'file', 'max:5120', 'mimes:xlsx,csv,txt'],
        ], [
            'text.required_if' => __('Paste at least one row.'),
            'file.required_if' => __('Choose an Excel or CSV file.'),
        ]);

        try {
            $raw = $request->input('source') === 'file' ? $import->rowsFromFile($request->file('file')) : $import->rowsFromText((string) $request->input('text'));
        } catch (\Throwable $e) {
            report($e);
            throw ValidationException::withMessages(['file' => __('The file could not be read. Use the template or save it as .xlsx.')]);
        }

        $rows = $import->check($raw);
        if ($rows === []) {
            throw ValidationException::withMessages([$request->input('source') === 'file' ? 'file' : 'text' => __('No users were found. Each row needs a full name and an email address.')]);
        }
        if (count($rows) > UserImport::MAX_ROWS) {
            throw ValidationException::withMessages([$request->input('source') === 'file' ? 'file' : 'text' => __('At most :max users can be added at once.', ['max' => UserImport::MAX_ROWS])]);
        }

        MailSettings::refresh();

        return view('studio.users.import-preview', [
            'rows' => $rows,
            'counts' => collect($rows)->countBy('status'),
            'mailLive' => MailSettings::isLive(),
        ]);
    }

    public function store(Request $request, LifecycleMailer $mailer)
    {
        $data = $request->validate([
            'users' => ['required', 'array', 'max:'.UserImport::MAX_ROWS],
            'users.*.name' => ['required', 'string', 'max:255'],
            'users.*.email' => ['required', 'email', 'max:255'],
            'send_welcome' => ['required', 'boolean'],
        ]);

        $created = collect();
        $skipped = 0;
        foreach ($data['users'] as $row) {
            $email = mb_strtolower(trim($row['email']));
            if (User::query()->where('email', $email)->exists()) {
                $skipped++;

                continue;
            }
            $user = User::create(['name' => trim($row['name']), 'email' => $email, 'password' => Hash::make(Str::random(48))]);
            // Added by an administrator: the address does not need a separate confirmation.
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole(Role::Student->value);
            $created->push($user);
        }

        $sent = $failed = 0;
        if ($request->boolean('send_welcome') && $created->isNotEmpty()) {
            if (function_exists('set_time_limit')) {
                @set_time_limit(max(120, $created->count() * 3));
            }
            foreach ($created as $user) {
                $mailer->invitation($user) ? $sent++ : $failed++;
            }
        }

        $message = trans_choice(':count user added.|:count users added.', $created->count());
        if ($skipped) {
            $message .= ' '.trans_choice(':count was already registered and skipped.|:count were already registered and skipped.', $skipped);
        }
        if ($request->boolean('send_welcome')) {
            $message .= ' '.trans_choice('Welcome email sent to :count user.|Welcome email sent to :count users.', $sent);
        }

        $redirect = redirect()->route('studio.users.index')->with('success', $message);

        return $failed
            ? $redirect->with('error', trans_choice(':count welcome email could not be sent. See the email log.|:count welcome emails could not be sent. See the email log.', $failed))
            : $redirect;
    }
}
