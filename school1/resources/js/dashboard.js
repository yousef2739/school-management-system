import { BarChart } from 'chartist';
import 'chartist/dist/index.css';

document.querySelectorAll('[data-trend]').forEach((container) => {
    const points = JSON.parse(container.dataset.trend);
    const shortLabels = points.map((point, index) =>
        /^\d{4}-\d{2}$/.test(point.label) ? point.label : String(index + 1)
    );

    container.hidden = false;
    new BarChart(container, {
        labels: shortLabels,
        series: [points.map(({ value }) => value)],
    }, {
        low: 0,
        high: Number(container.dataset.maximum),
        height: 180,
        axisY: { onlyInteger: Number(container.dataset.maximum) !== 100 },
    });
});
