document.addEventListener('DOMContentLoaded', function () {
    // Busca los canvas en el HTML. Si no los encuentra, no hace nada.
    const canvasTecnico = document.getElementById('signature-pad-tecnico');
    const canvasCliente = document.getElementById('signature-pad-cliente');
    const form = document.getElementById('informe-form');

    // Si no estamos en la página del formulario, salimos para no causar errores en otras páginas.
    if (!canvasTecnico || !canvasCliente || !form) {
        return;
    }

    // --- Si encontramos todo, configuramos las firmas ---
    const signaturePadTecnico = new SignaturePad(canvasTecnico);
    const signaturePadCliente = new SignaturePad(canvasCliente);

    // Funcionalidad de los botones para limpiar
    document.querySelectorAll('.clear-btn').forEach(button => {
        button.addEventListener('click', function () {
            const canvasId = this.getAttribute('data-canvas');
            if (canvasId === 'signature-pad-tecnico') {
                signaturePadTecnico.clear();
            } else {
                signaturePadCliente.clear();
            }
        });
    });

    // --- LA VALIDACIÓN CLAVE ---
    // Se ejecuta JUSTO cuando el usuario presiona el botón de enviar/finalizar
    form.addEventListener('submit', function (event) {
        
        // 1. Validar si los canvas están vacíos
        if (signaturePadTecnico.isEmpty() || signaturePadCliente.isEmpty()) {
            alert('Ambas firmas (técnico y cliente) son obligatorias para continuar.');
            event.preventDefault(); // ¡MUY IMPORTANTE! Detiene el envío del formulario
            return; 
        }

        // 2. Si las firmas existen, se convierten a imagen y se añaden al formulario
        document.getElementById('firma_tecnico_data').value = signaturePadTecnico.toDataURL('image/png');
        document.getElementById('firma_cliente_data').value = signaturePadCliente.toDataURL('image/png');
        
        // El formulario ahora continúa su envío normal, pero con los datos de las firmas ya incluidos.
    });
});