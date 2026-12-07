// Interactive seat selection & live JSON seat refresh
document.addEventListener('DOMContentLoaded', () => {
    const seatForm = document.getElementById('seatForm');
    if (!seatForm) return;

    const fare = parseFloat(seatForm.dataset.fare || '0');
    const apiUrl = seatForm.dataset.apiUrl || '';
    const buttons = seatForm.querySelectorAll('.seat-btn');
    const selectedInput = document.getElementById('selectedSeatsInput');
    const selectedText = document.getElementById('selectedSeatsText');
    const totalFareText = document.getElementById('totalFareText');
    const confirmBtn = document.getElementById('confirmSeatsBtn');
    const selected = new Set();

    function updateSummary() {
        const list = Array.from(selected).sort();
        selectedInput.value = list.join(',');
        selectedText.textContent = list.length ? list.join(', ') : 'None';
        totalFareText.textContent = (list.length * fare).toFixed(2);
        confirmBtn.disabled = list.length === 0;
    }

    buttons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const seat = btn.dataset.seat;
            if (selected.has(seat)) {
                selected.delete(seat);
                btn.classList.remove('selected');
            } else {
                if (selected.size >= 6) {
                    alert('You can select at most 6 seats per booking.');
                    return;
                }
                selected.add(seat);
                btn.classList.add('selected');
            }
            updateSummary();
        });
    });

    // Poll JSON API once on load to ensure seats are fresh
    if (apiUrl) {
        fetch(apiUrl)
            .then((res) => res.json())
            .then((data) => {
                if (!Array.isArray(data.booked)) return;
                const bookedSet = new Set(data.booked);
                buttons.forEach((btn) => {
                    if (bookedSet.has(btn.dataset.seat)) {
                        btn.disabled = true;
                        btn.classList.add('booked');
                        btn.classList.remove('selected');
                        selected.delete(btn.dataset.seat);
                    }
                });
                updateSummary();
            })
            .catch(() => {});
    }
});
