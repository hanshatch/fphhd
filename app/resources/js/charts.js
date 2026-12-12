// Chart.js empaquetado con la app (antes venía de un CDN: sin conexión o con mala
// señal las gráficas no aparecían). Solo se registran las piezas que se usan:
// barras (Panel, Anual, Fuentes, Rendimientos) y dona (Categorías).
import {
    Chart,
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    DoughnutController,
    Legend,
    LinearScale,
    Tooltip,
} from 'chart.js';

Chart.register(ArcElement, BarController, BarElement, CategoryScale, DoughnutController, Legend, LinearScale, Tooltip);

Chart.defaults.font.family = "'Roboto', system-ui, sans-serif";
Chart.defaults.color = '#878787';
// Animación corta y con salida rápida: el reporte se consulta, no se contempla
Chart.defaults.animation.duration = 300;
Chart.defaults.animation.easing = 'easeOutQuart';

window.Chart = Chart;
