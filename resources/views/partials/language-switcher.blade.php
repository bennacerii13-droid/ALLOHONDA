<div class="language-switcher">
    <label class="sr-only" for="{{ $id }}">{{ __('Choose language') }}</label>
    <select id="{{ $id }}" class="language-switch" data-language-switch aria-label="{{ __('Choose language') }}">
        <option value="en" @selected(app()->isLocale('en'))>EN</option>
        <option value="fr" @selected(app()->isLocale('fr'))>FR</option>
        <option value="ar" @selected(app()->isLocale('ar'))>AR</option>
    </select>
</div>
