{{-- Aplica o tamanho de fonte escolhido antes de desenhar a página (tarefa D2). --}}
<script>
    (function () {
        var tamanho = Number(localStorage.getItem('holocron.fonte'));
        if (tamanho > 0) {
            document.documentElement.style.fontSize = tamanho + 'px';
        }
    })();
</script>
