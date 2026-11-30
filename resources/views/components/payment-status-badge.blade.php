@props(['status'])

@php
    $classes = match ($status) {
        \App\Enums\PaymentStatus::Pending => 'bg-amber-100 text-amber-800',
        \App\Enums\PaymentStatus::Paid => 'bg-green-100 text-green-800',
        \App\Enums\PaymentStatus::Expired => 'bg-red-100 text-red-700',
        \App\Enums\PaymentStatus::Failed => 'bg-red-100 text-red-700',
        \App\Enums\PaymentStatus::Refunded => 'bg-sky-100 text-sky-800',
    };
@endphp

<span {{ $attributes->merge(['class' => 'rounded-full px-2.5 py-1 text-xs font-medium '.$classes]) }}>
    {{ $status->label() }}
</span>
