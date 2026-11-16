@props(['name','label','type'=>'text','value'=>''])
<div>
    <label class="block text-sm font-medium mb-1">{{ $label }}</label>
    <input type="{{ $type }}" name="{{ $name }}"
    value="{{ $type === 'password' ? '' : old($name, $value) }}"
    {{ $attributes -> merge (['class'=>'w-full border border-stone-300 rounded px-3 py-2 bg-white focus:border-senja-red focus:ring-1 focus:ring-senja-red']) }}>
    @error($name)
    <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
    @enderror
</div>