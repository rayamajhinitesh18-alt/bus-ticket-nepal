/**
 * Customer booking — search, seat selection, booking
 */

document.addEventListener('DOMContentLoaded', () => {
    initRouteSearch();
    initSeatBooking();
    initPaymentPage();
});

function initRouteSearch() {
    const form = document.getElementById('tripSearchForm');
    if (!form) {
        return;
    }

    const originSelect = document.getElementById('origin');
    const destinationSelect = document.getElementById('destination');
    const errorBox = document.getElementById('searchFormError');
    const results = document.getElementById('tripsResults');
    const routes = window.NBT_ROUTES || [];

    const filterDestinations = () => {
        const origin = originSelect.value;
        const current = destinationSelect.value;
        const validDestinations = routes
            .filter((route) => route.source === origin)
            .map((route) => route.destination);

        destinationSelect.innerHTML = '<option value="">Select destination</option>';
        validDestinations.forEach((city) => {
            const option = document.createElement('option');
            option.value = city;
            option.textContent = city;
            if (city === current) {
                option.selected = true;
            }
            destinationSelect.appendChild(option);
        });
    };

    originSelect.addEventListener('change', filterDestinations);

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        errorBox.classList.add('d-none');

        const origin = originSelect.value;
        const destination = destinationSelect.value;
        const travelDate = document.getElementById('travel_date').value;

        if (!origin || !destination || !travelDate) {
            showSearchError('Please fill in all fields.');
            return;
        }

        if (origin === destination) {
            showSearchError('Origin and destination cannot be the same.');
            return;
        }

        if (travelDate < new Date().toISOString().slice(0, 10)) {
            showSearchError('Travel date cannot be in the past.');
            return;
        }

        const btn = document.getElementById('searchTripsBtn');
        btn.disabled = true;
        results.innerHTML = '<div class="text-center text-muted py-4"><div class="spinner-border spinner-border-sm me-2"></div>Searching trips...</div>';

        try {
            const params = new URLSearchParams({ origin, destination, travel_date: travelDate });
            const data = await nbtFetch(`${window.NBT_SEARCH_TRIPS_URL}?${params.toString()}`);

            if (!data.success) {
                showSearchError(data.error || 'Search failed.');
                results.innerHTML = '<p class="text-muted mb-0">No results to display.</p>';
                return;
            }

            results.innerHTML = data.html || '<p class="text-muted mb-0">No trips found.</p>';
        } catch (err) {
            console.error(err);
            showSearchError('Unable to search trips. Please try again.');
            results.innerHTML = '<p class="text-muted mb-0">Search failed.</p>';
        } finally {
            btn.disabled = false;
        }
    });

    function showSearchError(message) {
        errorBox.textContent = message;
        errorBox.classList.remove('d-none');
    }
}

function initSeatBooking() {
    const seatMapEl = document.getElementById('seatMap');
    const bookingForm = document.getElementById('bookingForm');
    if (!seatMapEl || !bookingForm) {
        return;
    }

    const selectedSeats = new Map();
    const pricePerSeat = window.NBT_SEAT_PRICE || 0;

    loadSeatMap();

    bookingForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const errorBox = document.getElementById('bookingFormError');
        errorBox.classList.add('d-none');

        if (selectedSeats.size === 0) {
            showBookingError('Please select at least one seat.');
            return;
        }

        const btn = document.getElementById('confirmBookingBtn');
        btn.disabled = true;

        const formData = new FormData(bookingForm);
        selectedSeats.forEach((seat) => {
            formData.append('seat_ids[]', String(seat.seat_id));
        });

        try {
            const response = await fetch(window.NBT_CREATE_BOOKING_URL, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData,
            });
            const data = await response.json();

            if (!response.ok || !data.success) {
                showBookingError(data.error || 'Booking failed. Please try again.');
                btn.disabled = false;
                return;
            }

            window.location.href = data.redirect_url;
        } catch (err) {
            console.error(err);
            showBookingError('Unable to complete booking. Please try again.');
            btn.disabled = false;
        }
    });

    async function loadSeatMap() {
        try {
            const params = new URLSearchParams({ trip_id: String(window.NBT_TRIP_ID) });
            const data = await nbtFetch(`${window.NBT_LOAD_SEATS_URL}?${params.toString()}`);

            if (!data.success) {
                seatMapEl.innerHTML = `<div class="alert alert-danger mb-0">${escapeHtml(data.error || 'Failed to load seats.')}</div>`;
                return;
            }

            renderSeatMap(data.data);
            document.getElementById('layoutBadge').textContent = data.data.layout_label;
        } catch (err) {
            console.error(err);
            seatMapEl.innerHTML = '<div class="alert alert-danger mb-0">Failed to load seat map.</div>';
        }
    }

    function renderSeatMap(mapData) {
        seatMapEl.innerHTML = '';

        mapData.rows.forEach((row) => {
            const rowEl = document.createElement('div');
            rowEl.className = 'seat-map-row';

            rowEl.appendChild(createSeatGroup(row.left));
            rowEl.appendChild(createAisle());
            rowEl.appendChild(createSeatGroup(row.right));

            seatMapEl.appendChild(rowEl);
        });

        seatMapEl.addEventListener('click', (e) => {
            const btn = e.target.closest('.seat-btn');
            if (!btn || btn.disabled) {
                return;
            }

            const seatId = parseInt(btn.dataset.seatId, 10);
            const seatNumber = btn.dataset.seatNumber;

            if (selectedSeats.has(seatId)) {
                selectedSeats.delete(seatId);
                btn.classList.remove('seat-selected');
                btn.classList.add('seat-available');
            } else {
                selectedSeats.set(seatId, { seat_id: seatId, seat_number: seatNumber });
                btn.classList.remove('seat-available');
                btn.classList.add('seat-selected');
            }

            updateSummary();
        });
    }

    function createSeatGroup(seats) {
        const group = document.createElement('div');
        group.className = 'seat-group';

        seats.forEach((seat) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = `seat-btn seat-${seat.status}`;
            btn.dataset.seatId = String(seat.seat_id);
            btn.dataset.seatNumber = seat.seat_number;
            btn.textContent = seat.seat_number;
            btn.title = seat.status === 'booked' ? 'Already booked' : `Select seat ${seat.seat_number}`;
            btn.disabled = seat.status === 'booked';
            group.appendChild(btn);
        });

        return group;
    }

    function createAisle() {
        const aisle = document.createElement('div');
        aisle.className = 'seat-aisle';
        return aisle;
    }

    function updateSummary() {
        const display = document.getElementById('selectedSeatsDisplay');
        const totalEl = document.getElementById('totalAmount');
        const btn = document.getElementById('confirmBookingBtn');

        if (selectedSeats.size === 0) {
            display.textContent = 'No seats selected';
            display.classList.add('text-muted');
            totalEl.textContent = formatCurrency(0);
            btn.disabled = true;
            return;
        }

        const numbers = Array.from(selectedSeats.values()).map((s) => s.seat_number).sort();
        display.textContent = numbers.join(', ');
        display.classList.remove('text-muted');
        totalEl.textContent = formatCurrency(pricePerSeat * selectedSeats.size);
        btn.disabled = false;
    }

    function showBookingError(message) {
        const errorBox = document.getElementById('bookingFormError');
        errorBox.textContent = message;
        errorBox.classList.remove('d-none');
    }

    function formatCurrency(amount) {
        return 'Rs. ' + Number(amount).toLocaleString('en-NP', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
}
