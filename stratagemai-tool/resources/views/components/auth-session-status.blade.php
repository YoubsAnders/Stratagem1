@props(['status'])

@if ($status)
<div class='alert alert-success'>
    <div {{ $attributes->merge(['class' => 'font-medium text-sm text-green-600']) }}>
        {{ $status }}
    </div>
</div>
@endif