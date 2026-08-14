/**
 * Admin dashboard — AJAX search and table updates
 */

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-admin-search]').forEach((form) => {
        initAdminSearch(form);
    });
});

function initAdminSearch(form) {
    const endpoint = form.dataset.adminSearch;
    const targetId   = form.dataset.target;
    const paginationId = form.dataset.paginationTarget || '';
    const debounceMs = parseInt(form.dataset.debounce || '350', 10);

    if (!endpoint || !targetId) {
        return;
    }

    const target = document.getElementById(targetId);
    const paginationTarget = paginationId ? document.getElementById(paginationId) : null;
    let debounceTimer = null;

    const fetchResults = async (page = 1) => {
        const formData = new FormData(form);
        formData.set('page', String(page));

        const params = new URLSearchParams(formData);
        target.classList.add('admin-loading');

        try {
            const data = await nbtFetch(`${endpoint}?${params.toString()}`);
            if (data.html !== undefined) {
                target.innerHTML = data.html;
            }
            if (paginationTarget && data.pagination !== undefined) {
                paginationTarget.innerHTML = data.pagination;
            }
        } catch (err) {
            console.error(err);
            target.innerHTML = '<div class="alert alert-danger mb-0">Failed to load results. Please try again.</div>';
        } finally {
            target.classList.remove('admin-loading');
        }
    };

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        fetchResults(1);
    });

    form.querySelectorAll('input, select').forEach((input) => {
        input.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => fetchResults(1), debounceMs);
        });
        input.addEventListener('change', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => fetchResults(1), debounceMs);
        });
    });

    document.addEventListener('click', (e) => {
        const link = e.target.closest(`#${paginationId} .page-link[data-page]`);
        if (!link || link.closest('.disabled') || !paginationId) {
            return;
        }
        e.preventDefault();
        const page = parseInt(link.dataset.page, 10);
        if (page > 0) {
            fetchResults(page);
        }
    });
}

/**
 * Show user details in a Bootstrap modal.
 */
function showUserModal(user) {
    const modal = document.getElementById('viewUserModal');
    if (!modal) {
        return;
    }

    modal.querySelector('[data-field="full_name"]').textContent = user.full_name || '—';
    modal.querySelector('[data-field="email"]').textContent = user.email || '—';
    modal.querySelector('[data-field="phone"]').textContent = user.phone || '—';
    modal.querySelector('[data-field="role"]').textContent = user.role || '—';
    modal.querySelector('[data-field="status"]').textContent = user.status || '—';
    modal.querySelector('[data-field="created_at"]').textContent = user.created_at || '—';

    bootstrap.Modal.getOrCreateInstance(modal).show();
}

/**
 * Show bus details in a Bootstrap modal.
 */
function showBusModal(bus) {
    const modal = document.getElementById('viewBusModal');
    if (!modal) {
        return;
    }

    modal.querySelector('[data-field="bus_name"]').textContent = bus.bus_name || '—';
    modal.querySelector('[data-field="bus_number"]').textContent = bus.bus_number || '—';
    modal.querySelector('[data-field="bus_type"]').textContent = bus.bus_type || '—';
    modal.querySelector('[data-field="total_seats"]').textContent = bus.total_seats || '—';
    modal.querySelector('[data-field="owner_name"]').textContent = bus.owner_name || '—';
    modal.querySelector('[data-field="status"]').textContent = bus.status || '—';

    bootstrap.Modal.getOrCreateInstance(modal).show();
}

/**
 * Show trip details in a Bootstrap modal.
 */
function showTripModal(trip) {
    const modal = document.getElementById('viewTripModal');
    if (!modal) {
        return;
    }

    modal.querySelector('[data-field="route"]').textContent = trip.route || '—';
    modal.querySelector('[data-field="bus"]').textContent = trip.bus || '—';
    modal.querySelector('[data-field="travel_date"]').textContent = trip.travel_date || '—';
    modal.querySelector('[data-field="departure_time"]').textContent = trip.departure_time || '—';
    modal.querySelector('[data-field="arrival_time"]').textContent = trip.arrival_time || '—';
    modal.querySelector('[data-field="price"]').textContent = trip.price || '—';
    modal.querySelector('[data-field="available_seats"]').textContent = trip.available_seats || '—';
    modal.querySelector('[data-field="status"]').textContent = trip.status || '—';

    bootstrap.Modal.getOrCreateInstance(modal).show();
}

/**
 * Populate route edit form from row data.
 */
function editRoute(route) {
    const form = document.getElementById('routeForm');
    if (!form) {
        return;
    }

    form.querySelector('[name="action"]').value = 'update';
    form.querySelector('[name="route_id"]').value = route.route_id || '';
    form.querySelector('[name="source"]').value = route.source || '';
    form.querySelector('[name="destination"]').value = route.destination || '';
    form.querySelector('[name="distance_km"]').value = route.distance_km || '';
    form.querySelector('[name="duration_minutes"]').value = route.duration_minutes || '';
    form.querySelector('#routeFormTitle').textContent = 'Edit Route';
    form.querySelector('#routeSubmitBtn').textContent = 'Update Route';
    form.querySelector('#routeCancelEdit').classList.remove('d-none');
    form.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function resetRouteForm() {
    const form = document.getElementById('routeForm');
    if (!form) {
        return;
    }

    form.reset();
    form.querySelector('[name="action"]').value = 'create';
    form.querySelector('[name="route_id"]').value = '';
    form.querySelector('#routeFormTitle').textContent = 'Add Route';
    form.querySelector('#routeSubmitBtn').textContent = 'Add Route';
    form.querySelector('#routeCancelEdit').classList.add('d-none');
}

document.addEventListener('click', (e) => {
    const viewUserBtn = e.target.closest('[data-view-user]');
    if (viewUserBtn) {
        e.preventDefault();
        showUserModal(JSON.parse(viewUserBtn.dataset.viewUser));
        return;
    }

    const viewBusBtn = e.target.closest('[data-view-bus]');
    if (viewBusBtn) {
        e.preventDefault();
        showBusModal(JSON.parse(viewBusBtn.dataset.viewBus));
        return;
    }

    const viewTripBtn = e.target.closest('[data-view-trip]');
    if (viewTripBtn) {
        e.preventDefault();
        showTripModal(JSON.parse(viewTripBtn.dataset.viewTrip));
        return;
    }

    const editRouteBtn = e.target.closest('[data-edit-route]');
    if (editRouteBtn) {
        e.preventDefault();
        editRoute(JSON.parse(editRouteBtn.dataset.editRoute));
    }
});
