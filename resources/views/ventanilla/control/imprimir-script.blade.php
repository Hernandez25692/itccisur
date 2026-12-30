<script>
    // Carga el formato en un marco oculto; la propia página abre el cuadro de impresión
    function imprimirFormato(url) {
        document.getElementById('marco-impresion')?.remove();
        const marco = document.createElement('iframe');
        marco.id = 'marco-impresion';
        marco.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0';
        marco.src = url;
        document.body.appendChild(marco);
    }
</script>
