<button {{ $attributes->merge(['type' => 'submit', 'class' => 'w-full rounded-[9px] bg-[#A8A254] px-4 py-2 text-sm font-semibold text-black hover:bg-[#8A8444] focus:outline-none focus:ring-2 focus:ring-[#6F6A32] focus:ring-offset-2']) }}>
    {{ $slot }}
</button>
