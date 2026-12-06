const price1 = document.getElementById('choice');
const price2 = document.getElementById('duration');
const price3 = document.getElementById('amount');
const price4 = document.getElementById('rate');
const total = document.getElementById('total');

function calc() {
total.textContent = Number(price1.value) + Number(price2.value) + Number(price3.value) + Number(price4.value);
}

price1.addEventListener('change', calc);
price2.addEventListener('change', calc);
price3.addEventListener('change', calc);
price4.addEventListener('change', calc);
calc();