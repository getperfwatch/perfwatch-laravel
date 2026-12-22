<label>{{ $label }}
    <select name="{{ $name }}" @if ($live) wire:model.live="{{ $name }}" @endif>
        @foreach ($options as $option)
            <option value="{{ $option['value'] }}" @selected($option['value'] === $value)>{{ $option['label'] }}</option>
        @endforeach
    </select>
</label>
