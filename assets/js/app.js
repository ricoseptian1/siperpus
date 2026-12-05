document.addEventListener('DOMContentLoaded', () => {
  const toggle = document.getElementById('sidebarToggle');
  const sidebar = document.getElementById('sidebar');
  if (toggle && sidebar) toggle.addEventListener('click', () => sidebar.classList.toggle('open'));

  document.querySelectorAll('[data-confirm]').forEach(el => el.addEventListener('click', e => {
    if (!confirm(el.dataset.confirm)) e.preventDefault();
  }));

  document.querySelectorAll('.password-toggle').forEach(btn => btn.addEventListener('click', () => {
    const input = document.getElementById(btn.dataset.target);
    input.type = input.type === 'password' ? 'text' : 'password';
  }));

  document.querySelectorAll('form').forEach(form => form.addEventListener('submit', e => {
    if (!form.checkValidity()) { e.preventDefault(); form.reportValidity(); }
  }));

  document.querySelectorAll('[data-auto-dismiss]').forEach(el => setTimeout(() => {
    el.style.opacity='0'; el.style.transform='translateY(-6px)'; setTimeout(()=>el.remove(),300);
  }, 3500));

  const chartEl = document.getElementById('borrowChart');
  if (chartEl && window.borrowChartData && window.Chart) {
    new Chart(chartEl, {type:'line', data:{labels:window.borrowChartData.labels, datasets:[{label:'Peminjaman',data:window.borrowChartData.values,tension:.35,fill:true,borderWidth:2}]}, options:{responsive:true,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{precision:0}},x:{grid:{display:false}}}}});
  }
});
