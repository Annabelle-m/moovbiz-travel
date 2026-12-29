// Results page: shows the price of the chosen offer and avoids a double booking on double click.
(() => {
    const form = document.getElementById('booking-form');
    if (!form) return;

    const showTotal = () => {
        const selected = form.querySelector('input[name="offer"]:checked');
        if (selected) document.getElementById('selected-total').textContent = selected.dataset.price;
    };

    form.addEventListener('change', showTotal);
    form.addEventListener('submit', () => { form.querySelector('button[type="submit"]').disabled = true; });
    showTotal(); // choice restored by the browser's back button
})();
