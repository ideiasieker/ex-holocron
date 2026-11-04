{{-- Aplica o tamanho de fonte escolhido antes de desenhar a página (tarefa D2). Padrão de 14px: igual a FONTE_PADRAO em resources/js/tamanho-fonte.js. --}}
<script>
    (function () {
        if (localStorage.getItem('holocron.fonte.versao') !== '2') {
            localStorage.removeItem('holocron.fonte');
            localStorage.setItem('holocron.fonte.versao', '2');
        }
        var tamanho = Number(localStorage.getItem('holocron.fonte'));
        document.documentElement.style.fontSize = (tamanho > 0 ? tamanho : 14) + 'px';
    })();
</script>
