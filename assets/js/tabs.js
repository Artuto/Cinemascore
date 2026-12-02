const tabs = Array.from(document.querySelectorAll('[role="tab"]'));
const panels = document.querySelectorAll('[data-tab-panel]');

function activarPestana(tabSeleccionada) {
    tabs.forEach(tab => {
        const activa = tab === tabSeleccionada;
        tab.setAttribute('aria-selected', String(activa));
        tab.tabIndex = activa ? 0 : -1;
        tab.classList.toggle('border-blue-500', activa);
        tab.classList.toggle('text-blue-400', activa);
        tab.classList.toggle('border-transparent', !activa);
        tab.classList.toggle('text-gray-400', !activa);
    });

    panels.forEach(panel => {
        panel.hidden = panel.dataset.tabPanel !== tabSeleccionada.dataset.tab;
    });
}

tabs.forEach((tab, indice) => {
    tab.addEventListener('click', () => activarPestana(tab));
});