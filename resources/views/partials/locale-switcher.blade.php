<form method="POST" action="{{ route('locale.update') }}" class="flex items-center">
    @csrf
    <input type="hidden" name="locale" value="{{ app()->getLocale() === 'tr' ? 'en' : 'tr' }}">
    <button type="submit" class="flex h-8 items-center gap-1 rounded-lg px-2 text-caption-1-semibold text-text-secondary hover:bg-background-secondary-hover hover:text-text-primary" title="{{ __('Change language') }}">
        <i class="ri-translate-2 text-[16px] leading-none"></i>{{ strtoupper(app()->getLocale() === 'tr' ? 'en' : 'tr') }}
    </button>
</form>
