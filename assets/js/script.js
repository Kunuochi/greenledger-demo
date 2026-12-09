// GreenLedger JavaScript: validation, confirmations, search/filter, live monitor.
document.addEventListener('DOMContentLoaded', function () {
    setupForms();
    setupMaintenanceStatus();
    setupSearchAndFilter();
    setupFlashMessage();
    setupLiveMonitor();
});

/* ---------- 1. CLIENT-SIDE VALIDATION AND CONFIRMATIONS ---------- */

// Returns an error message for one field, or '' if the field is valid.
function getFieldError(field) {
    const validity = field.validity;
    const value = field.value.trim();

    if (field.disabled) return '';
    if (validity.badInput) return 'Please enter a valid value.';
    if (field.required && value === '') return 'This field is required.';
    if (validity.patternMismatch) return field.dataset.message || 'The format is not correct.';
    if (validity.rangeUnderflow) return 'The value must be at least ' + field.min + '.';
    if (validity.rangeOverflow) return 'The value must not be more than ' + field.max + '.';
    if (validity.stepMismatch) return 'Use up to 2 decimal places.';

    // Dates must not be earlier than the selected plant's planting date.
    if (value !== '' && field.hasAttribute('data-after-planted')) {
        const plant = field.form.querySelector('[name="plant_id"]');
        const option = plant.options[plant.selectedIndex];
        const planted = option ? option.dataset.planted : '';
        if (planted && value < planted) {
            return 'This date cannot be earlier than the date planted (' + planted + ').';
        }
    }
    return '';
}

function showFieldError(field, message) {
    let box = field.parentNode.querySelector('.field-error');
    if (!box) {
        box = document.createElement('div');
        box.className = 'field-error';
        field.parentNode.appendChild(box);
    }
    box.textContent = message;
    field.classList.toggle('is-invalid', message !== '');
}

function validateForm(form) {
    let firstInvalid = null;
    form.querySelectorAll('input:not([type="hidden"]), select').forEach(function (field) {
        const message = getFieldError(field);
        showFieldError(field, message);
        if (message && !firstInvalid) firstInvalid = field;
    });
    if (firstInvalid) firstInvalid.focus();
    return firstInvalid === null;
}

// One submit handler: first validate, then ask for confirmation.
function setupForms() {
    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (form.hasAttribute('data-validate') && !validateForm(form)) {
                event.preventDefault();
                return;
            }
            const question = form.getAttribute('data-confirm');
            if (question && !window.confirm(question)) {
                event.preventDefault();
            }
        });
    });
}

// The completed date can only be typed when the status is "Completed".
function setupMaintenanceStatus() {
    const status = document.getElementById('status');
    const completed = document.getElementById('completed_date');
    if (!status || !completed) return;

    function update() {
        completed.disabled = status.value !== 'Completed';
        completed.required = status.value === 'Completed';
        if (completed.disabled) {
            completed.value = '';
            completed.classList.remove('is-invalid');
            const box = completed.parentNode.querySelector('.field-error');
            if (box) box.textContent = '';
        }
    }
    status.addEventListener('change', update);
    update();
}

/* ---------- 2. SEARCH AND FILTERING ---------- */

function setupSearchAndFilter() {
    document.querySelectorAll('[data-list]').forEach(function (list) {
        const search = list.querySelector('[data-search]');
        const filters = list.querySelectorAll('[data-filter]');
        const rows = list.querySelectorAll('[data-row]');
        const empty = list.querySelector('[data-empty]');

        function apply() {
            const keyword = search.value.trim().toLowerCase();
            let visible = 0;

            rows.forEach(function (row) {
                // Search every column except the Actions buttons.
                const text = Array.from(row.cells)
                    .filter(function (cell) { return !cell.classList.contains('actions'); })
                    .map(function (cell) { return cell.textContent; })
                    .join(' ')
                    .replace(/\s+/g, ' ')
                    .toLowerCase();

                let show = text.includes(keyword);
                filters.forEach(function (filter) {
                    if (filter.value && row.getAttribute('data-' + filter.dataset.filter) !== filter.value) {
                        show = false;
                    }
                });

                row.hidden = !show;
                if (show) visible++;
            });

            empty.hidden = visible > 0;
        }

        search.addEventListener('input', apply);
        filters.forEach(function (filter) { filter.addEventListener('change', apply); });
        apply();
    });
}

/* ---------- 3. NOTIFICATION MESSAGE ---------- */

function setupFlashMessage() {
    const message = document.getElementById('flashMessage');
    if (!message) return;

    message.querySelector('[data-close]').addEventListener('click', function () { message.remove(); });

    // Success messages close by themselves. Errors stay until closed.
    if (message.classList.contains('alert-success')) {
        setTimeout(function () { message.remove(); }, 4000);
    }
}

/* ---------- 4. REAL-TIME GROWTH MONITOR ---------- */

// Asks the server for new data every 5 seconds without reloading the page.
function setupLiveMonitor() {
    const monitor = document.getElementById('liveMonitor');
    if (!monitor) return;

    const select = document.getElementById('livePlant');
    const status = document.getElementById('liveStatus');
    let series = [];
    let requestNumber = 0;
    let timer = null;

    async function refresh() {
        clearTimeout(timer);
        const current = ++requestNumber;

        try {
            const response = await fetch(
                'index.php?page=dashboard&action=live&plant_id=' + encodeURIComponent(select.value || 0),
                { cache: 'no-store' }
            );
            const data = await response.json();
            if (!response.ok) throw new Error(data.error);
            if (current !== requestNumber) return;   // a newer request replaced this one

            series = data.series;
            showSummary(data.summary);
            showSeries(series);
            showRecent(data.recent);
            if (Array.isArray(data.staffEvents)) {
                showStaffActivity(data.staffEvents, data.time);
            }
            drawChart(series);
            status.textContent = 'Live. Last updated ' + data.time;
            status.className = 'text-success';
        } catch (error) {
            if (current !== requestNumber) return;
            status.textContent = 'Update failed. Retrying... (' + (error.message || 'no connection') + ')';
            status.className = 'text-danger';
        }
        timer = setTimeout(refresh, 5000);
    }

    select.addEventListener('change', refresh);
    window.addEventListener('resize', function () { drawChart(series); });
    refresh();
}

function showStaffActivity(events, refreshedAt) {
    const body = document.getElementById('staffActivityBody');
    const status = document.getElementById('staffActivityStatus');
    if (!body || !status) return;

    body.textContent = '';
    if (!events.length) {
        const row = body.insertRow();
        const cell = row.insertCell();
        cell.colSpan = 4;
        cell.className = 'text-center text-muted';
        cell.textContent = 'No staff activity recorded yet.';
    } else {
        events.forEach(function (event) {
            const row = body.insertRow();
            [
                event.occurred_at,
                event.login_at || 'Not recorded for this session',
                event.actor_name,
                event.description
            ].forEach(function (value) {
                row.insertCell().textContent = value;
            });
        });
    }

    status.textContent = 'Live. Last updated ' + refreshedAt;
    status.className = 'text-success';
}

function showSummary(summary) {
    document.querySelectorAll('[data-stat]').forEach(function (box) {
        box.textContent = summary[box.dataset.stat];
    });
}

// Builds table rows with textContent, so data is never treated as HTML.
function fillTable(bodyId, rows, emptyText, columns) {
    const body = document.getElementById(bodyId);
    body.textContent = '';
    const list = rows.length ? rows : [[emptyText]];

    list.forEach(function (values) {
        const tr = body.insertRow();
        values.forEach(function (value) {
            const td = tr.insertCell();
            td.textContent = value === null ? '-' : value;
            if (!rows.length) td.colSpan = columns;
        });
    });
}

function showSeries(series) {
    fillTable('seriesBody', series.slice().reverse().map(function (r) {
        return [r.measured_on, r.height_cm, r.stem_diameter_cm];
    }), 'No readings yet.', 3);

    const summary = document.getElementById('growthSummary');
    if (series.length < 2) {
        summary.textContent = series.length === 1
            ? 'One reading so far. Add another to see the growth.'
            : 'No readings yet for this plant.';
        return;
    }
    const change = Number(series[series.length - 1].height_cm) - Number(series[0].height_cm);
    summary.textContent = 'Height change: ' + (change >= 0 ? '+' : '') + change.toFixed(2)
        + ' cm from ' + series[0].measured_on + ' to ' + series[series.length - 1].measured_on + '.';
}

function showRecent(recent) {
    fillTable('recentBody', recent.map(function (r) {
        return [r.entered_at, r.tag_code + ' - ' + r.common_name, r.measured_on, r.height_cm, r.recorder_name];
    }), 'No entries yet.', 5);
}

// Simple line chart drawn on a <canvas> (no extra library needed).
function drawChart(series) {
    const canvas = document.getElementById('growthChart');
    const width = canvas.clientWidth;
    const height = 280;
    const ratio = window.devicePixelRatio || 1;

    canvas.width = width * ratio;
    canvas.height = height * ratio;
    canvas.style.height = height + 'px';
    const ctx = canvas.getContext('2d');
    ctx.scale(ratio, ratio);
    ctx.font = '12px Segoe UI, Arial';
    ctx.fillStyle = '#5f6b63';

    if (!series.length) {
        ctx.textAlign = 'center';
        ctx.fillText('No readings to display', width / 2, height / 2);
        return;
    }

    const pad = { left: 62, right: 30, top: 20, bottom: 34 };
    const times = series.map(function (r) { return Date.parse(r.measured_on); });
    const values = series.map(function (r) { return Number(r.height_cm); });
    let min = Math.min.apply(null, values);
    let max = Math.max.apply(null, values);
    const space = (max - min) * 0.15 || Math.max(max * 0.1, 1);
    min = Math.max(0, min - space);
    max = max + space;

    const first = times[0];
    const last = times[times.length - 1];
    const x = function (t) {
        const part = last === first ? 0.5 : (t - first) / (last - first);
        return pad.left + part * (width - pad.left - pad.right);
    };
    const y = function (v) {
        return pad.top + (1 - (v - min) / (max - min)) * (height - pad.top - pad.bottom);
    };

    // Grid lines and height labels
    ctx.strokeStyle = '#dfe5e0';
    ctx.textAlign = 'right';
    for (let i = 0; i <= 4; i++) {
        const value = min + (max - min) * i / 4;
        ctx.beginPath();
        ctx.moveTo(pad.left, y(value));
        ctx.lineTo(width - pad.right, y(value));
        ctx.stroke();
        ctx.fillText(value.toFixed(1) + ' cm', pad.left - 8, y(value) + 4);
    }

    // First and last dates
    if (series.length === 1) {
        ctx.textAlign = 'center';
        ctx.fillText(series[0].measured_on, x(first), height - 10);
    } else {
        ctx.textAlign = 'left';
        ctx.fillText(series[0].measured_on, pad.left, height - 10);
        ctx.textAlign = 'right';
        ctx.fillText(series[series.length - 1].measured_on, width - pad.right, height - 10);
    }

    // Line and points
    ctx.strokeStyle = '#1f6f43';
    ctx.lineWidth = 2;
    ctx.beginPath();
    values.forEach(function (v, i) {
        if (i === 0) ctx.moveTo(x(times[i]), y(v));
        else ctx.lineTo(x(times[i]), y(v));
    });
    ctx.stroke();

    ctx.fillStyle = '#1f6f43';
    values.forEach(function (v, i) {
        ctx.beginPath();
        ctx.arc(x(times[i]), y(v), 4, 0, Math.PI * 2);
        ctx.fill();
    });
}
