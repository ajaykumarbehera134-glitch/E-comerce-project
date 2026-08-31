/**
 * STARK TECHNOLOGIES — Interactive Energy Score & Usage Calculator
 */

window.STARK = window.STARK || {};

STARK.EnergyCalc = {
  tariffRate: 8.0, // Default ₹8 per kWh

  init() {
    const sliders = document.querySelectorAll('.energy-usage-slider');
    sliders.forEach(slider => {
      slider.addEventListener('input', (e) => {
        const hours = parseFloat(e.target.value);
        const card = e.target.closest('.energy-calc-card') || document;
        const watts = parseInt(card.dataset.watts || slider.dataset.watts || 15);
        this.updateCard(card, watts, hours);
      });
    });
  },

  updateCard(container, watts, hours) {
    // 1. Daily kWh = (Watts * Hours) / 1000
    const dailyKwh = (watts * hours) / 1000;
    // 2. Monthly kWh = Daily kWh * 30
    const monthlyKwh = dailyKwh * 30;
    // 3. Monthly Cost = Monthly kWh * Tariff Rate
    const monthlyCost = monthlyKwh * this.tariffRate;

    const hoursVal = container.querySelector('.slider-hours-val');
    const dailyKwhVal = container.querySelector('.metric-daily-kwh');
    const monthlyKwhVal = container.querySelector('.metric-monthly-kwh');
    const monthlyCostVal = container.querySelector('.metric-monthly-cost');

    if (hoursVal) hoursVal.textContent = `${hours} hrs/day`;
    if (dailyKwhVal) dailyKwhVal.textContent = `${dailyKwh.toFixed(3)} kWh`;
    if (monthlyKwhVal) monthlyKwhVal.textContent = `${monthlyKwh.toFixed(2)} kWh`;
    if (monthlyCostVal) monthlyCostVal.textContent = `₹${Math.round(monthlyCost)}`;
  }
};

document.addEventListener('DOMContentLoaded', () => {
  STARK.EnergyCalc.init();
});
