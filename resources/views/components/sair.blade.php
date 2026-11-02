<form method="POST" action="{{ route('logout') }}" class="mt-6 text-center">
    @csrf
    <button type="submit" class="text-base text-acento-forte hover:underline"><x-icone nome="sair" pequeno class="inline align-[-0.15em]" /> Sair</button>
</form>
