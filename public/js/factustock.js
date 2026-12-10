/* =====================================================================
   FactuStock · animaciones de la interfaz y utilidades para Chart.js
   ===================================================================== */
window.FS = (function () {
    'use strict';

    const reducir = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const colores = {
        noche: '#2a235a',
        violeta: '#6c2bd9',
        morado: '#a12bf0',
        magenta: '#e83fb0',
        rosa: '#ff7ac8',
        lila: '#c9a7ff',
        durazno: '#ffb38a',
        celeste: '#7ad7f0',
        verde: '#3fcf8e',
        ambar: '#ffb020',
        rojo: '#ff4d7e',
    };
    const paleta = [colores.magenta, colores.morado, colores.noche, colores.rosa, colores.violeta,
                    colores.lila, colores.durazno, colores.celeste];

    const numero = n => Number(n || 0).toLocaleString('es-PE', { maximumFractionDigits: 0 });
    const moneda = n => 'S/ ' + numero(n);

    /* --------------------------- Animaciones --------------------------- */

    function entradaEscalonada() {
        const elementos = document.querySelectorAll('.fs-main .card, .fs-main .fs-anim');
        elementos.forEach((el, i) => {
            el.style.animationDelay = Math.min(i * 70, 700) + 'ms';
            el.classList.add('fs-entrada');
        });
        document.querySelectorAll('.fs-sidebar .fs-link').forEach((el, i) => {
            el.style.animationDelay = (i * 45) + 'ms';
        });
        document.querySelectorAll('.fs-tabla-animada tbody tr').forEach((tr, i) => {
            tr.style.animationDelay = Math.min(150 + i * 35, 900) + 'ms';
        });
    }

    function contadores() {
        document.querySelectorAll('[data-contador]').forEach(el => {
            const fin = parseFloat(el.dataset.contador) || 0;
            const prefijo = el.dataset.prefijo || '';
            const sufijo = el.dataset.sufijo || '';
            const pintar = v => { el.textContent = prefijo + numero(v) + sufijo; };
            if (reducir) { pintar(fin); return; }

            const inicio = performance.now();
            const duracion = 1300;
            (function paso(t) {
                const p = Math.min(1, (t - inicio) / duracion);
                pintar(Math.round(fin * (1 - Math.pow(1 - p, 3))));
                if (p < 1) requestAnimationFrame(paso);
            })(inicio);
        });
    }

    function anillos() {
        document.querySelectorAll('.fs-ring').forEach(svg => {
            const circulo = svg.querySelector('.fs-ring-valor');
            if (!circulo) return;
            const largo = 2 * Math.PI * circulo.r.baseVal.value;
            const valor = Math.max(0, Math.min(100, parseFloat(svg.dataset.valor) || 0));
            circulo.style.strokeDasharray = largo;
            circulo.style.strokeDashoffset = largo;
            setTimeout(() => { circulo.style.strokeDashoffset = largo * (1 - valor / 100); }, reducir ? 0 : 250);
        });
        document.querySelectorAll('[data-ancho]').forEach(el => {
            setTimeout(() => { el.style.width = Math.min(100, parseFloat(el.dataset.ancho) || 0) + '%'; }, reducir ? 0 : 250);
        });
    }

    /* ------------------------------ Menú ------------------------------- */

    function menu() {
        const body = document.body;
        try {
            if (localStorage.getItem('fs-menu-mini') === '1') body.classList.add('fs-menu-mini');
        } catch (e) { /* almacenamiento no disponible */ }

        document.querySelectorAll('[data-fs-menu]').forEach(b => b.addEventListener('click', () => {
            body.classList.toggle('fs-menu-abierto');
        }));
        document.querySelectorAll('[data-fs-colapsar]').forEach(b => b.addEventListener('click', () => {
            body.classList.toggle('fs-menu-mini');
            try { localStorage.setItem('fs-menu-mini', body.classList.contains('fs-menu-mini') ? '1' : '0'); } catch (e) { }
            // los gráficos se redimensionan solos, pero tras la transición
            setTimeout(() => window.dispatchEvent(new Event('resize')), 380);
        }));
    }

    function confirmaciones() {
        document.querySelectorAll('form[data-confirmar]').forEach(f => {
            f.addEventListener('submit', e => { if (!confirm(f.dataset.confirmar)) e.preventDefault(); });
        });
    }

    /* --------------------------- Calendario ---------------------------- */

    function calendarios() {
        document.querySelectorAll('[data-calendario]').forEach(el => {
            let ventas = {};
            try { ventas = JSON.parse(el.dataset.ventas || '{}'); } catch (e) { }
            if (Array.isArray(ventas)) ventas = {};
            const [anio, mes, diaHoy] = el.dataset.hoy.split('-').map(Number);
            const maximo = Math.max(1, ...Object.values(ventas).map(Number));
            const primero = new Date(anio, mes - 1, 1);
            const diasMes = new Date(anio, mes, 0).getDate();
            const desfase = (primero.getDay() + 6) % 7; // lunes = 0

            let html = '<table><thead><tr>' + ['L', 'M', 'M', 'J', 'V', 'S', 'D'].map(d => `<th>${d}</th>`).join('') + '</tr></thead><tbody><tr>';
            for (let i = 0; i < desfase; i++) html += '<td></td>';
            for (let d = 1; d <= diasMes; d++) {
                const clave = `${anio}-${String(mes).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
                const monto = Number(ventas[clave] || 0);
                const nivel = monto ? Math.ceil((monto / maximo) * 3) : 0;
                const clases = ['dia', nivel ? 'v' + nivel : '', d === diaHoy ? 'hoy' : ''].join(' ');
                const titulo = monto ? `Ventas: ${moneda(monto)}` : 'Sin ventas';
                html += `<td class="${clases}" title="${titulo}">${d}</td>`;
                if ((desfase + d) % 7 === 0 && d < diasMes) html += '</tr><tr>';
            }
            html += '</tr></tbody></table>';
            el.insertAdjacentHTML('beforeend', html);
        });
    }

    /* ----------------------------- Gráficos ---------------------------- */

    /** Plugin: globos con el valor sobre los picos (como en el diseño de referencia). */
    const pluginBurbujas = {
        id: 'fsBurbujas',
        afterDatasetsDraw(chart, args, opciones) {
            if (!opciones || !opciones.activo) return;
            const ctx = chart.ctx;
            chart.data.datasets.forEach((ds, di) => {
                const meta = chart.getDatasetMeta(di);
                if (meta.hidden || meta.type !== 'line') return;
                const v = ds.data;
                meta.data.forEach((punto, i) => {
                    const valor = Number(v[i]) || 0;
                    if (!valor) return;
                    const antes = i > 0 ? Number(v[i - 1]) : -Infinity;
                    const despues = i < v.length - 1 ? Number(v[i + 1]) : -Infinity;
                    if (valor < antes || valor < despues) return; // sólo picos

                    const texto = opciones.formato ? opciones.formato(valor) : numero(valor);
                    ctx.save();
                    ctx.font = '600 11px Poppins, sans-serif';
                    const w = ctx.measureText(texto).width + 18, h = 24, r = 12;
                    const x = punto.x, y = punto.y - 14;
                    ctx.fillStyle = typeof ds.borderColor === 'string' ? ds.borderColor : colores.morado;
                    ctx.beginPath();
                    ctx.moveTo(x - w / 2 + r, y - h);
                    ctx.arcTo(x + w / 2, y - h, x + w / 2, y, r);
                    ctx.arcTo(x + w / 2, y, x - w / 2, y, r);
                    ctx.lineTo(x + 5, y); ctx.lineTo(x, y + 6); ctx.lineTo(x - 5, y);
                    ctx.arcTo(x - w / 2, y, x - w / 2, y - h, r);
                    ctx.arcTo(x - w / 2, y - h, x + w / 2, y - h, r);
                    ctx.fill();
                    ctx.fillStyle = '#fff';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.fillText(texto, x, y - h / 2);
                    ctx.restore();
                });
            });
        },
    };

    function configurarChart() {
        if (!window.Chart) return;
        const d = Chart.defaults;
        d.font.family = 'Poppins, system-ui, sans-serif';
        d.font.size = 11;
        d.color = '#8a86a8';
        d.borderColor = 'rgba(42, 35, 90, .06)';
        d.maintainAspectRatio = false;
        d.animation.duration = reducir ? 0 : 1200;
        d.animation.easing = 'easeOutQuart';
        d.plugins.legend.labels.usePointStyle = true;
        d.plugins.legend.labels.pointStyle = 'circle';
        d.plugins.legend.labels.padding = 16;
        d.plugins.tooltip.backgroundColor = colores.noche;
        d.plugins.tooltip.padding = 12;
        d.plugins.tooltip.cornerRadius = 12;
        d.plugins.tooltip.titleFont = { weight: '600' };
        d.plugins.tooltip.boxPadding = 4;
        d.elements.bar.borderRadius = 10;
        d.elements.bar.borderSkipped = false;
        d.elements.arc.borderWidth = 3;
        d.elements.arc.borderColor = '#fdeffa';
        d.elements.line.tension = 0.42;
        d.elements.point.radius = 0;
        d.elements.point.hoverRadius = 6;
        Chart.register(pluginBurbujas);
    }

    /** Color de relleno con degradado vertical (se calcula al dibujar). */
    function degradado(arriba, abajo) {
        return function (contexto) {
            const { ctx, chartArea } = contexto.chart;
            if (!chartArea) return arriba;
            const g = ctx.createLinearGradient(0, chartArea.bottom, 0, chartArea.top);
            g.addColorStop(0, abajo);
            g.addColorStop(1, arriba);
            return g;
        };
    }

    /** Convierte #rrggbb + alfa en rgba(). */
    function alfa(hex, a) {
        const n = parseInt(hex.slice(1), 16);
        return `rgba(${(n >> 16) & 255}, ${(n >> 8) & 255}, ${n & 255}, ${a})`;
    }

    /** Muestra un aviso si no hay datos. Devuelve true si está vacío. */
    function vacio(id, valores, mensaje) {
        const lienzo = document.getElementById(id);
        if (!lienzo) return true;
        const total = (valores || []).reduce((s, v) => s + (Number(v) || 0), 0);
        if (total > 0) return false;
        lienzo.style.visibility = 'hidden';
        lienzo.parentElement.insertAdjacentHTML('beforeend',
            `<div class="fs-vacio"><div><i class="bi bi-bar-chart"></i>${mensaje || 'Sin datos para el periodo seleccionado'}</div></div>`);
        return true;
    }

    function crear(id, configuracion) {
        const lienzo = document.getElementById(id);
        if (!lienzo || !window.Chart) return null;
        const previo = Chart.getChart(lienzo);
        if (previo) previo.destroy();
        return new Chart(lienzo, configuracion);
    }

    /** Descargar un gráfico como PNG (con fondo blanco). */
    function descargas() {
        document.addEventListener('click', e => {
            const boton = e.target.closest('[data-descargar-grafico]');
            if (!boton || !window.Chart) return;
            const grafico = Chart.getChart(boton.dataset.descargarGrafico);
            if (!grafico) return;
            const origen = grafico.canvas;
            const lienzo = document.createElement('canvas');
            lienzo.width = origen.width; lienzo.height = origen.height;
            const ctx = lienzo.getContext('2d');
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, lienzo.width, lienzo.height);
            ctx.drawImage(origen, 0, 0);
            const enlace = document.createElement('a');
            enlace.href = lienzo.toDataURL('image/png');
            enlace.download = (boton.dataset.nombre || 'grafico') + '.png';
            enlace.click();
        });
    }

    const ejesMoneda = {
        ticks: { callback: v => moneda(v) },
        grid: { color: 'rgba(42, 35, 90, .06)' },
        border: { display: false },
    };

    configurarChart();

    document.addEventListener('DOMContentLoaded', () => {
        menu();
        confirmaciones();
        entradaEscalonada();
        contadores();
        anillos();
        calendarios();
        descargas();
    });

    return { colores, paleta, numero, moneda, degradado, alfa, vacio, crear, ejesMoneda, reducir };
})();
