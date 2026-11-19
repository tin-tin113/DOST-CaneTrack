import * as bootstrap from 'bootstrap';
import Chart from 'chart.js/auto';

window.bootstrap = bootstrap;
window.Chart = Chart;

document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile sidebar toggle with scroll lock and Escape-key close
    const sidebar = document.getElementById('ctSidebar');
    const backdrop = document.getElementById('ctSidebarBackdrop');
    const toggleBtn = document.getElementById('ctSidebarToggle');
    const closeBtn = document.getElementById('ctSidebarClose');

    const closeSidebar = () => {
        sidebar?.classList.remove('show');
        backdrop?.classList.remove('show');
        document.body.classList.remove('ct-sidebar-open');
        toggleBtn?.setAttribute('aria-expanded', 'false');
    };

    const openSidebar = () => {
        sidebar?.classList.add('show');
        backdrop?.classList.add('show');
        document.body.classList.add('ct-sidebar-open');
        toggleBtn?.setAttribute('aria-expanded', 'true');
    };

    toggleBtn?.addEventListener('click', () => {
        if (sidebar?.classList.contains('show')) {
            closeSidebar();
        } else {
            openSidebar();
        }
    });
    closeBtn?.addEventListener('click', closeSidebar);
    backdrop?.addEventListener('click', closeSidebar);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeSidebar();
        }
    });

    // 2. Reusable Bootstrap 5 Delete Confirmation Modal
    const deleteModalEl = document.getElementById('ctDeleteModal');
    if (deleteModalEl) {
        const deleteModal = new bootstrap.Modal(deleteModalEl);
        const deleteForm = document.getElementById('ctDeleteModalForm');
        const deleteMessage = document.getElementById('ctDeleteModalMessage');

        document.querySelectorAll('[data-delete-url]').forEach((btn) => {
            btn.addEventListener('click', (event) => {
                event.preventDefault();
                const url = btn.getAttribute('data-delete-url');
                const label = btn.getAttribute('data-delete-label') || 'this record';

                if (deleteForm && url) {
                    deleteForm.setAttribute('action', url);
                }
                if (deleteMessage) {
                    deleteMessage.textContent = `Are you sure you want to permanently delete ${label}? This action cannot be undone.`;
                }

                deleteModal.show();
            });
        });
    }

    // 3. Plot -> Cropping Cycle cascading select filter
    document.querySelectorAll('select[data-plot-select]').forEach((plotSelect) => {
        const targetId = plotSelect.getAttribute('data-plot-select');
        const cycleSelect = targetId ? document.getElementById(targetId) : null;
        if (!cycleSelect) {
            return;
        }

        const allOptions = Array.from(cycleSelect.querySelectorAll('option')).map((opt) => ({
            value: opt.value,
            text: opt.textContent,
            plotId: opt.getAttribute('data-plot-id') || '',
        }));

        const syncCycles = () => {
            const selectedPlot = plotSelect.value;
            const currentCycle = cycleSelect.value;
            const filtered = allOptions.filter((opt) => opt.value === '' || selectedPlot === '' || opt.plotId === selectedPlot);

            cycleSelect.innerHTML = '';
            filtered.forEach((opt) => {
                const optionEl = document.createElement('option');
                optionEl.value = opt.value;
                optionEl.textContent = opt.text;
                if (opt.plotId) {
                    optionEl.setAttribute('data-plot-id', opt.plotId);
                }
                if (opt.value === currentCycle) {
                    optionEl.selected = true;
                }
                cycleSelect.appendChild(optionEl);
            });
        };

        plotSelect.addEventListener('change', () => {
            syncCycles();
            cycleSelect.dispatchEvent(new Event('change'));
        });
        syncCycles();
    });

    // 3b. Cropping Cycle -> Linked Agricultural Input cascading select filter
    document.querySelectorAll('select[data-cycle-select]').forEach((cycleSelect) => {
        const targetId = cycleSelect.getAttribute('data-cycle-select');
        const inputSelect = targetId ? document.getElementById(targetId) : null;
        if (!inputSelect) {
            return;
        }

        const allInputs = Array.from(inputSelect.querySelectorAll('option')).map((opt) => ({
            value: opt.value,
            text: opt.textContent,
            cycleId: opt.getAttribute('data-cycle-id') || '',
        }));

        const syncInputs = () => {
            const selectedCycle = cycleSelect.value;
            const currentInput = inputSelect.value;
            const filtered = allInputs.filter((opt) => opt.value === '' || (selectedCycle !== '' && opt.cycleId === selectedCycle));

            inputSelect.innerHTML = '';
            filtered.forEach((opt) => {
                const optionEl = document.createElement('option');
                optionEl.value = opt.value;
                optionEl.textContent = opt.text;
                if (opt.cycleId) {
                    optionEl.setAttribute('data-cycle-id', opt.cycleId);
                }
                if (opt.value === currentInput) {
                    optionEl.selected = true;
                }
                inputSelect.appendChild(optionEl);
            });
        };

        cycleSelect.addEventListener('change', syncInputs);
        syncInputs();
    });

    // 4. Live Total Cost preview on Agricultural Input forms (server remains authoritative)
    const qtyInput = document.getElementById('input_quantity');
    const unitCostInput = document.getElementById('input_unit_cost');
    const totalPreview = document.getElementById('input_total_cost_preview');

    if (qtyInput && unitCostInput && totalPreview) {
        const updateInputPreview = () => {
            const qty = parseFloat(qtyInput.value);
            const cost = parseFloat(unitCostInput.value);
            if (!Number.isNaN(qty) && !Number.isNaN(cost) && qty >= 0 && cost >= 0) {
                const total = qty * cost;
                totalPreview.textContent = `PHP ${total.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
            } else {
                totalPreview.textContent = 'PHP 0.00';
            }
        };

        qtyInput.addEventListener('input', updateInputPreview);
        unitCostInput.addEventListener('input', updateInputPreview);
        updateInputPreview();
    }

    // 5. Live Harvest kg conversion preview (server remains authoritative)
    const harvestQtyInput = document.getElementById('harvest_quantity');
    const harvestUnitSelect = document.getElementById('harvest_unit');
    const harvestKgPreview = document.getElementById('harvest_kg_preview');

    if (harvestQtyInput && harvestUnitSelect && harvestKgPreview) {
        const updateHarvestPreview = () => {
            const qty = parseFloat(harvestQtyInput.value);
            const unit = harvestUnitSelect.value;
            if (!Number.isNaN(qty) && qty >= 0) {
                const factor = unit === 'tons' ? 1000 : 1;
                const kg = qty * factor;
                const mt = kg / 1000;
                harvestKgPreview.textContent = `${kg.toLocaleString('en-PH', { maximumFractionDigits: 3 })} kg (${mt.toLocaleString('en-PH', { minimumFractionDigits: 3, maximumFractionDigits: 3 })} MT)`;
            } else {
                harvestKgPreview.textContent = '0 kg (0.000 MT)';
            }
        };

        harvestQtyInput.addEventListener('input', updateHarvestPreview);
        harvestUnitSelect.addEventListener('change', updateHarvestPreview);
        updateHarvestPreview();
    }

    // 6. Toggle assigned farms box on User Create/Edit based on role
    const roleSelect = document.getElementById('user_role_select');
    const assignedFarmsBox = document.getElementById('assigned_farms_wrapper');
    if (roleSelect && assignedFarmsBox) {
        const toggleFarmsBox = () => {
            assignedFarmsBox.style.display = roleSelect.value === 'recordkeeper' ? '' : 'none';
        };
        roleSelect.addEventListener('change', toggleFarmsBox);
        toggleFarmsBox();
    }

    // 7. Toggle conditional "Specify Other Activity" input when Activity Type is "other"
    document.querySelectorAll('select[data-other-toggle]').forEach((selectEl) => {
        const wrapperId = selectEl.getAttribute('data-other-toggle');
        const wrapper = wrapperId ? document.getElementById(wrapperId) : null;
        const input = wrapper ? wrapper.querySelector('input, textarea') : null;
        if (!wrapper) {
            return;
        }

        const syncOtherVisibility = () => {
            const isOther = selectEl.value === 'other';
            wrapper.style.display = isOther ? '' : 'none';
            if (input) {
                input.required = isOther;
            }
        };

        selectEl.addEventListener('change', syncOtherVisibility);
        syncOtherVisibility();
    });
});
