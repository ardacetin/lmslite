<x-layouts.app :title="__('Users')">
    <x-ui.page-header :title="__('Users')">
        <x-slot:actions><x-ui.button :href="route('studio.users.export', request()->only('q', 'role'))" variant="secondary" icon="ri-file-excel-2-line">{{ __('Export to Excel') }}</x-ui.button><x-ui.button :href="route('studio.users.import')" variant="secondary" icon="ri-group-line">{{ __('Add in bulk') }}</x-ui.button><x-ui.button type="button" icon="ri-user-add-line" x-data @click="$dispatch('open-modal', 'new-user')">{{ __('New user') }}</x-ui.button></x-slot:actions>
    </x-ui.page-header>
    <x-ui.card :padding="false" class="mt-6">
        <form method="GET" class="flex flex-col gap-2 border-b border-separator-border p-3 sm:flex-row">
            <x-ui.input name="q" size="small" icon="ri-search-line" :value="request('q')" :placeholder="__('Search…')" class="sm:w-64" />
            <div class="sm:w-48"><x-ui.select name="role" size="small" :options="\App\Enums\Role::options()" :value="request('role')" :placeholder="__('All roles')" onchange="this.form.submit()" /></div>
        </form>
        @if ($users->isEmpty())
            <x-ui.empty filterable icon="ri-user-line" :title="__('No users yet')" />
        @else
        <x-ui.table>
            <x-slot:head><th>{{ __('User') }}</th><th>{{ __('Roles') }}</th><th>{{ __('Courses') }}</th><th>{{ __('Joined') }}</th><th></th></x-slot:head>
            @foreach ($users as $user)
                <tr @class(['opacity-50' => ! $user->is_active])>
                    <td><div class="flex items-center gap-2"><x-ui.avatar :user="$user" size="sm" /><div><div class="text-body-medium text-text-primary">{{ $user->name }}</div><div class="text-caption-1-regular text-text-tertiary">{{ $user->email }}@if (! $user->email_verified_at) <span class="text-orange-500" title="{{ __('Email not verified') }}"><i class="ri-mail-close-line" aria-hidden="true"></i><span class="sr-only">{{ __('Email not verified') }}</span></span>@endif</div></div></div></td>
                    <td><div class="flex flex-wrap gap-1">@foreach ($user->roles as $role)@php $r = \App\Enums\Role::tryFrom($role->name); @endphp<x-ui.chip :color="$r?->color() ?? 'neutral'">{{ $r?->label() ?? $role->name }}</x-ui.chip>@endforeach</div></td>
                    <td class="tabular-nums">{{ $user->enrollments_count }}</td>
                    <td class="whitespace-nowrap text-text-secondary">{{ $user->created_at->translatedFormat('d M Y') }}</td>
                    <td class="text-end"><x-ui.button :href="route('studio.users.edit', $user)" variant="ghost" size="small" icon="ri-edit-line" icon-only>{{ __('Edit') }}</x-ui.button></td>
                </tr>
            @endforeach
        </x-ui.table>
        @endif
    </x-ui.card>
    {{ $users->links() }}

    <x-ui.modal name="new-user" :title="__('New user')" :show="$errors->any()">
        <form method="POST" action="{{ route('studio.users.store') }}" class="flex flex-col gap-3">
            @csrf
            <x-ui.input name="name" :label="__('Full name')" required />
            <x-ui.input name="email" type="email" :label="__('Email')" required />
            <x-ui.input name="password" type="password" :label="__('Password')" required />
            <div class="flex flex-wrap gap-3">
                @foreach (\App\Enums\Role::cases() as $role)
                    @continue($role === \App\Enums\Role::Student)
                    <x-ui.checkbox name="roles[]" :value="$role->value" :id="'new_role_'.$role->value" :label="$role->label()" />
                @endforeach
            </div>
            <div class="flex justify-end"><x-ui.button>{{ __('Create') }}</x-ui.button></div>
        </form>
    </x-ui.modal>
</x-layouts.app>
