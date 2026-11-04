{{-- Aplica o tamanho de fonte escolhido antes de desenhar a página (tarefa D2). --}}
<script>
    (function () {
        var tamanho = Number(localStorage.getItem('holocron.fonte'));
        document.documentElement.style.fontSize = (tamanho > 0 ? tamanho : 14) + 'px';
    })();
</script>
