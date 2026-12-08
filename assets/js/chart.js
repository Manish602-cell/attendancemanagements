// Assets/js/chart.js - Lightweight Canvas Attendance Chart Engine

/**
 * Render Bar Chart for 7-Day Attendance Trends
 */
function renderAttendanceBarChart(canvasId, labels, presentData, absentData) {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return;

  const ctx = canvas.getContext('2d');
  const dpr = window.devicePixelRatio || 1;
  const rect = canvas.getBoundingClientRect();

  canvas.width = rect.width * dpr;
  canvas.height = rect.height * dpr;
  ctx.scale(dpr, dpr);

  const width = rect.width;
  const height = rect.height;
  const padding = 40;
  const chartWidth = width - padding * 2;
  const chartHeight = height - padding * 2;

  ctx.clearRect(0, 0, width, height);

  const maxVal = Math.max(...presentData, ...absentData, 10);
  const step = chartWidth / labels.length;

  // Draw Gridlines
  ctx.strokeStyle = '#e2e8f0';
  ctx.lineWidth = 1;
  for (let i = 0; i <= 4; i++) {
    const y = padding + (chartHeight / 4) * i;
    ctx.beginPath();
    ctx.moveTo(padding, y);
    ctx.lineTo(width - padding, y);
    ctx.stroke();
  }

  // Draw Bars
  const barWidth = 14;

  labels.forEach((label, i) => {
    const x = padding + i * step + step / 2;

    // Present Bar (Blue)
    const pVal = presentData[i] || 0;
    const pHeight = (pVal / maxVal) * chartHeight;
    const pY = padding + chartHeight - pHeight;

    ctx.fillStyle = '#2563eb';
    ctx.beginPath();
    ctx.roundRect(x - barWidth - 2, pY, barWidth, pHeight, [4, 4, 0, 0]);
    ctx.fill();

    // Absent Bar (Red)
    const aVal = absentData[i] || 0;
    const aHeight = (aVal / maxVal) * chartHeight;
    const aY = padding + chartHeight - aHeight;

    ctx.fillStyle = '#ef4444';
    ctx.beginPath();
    ctx.roundRect(x + 2, aY, barWidth, aHeight, [4, 4, 0, 0]);
    ctx.fill();

    // X Axis Label
    ctx.fillStyle = '#64748b';
    ctx.font = '12px "Plus Jakarta Sans", sans-serif';
    ctx.textAlign = 'center';
    ctx.fillText(label, x, height - 10);
  });
}

/**
 * Render Circular Percentage Donut Gauge
 */
function renderDonutPercentage(canvasId, percentage) {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return;

  const ctx = canvas.getContext('2d');
  const dpr = window.devicePixelRatio || 1;
  const size = canvas.width || 160;

  canvas.width = size * dpr;
  canvas.height = size * dpr;
  ctx.scale(dpr, dpr);

  const center = size / 2;
  const radius = center - 16;
  const lineWidth = 12;

  ctx.clearRect(0, 0, size, size);

  // Background Ring
  ctx.beginPath();
  ctx.arc(center, center, radius, 0, 2 * Math.PI);
  ctx.strokeStyle = '#e2e8f0';
  ctx.lineWidth = lineWidth;
  ctx.stroke();

  // Progress Arc
  const endAngle = (-0.5 + (percentage / 100) * 2) * Math.PI;
  ctx.beginPath();
  ctx.arc(center, center, radius, -0.5 * Math.PI, endAngle);
  ctx.strokeStyle = percentage >= 75 ? '#10b981' : percentage >= 60 ? '#f59e0b' : '#ef4444';
  ctx.lineWidth = lineWidth;
  ctx.lineCap = 'round';
  ctx.stroke();

  // Percentage Text
  ctx.fillStyle = '#0f172a';
  ctx.font = 'bold 24px "Plus Jakarta Sans", sans-serif';
  ctx.textAlign = 'center';
  ctx.textBaseline = 'middle';
  ctx.fillText(percentage + '%', center, center);
}
