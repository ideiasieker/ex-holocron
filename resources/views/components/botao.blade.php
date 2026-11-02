<button {{ $attributes->merge(['type' => 'submit', 'class' => 'w-full rounded-pill bg-acento px-4 py-2 text-base font-semibold text-black hover:bg-acento-texto focus:outline-none focus:ring-2 focus:ring-acento-forte focus:ring-offset-2']) }}>
    {{ $slot }}
</button>
