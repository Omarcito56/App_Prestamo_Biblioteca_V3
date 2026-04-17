document.addEventListener("DOMContentLoaded", function () {
    // La búsqueda ahora se maneja del lado del servidor para mayor rendimiento
    const searchInput = document.getElementById("busqueda_bars-input");
    
    if (searchInput) {
        // Podríamos agregar un debounce aquí si quisiéramos búsqueda en tiempo real vía AJAX,
        // pero por ahora el formulario simple es mucho más rápido que sincronizar miles de libros.
        
        searchInput.addEventListener("keypress", function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                this.form.submit();
            }
        });
    }
});
