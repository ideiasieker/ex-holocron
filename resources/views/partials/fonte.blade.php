{{-- Aplica o tamanho de fonte escolhido antes de desenhar a página (tarefa D2). --}}
<script>
    (function () {
        var tamanho = Number(localStorage.getItem('holocron.fonte'));
        document.documentElement.style.fontSize = Math.max(16, tamanho || 16) + 'px';
    })();
</script>
