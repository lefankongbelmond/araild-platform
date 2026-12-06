@php
  // Champs communs de la fiche d'une organisation (création et modification) — lot S2, 2026-12-07.
  $o = $org ?? null;
  $f = 'mt-1 h-10 w-full rounded-xl border border-ink/10 bg-white px-3 text-sm outline-none focus:border-pine focus:ring-4 focus:ring-pine/10';
@endphp
@unless ($o)
  <label class="block text-sm font-medium">{{ __('Type') }}<select name="type" required class="{{ $f }}">@foreach (\App\Models\Central\Organization::TYPES as $k => $label)<option value="{{ $k }}" @selected(old('type', request('type')) === $k)>{{ __($label) }}</option>@endforeach</select></label>
@endunless
<label class="block text-sm font-medium">{{ __('Nom') }}<input name="name" required maxlength="180" value="{{ old('name', $o?->name) }}" class="{{ $f }}">
  @error('name')<span class="mt-1 block text-xs text-clay">{{ $message }}</span>@enderror</label>
<label class="block text-sm font-medium">{{ __('Sigle') }} <span class="font-normal text-ink/50">{{ __('(facultatif)') }}</span><input name="short_name" maxlength="40" value="{{ old('short_name', $o?->short_name) }}" class="{{ $f }}"></label>
<label class="block text-sm font-medium">{{ __('Niveau') }}<select name="level" class="{{ $f }}"><option value="">—</option>@foreach (\App\Models\Central\Organization::LEVELS as $k => $label)<option value="{{ $k }}" @selected(old('level', $o?->level) === $k)>{{ __($label) }}</option>@endforeach</select></label>
<label class="block text-sm font-medium">{{ __('Pays') }}<select name="country_id" class="{{ $f }}"><option value="">—</option>@foreach ($countries as $c)<option value="{{ $c->id }}" @selected((string) old('country_id', $o?->country_id) === (string) $c->id)>{{ $c->name }}</option>@endforeach</select></label>
<label class="block text-sm font-medium">{{ __('Région') }}<input name="region" maxlength="120" value="{{ old('region', $o?->region) }}" class="{{ $f }}"></label>
<label class="block text-sm font-medium">{{ __('Département') }}<input name="department" maxlength="120" value="{{ old('department', $o?->department) }}" class="{{ $f }}"></label>
<label class="block text-sm font-medium">{{ __('Ville') }}<input name="city" maxlength="120" value="{{ old('city', $o?->city) }}" class="{{ $f }}"></label>
<label class="block text-sm font-medium">{{ __('N° d’enregistrement ou d’agrément') }}<input name="registration_number" maxlength="120" value="{{ old('registration_number', $o?->registration_number) }}" class="{{ $f }}"></label>
<label class="block text-sm font-medium">{{ __('Personne de contact') }}<input name="contact_name" maxlength="160" value="{{ old('contact_name', $o?->contact_name) }}" class="{{ $f }}"></label>
<label class="block text-sm font-medium">{{ __('E-mail de contact') }}<input type="email" name="contact_email" maxlength="180" value="{{ old('contact_email', $o?->contact_email) }}" class="{{ $f }}">
  @error('contact_email')<span class="mt-1 block text-xs text-clay">{{ $message }}</span>@enderror</label>
<label class="block text-sm font-medium">{{ __('Téléphone de contact') }}<input name="contact_phone" maxlength="30" value="{{ old('contact_phone', $o?->contact_phone) }}" class="{{ $f }}"></label>
<label class="block text-sm font-medium sm:col-span-2">{{ __('Description') }} <span class="font-normal text-ink/50">{{ __('(facultatif)') }}</span><textarea name="description" rows="2" maxlength="2000" class="mt-1 w-full rounded-xl border border-ink/10 bg-white px-3 py-2 text-sm outline-none focus:border-pine focus:ring-4 focus:ring-pine/10">{{ old('description', $o?->description) }}</textarea></label>
