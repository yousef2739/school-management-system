import { BarChart, PieChart } from 'chartist';

new PieChart('#monthlyChart', {
    labels: ['50%', '20%', '30%'],
    series: [50, 20, 30],
});

new BarChart('#salesChart', {
    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
    series: [[5, 4, 3, 7, 5, 10, 3, 4, 8, 10, 6, 8], [3, 2, 9, 5, 4, 6, 4, 6, 7, 8, 7, 4]],
}, {
    seriesBarDistance: 10,
    axisX: { showGrid: false },
    height: '245px',
}, [['screen and (max-width: 640px)', {
    seriesBarDistance: 5,
    axisX: { labelInterpolationFnc: value => value[0] },
}]]);
