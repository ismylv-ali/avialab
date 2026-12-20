const conversionFactors = {
  'ft-m': 0.3048,
  'm-ft': 1 / 0.3048,
  'kt-km/h': 1.852,
  'km/h-kt': 1 / 1.852,
  'NM-km': 1.852,
  'km-NM': 1 / 1.852
};

const categories = {
  altitude: { source: { name: 'Feet', symbol: 'ft' }, target: { name: 'Metres', symbol: 'm' } },
  speed: { source: { name: 'Knots', symbol: 'kt' }, target: { name: 'Kilometres per hour', symbol: 'km/h' } },
  distance: { source: { name: 'Nautical miles', symbol: 'NM' }, target: { name: 'Kilometres', symbol: 'km' } }
};

const input = document.querySelector('#source-value');
const result = document.querySelector('#result-value');
const error = document.querySelector('#error-message');
const sourceName = document.querySelector('#source-name');
const sourceSymbol = document.querySelector('#source-symbol');
const targetName = document.querySelector('#target-name');
const targetSymbol = document.querySelector('#target-symbol');
const formula = document.querySelector('#formula-text');
const tabs = [...document.querySelectorAll('.tab')];
let category = 'altitude';
let reversed = false;

function convert(value, from, to) {
  const factor = conversionFactors[`${from}-${to}`];
  return Number(value) * factor;
}

function getUnits() {
  const pair = categories[category];
  return reversed ? { source: pair.target, target: pair.source } : pair;
}

function update() {
  const units = getUnits();
  const rawValue = input.value.trim().replace(',', '.');
  sourceName.textContent = units.source.name;
  sourceSymbol.textContent = units.source.symbol;
  targetName.textContent = units.target.name;
  targetSymbol.textContent = units.target.symbol;

  if (!rawValue || !Number.isFinite(Number(rawValue))) {
    result.textContent = '—';
    formula.textContent = '';
    error.textContent = rawValue ? 'Zəhmət olmasa, rəqəm daxil edin.' : 'Dəyər boş ola bilməz.';
    return;
  }

  const converted = convert(rawValue, units.source.symbol, units.target.symbol);
  const rounded = Number(converted.toFixed(6));
  result.textContent = new Intl.NumberFormat('en-US', { maximumFractionDigits: 6 }).format(rounded);
  formula.innerHTML = `<strong>${new Intl.NumberFormat('en-US', { maximumFractionDigits: 6 }).format(Number(rawValue))} ${units.source.symbol}</strong> = ${new Intl.NumberFormat('en-US', { maximumFractionDigits: 6 }).format(rounded)} ${units.target.symbol}`;
  error.textContent = '';
}

tabs.forEach((tab) => {
  tab.addEventListener('click', () => {
    category = tab.dataset.category;
    reversed = false;
    input.value = '1';
    tabs.forEach((item) => item.setAttribute('aria-selected', String(item === tab)));
    update();
  });
});

input.addEventListener('input', update);
document.querySelector('.swap').addEventListener('click', () => {
  const currentValue = input.value.trim().replace(',', '.');
  if (currentValue && Number.isFinite(Number(currentValue))) {
    input.value = String(Number(convert(currentValue, getUnits().source.symbol, getUnits().target.symbol).toFixed(6)));
  }
  reversed = !reversed;
  update();
  input.focus();
});

update();
