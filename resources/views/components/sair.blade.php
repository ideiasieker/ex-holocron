<form method="POST" action="{{ route('logout') }}" class="mt-6 text-center">
    @csrf
    <button type="submit" class="text-sm text-[#6F6A32] hover:underline">Sair</button>
</form>
