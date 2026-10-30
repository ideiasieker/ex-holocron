<form method="POST" action="{{ route('logout') }}" class="mt-6 text-center">
    @csrf
    <button type="submit" class="text-sm text-acento-forte hover:underline">Sair</button>
</form>
