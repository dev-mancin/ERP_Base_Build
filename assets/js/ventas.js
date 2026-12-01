/* Pagina de ventas: las fechas "Desde/Hasta" solo se usan con "Elegir fechas". */
(function () {
    'use strict';

    var periodo = document.getElementById('periodo');
    var desde = document.getElementById('desde');
    var hasta = document.getElementById('hasta');
    if (!periodo || !desde || !hasta) { return; }

    function actualizar() {
        var personalizado = periodo.value === 'personalizado';
        desde.disabled = !personalizado;
        hasta.disabled = !personalizado;
    }

    periodo.addEventListener('change', actualizar);
    actualizar();
})();
