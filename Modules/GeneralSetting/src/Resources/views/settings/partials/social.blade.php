@php
    $oldSocialSettings = old('settings', []);
    $socialLinks = old('social_links_present')
        ? (is_array($oldSocialSettings) ? ($oldSocialSettings['general.social_links'] ?? []) : [])
        : fn_get_setting('general.social_links', []);
    $socialLinks = is_array($socialLinks) ? array_values($socialLinks) : [];
@endphp
<section id="tab-social" class="tab-panel hidden" data-social-settings>
    <div class="header py-2">
        <h2 class="text-xl font-semibold">Social media</h2>
        <p class="text-gray-600">Add a social media type and its full profile link. You can use a suggested type or enter your own.</p>
    </div>
    <input type="hidden" name="social_links_present" value="1">
    <datalist id="social-media-types">
        @foreach(['Instagram', 'Facebook', 'TikTok', 'X', 'LinkedIn', 'YouTube'] as $type)
            <option value="{{ $type }}"></option>
        @endforeach
    </datalist>
    <div data-social-rows data-next-index="{{ count($socialLinks) }}">
        @foreach($socialLinks as $index => $link)
            <div class="social-setting-row" data-social-row>
                <div><label class="custom-label" for="social-type-{{ $index }}">Type</label><input id="social-type-{{ $index }}" name="settings[general.social_links][{{ $index }}][type]" value="{{ is_string($link['type'] ?? null) ? $link['type'] : '' }}" type="text" list="social-media-types" maxlength="50" required class="input-field w-full" placeholder="e.g. Instagram"></div>
                <div><label class="custom-label" for="social-url-{{ $index }}">Link</label><input id="social-url-{{ $index }}" name="settings[general.social_links][{{ $index }}][url]" value="{{ is_string($link['url'] ?? null) ? $link['url'] : '' }}" type="url" maxlength="2048" pattern="https?://.+" required class="input-field w-full" placeholder="https://www.instagram.com/your-profile"></div>
                <button type="button" class="btn" data-remove-social aria-label="Remove social media link">Remove</button>
            </div>
        @endforeach
    </div>
    <p data-social-empty class="text-gray-500 py-4" @if($socialLinks) hidden @endif>No social media links added yet.</p>
    <p data-social-status role="status" aria-live="polite" class="text-sm text-gray-500 my-3"></p>
    @foreach($errors->getMessages() as $field => $messages)
        @if(str_starts_with($field, 'settings.general.social_links'))
            @foreach($messages as $message)<p class="error-message">{{ $message }}</p>@endforeach
        @endif
    @endforeach
    <button type="button" class="btn btn-primary my-4" data-add-social>Add social link</button>
    <template data-social-row-template>
        <div class="social-setting-row" data-social-row>
            <div><label class="custom-label" for="social-type-__INDEX__">Type</label><input id="social-type-__INDEX__" name="settings[general.social_links][__INDEX__][type]" type="text" list="social-media-types" maxlength="50" required class="input-field w-full" placeholder="e.g. Instagram"></div>
            <div><label class="custom-label" for="social-url-__INDEX__">Link</label><input id="social-url-__INDEX__" name="settings[general.social_links][__INDEX__][url]" type="url" maxlength="2048" pattern="https?://.+" required class="input-field w-full" placeholder="https://www.instagram.com/your-profile"></div>
            <button type="button" class="btn" data-remove-social aria-label="Remove social media link">Remove</button>
        </div>
    </template>
</section>
@once
<style>
    .social-setting-row { display:grid; grid-template-columns:minmax(140px,1fr) minmax(200px,2fr) auto; gap:16px; align-items:end; padding:20px 0; border-bottom:1px solid #e5e7eb; }
    .social-setting-row > div { min-width:0; }
    .social-setting-row button { color:#b42318; min-height:42px; }
    @media(max-width:640px) { .social-setting-row { grid-template-columns:minmax(0,1fr); gap:12px; } .social-setting-row button { justify-self:start; } }
</style>
@endonce
